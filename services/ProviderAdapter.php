<?php
declare(strict_types=1);

interface XinngProviderAdapter {
    public function name(): string;
    public function configured(): bool;
    public function execute(string $operation, array $payload, string $idempotencyKey): array;
}

final class XinngProviderRegistry {
    private array $adapters = [];
    public function register(XinngProviderAdapter $adapter): void { $this->adapters[$adapter->name()] = $adapter; }
    public function get(string $name): XinngProviderAdapter {
        if (!isset($this->adapters[$name])) throw new RuntimeException('Unknown provider: ' . $name);
        if (!$this->adapters[$name]->configured()) throw new RuntimeException('Provider is not configured: ' . $name);
        return $this->adapters[$name];
    }
}

function xinng_execute_provider(PDO $pdo, XinngProviderRegistry $registry, string $provider, string $operation, array $payload, string $idempotencyKey): array {
    if ($idempotencyKey === '') throw new InvalidArgumentException('Provider operations require an idempotency key.');
    try {
        $stmt = $pdo->prepare("INSERT INTO provider_operations (provider_name, operation_name, idempotency_key, status, attempts, created_at, updated_at) VALUES (?, ?, ?, 'running', 1, NOW(), NOW())");
        $stmt->execute([$provider, $operation, $idempotencyKey]);
        $operationId = (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        if (!in_array((string)$e->getCode(), ['23000','23505'], true)) throw $e;
        $stmt = $pdo->prepare('SELECT * FROM provider_operations WHERE provider_name=? AND idempotency_key=? LIMIT 1');
        $stmt->execute([$provider, $idempotencyKey]);
        $existing = $stmt->fetch();
        if ($existing && $existing['status'] === 'completed') return json_decode((string)$existing['response_payload'], true) ?: [];
        if (!$existing || $existing['status'] !== 'failed') throw new RuntimeException('Provider operation is already in progress.');
        $operationId = (int)$existing['id'];
        $resume = $pdo->prepare("UPDATE provider_operations SET status='running', attempts=attempts+1, last_error=NULL, failed_at=NULL, updated_at=NOW() WHERE id=? AND status='failed'");
        $resume->execute([$operationId]);
        if ($resume->rowCount() !== 1) throw new RuntimeException('Provider operation could not be resumed.');
    }
    try {
        $result = $registry->get($provider)->execute($operation, $payload, $idempotencyKey);
        $stmt = $pdo->prepare("UPDATE provider_operations SET status='completed', external_id=?, response_payload=?, completed_at=NOW(), updated_at=NOW() WHERE id=?");
        $stmt->execute([isset($result['id']) ? (string)$result['id'] : null, json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $operationId]);
        return $result;
    } catch (Throwable $e) {
        $stmt = $pdo->prepare("UPDATE provider_operations SET status='failed', last_error=?, failed_at=NOW(), updated_at=NOW() WHERE id=?");
        $stmt->execute([mb_substr($e->getMessage(), 0, 2000), $operationId]);
        throw $e;
    }
}

