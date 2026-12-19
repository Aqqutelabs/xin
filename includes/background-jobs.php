<?php
declare(strict_types=1);

final class XinngJobRegistry {
    private static array $handlers = [];
    public static function register(string $type, callable $handler): void {
        if (!preg_match('/^[a-z0-9_.-]{2,80}$/', $type)) throw new InvalidArgumentException('Invalid job type.');
        self::$handlers[$type] = $handler;
    }
    public static function handler(string $type): callable {
        if (!isset(self::$handlers[$type])) throw new RuntimeException('No handler registered for job: ' . $type);
        return self::$handlers[$type];
    }
}

function xinng_enqueue_job(PDO $pdo, string $type, array $payload = [], array $options = []): int {
    if (!preg_match('/^[a-z0-9_.-]{2,80}$/', $type)) throw new InvalidArgumentException('Invalid job type.');
    $queue = preg_replace('/[^a-z0-9_.-]/', '', strtolower((string)($options['queue'] ?? 'default'))) ?: 'default';
    $dedupe = trim((string)($options['deduplication_key'] ?? '')) ?: null;
    $availableAt = $options['available_at'] ?? date('Y-m-d H:i:s');
    $maxAttempts = max(1, min(20, (int)($options['max_attempts'] ?? 5)));
    try {
        $stmt = $pdo->prepare("INSERT INTO background_jobs (queue_name, job_type, payload, status, priority, attempts, max_attempts, available_at, deduplication_key, created_at, updated_at) VALUES (?, ?, ?, 'queued', ?, 0, ?, ?, ?, NOW(), NOW())");
        $stmt->execute([$queue, $type, json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), max(-100, min(100, (int)($options['priority'] ?? 0))), $maxAttempts, $availableAt, $dedupe]);
        return (int)$pdo->lastInsertId();
    } catch (PDOException $e) {
        if ($dedupe !== null && in_array((string)$e->getCode(), ['23000', '23505'], true)) {
            $stmt = $pdo->prepare('SELECT id FROM background_jobs WHERE deduplication_key = ? LIMIT 1');
            $stmt->execute([$dedupe]);
            $existing = (int)$stmt->fetchColumn();
            if ($existing > 0) return $existing;
        }
        throw $e;
    }
}

function xinng_claim_job(PDO $pdo, string $workerId, array $queues = ['default']): ?array {
    $queues = array_values(array_filter(array_map(static fn($q) => preg_replace('/[^a-z0-9_.-]/', '', strtolower((string)$q)), $queues)));
    if (!$queues) $queues = ['default'];
    $placeholders = implode(',', array_fill(0, count($queues), '?'));
    $pdo->beginTransaction();
    try {
        $stmt = $pdo->prepare("SELECT * FROM background_jobs WHERE status = 'queued' AND available_at <= NOW() AND queue_name IN ({$placeholders}) ORDER BY priority DESC, available_at ASC, id ASC LIMIT 1 FOR UPDATE");
        $stmt->execute($queues);
        $job = $stmt->fetch();
        if (!$job) {
            $pdo->commit();
            return null;
        }
        $update = $pdo->prepare("UPDATE background_jobs SET status='running', attempts=attempts+1, locked_at=NOW(), locked_by=?, started_at=COALESCE(started_at,NOW()), updated_at=NOW() WHERE id=? AND status='queued'");
        $update->execute([$workerId, (int)$job['id']]);
        if ($update->rowCount() !== 1) {
            $pdo->rollBack();
            return null;
        }
        $pdo->commit();
        $job['attempts'] = (int)$job['attempts'] + 1;
        $job['payload'] = json_decode((string)$job['payload'], true) ?: [];
        return $job;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function xinng_run_job(PDO $pdo, array $job): void {
    try {
        $result = (XinngJobRegistry::handler((string)$job['job_type']))((array)$job['payload'], $pdo, $job);
        $stmt = $pdo->prepare("UPDATE background_jobs SET status='completed', result=?, completed_at=NOW(), locked_at=NULL, locked_by=NULL, last_error=NULL, updated_at=NOW() WHERE id=?");
        $stmt->execute([json_encode($result, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), (int)$job['id']]);
    } catch (Throwable $e) {
        $attempts = (int)$job['attempts'];
        $maxAttempts = (int)$job['max_attempts'];
        $retry = $attempts < $maxAttempts;
        $delay = min(3600, 15 * (2 ** max(0, $attempts - 1)));
        $stmt = $pdo->prepare("UPDATE background_jobs SET status=?, available_at=IF(?=1,DATE_ADD(NOW(), INTERVAL ? SECOND),available_at), locked_at=NULL, locked_by=NULL, last_error=?, failed_at=IF(?=1,NULL,NOW()), updated_at=NOW() WHERE id=?");
        $stmt->execute([$retry ? 'queued' : 'dead', $retry ? 1 : 0, $delay, mb_substr($e->getMessage(), 0, 2000), $retry ? 1 : 0, (int)$job['id']]);
        if (!$retry) throw $e;
    }
}

function xinng_release_stale_jobs(PDO $pdo, int $minutes = 15): int {
    $minutes = max(1, min(1440, $minutes));
    $stmt = $pdo->prepare("UPDATE background_jobs SET status=IF(attempts>=max_attempts,'dead','queued'), locked_at=NULL, locked_by=NULL, last_error='Worker lock expired', failed_at=IF(attempts>=max_attempts,NOW(),failed_at), updated_at=NOW() WHERE status='running' AND locked_at < DATE_SUB(NOW(), INTERVAL ? MINUTE)");
    $stmt->execute([$minutes]);
    return $stmt->rowCount();
}

function xinng_dispatch_due_schedules(PDO $pdo): int {
    $pdo->beginTransaction();
    try {
        $rows = $pdo->query("SELECT * FROM scheduled_jobs WHERE enabled=1 AND next_run_at<=NOW() ORDER BY next_run_at,id FOR UPDATE")->fetchAll();
        $count = 0;
        foreach ($rows as $schedule) {
            $cycle = date('YmdHis', strtotime((string)$schedule['next_run_at']));
            xinng_enqueue_job($pdo, (string)$schedule['job_type'], json_decode((string)$schedule['payload'], true) ?: [], [
                'queue'=>(string)$schedule['queue_name'],
                'deduplication_key'=>'schedule:' . $schedule['name'] . ':' . $cycle,
                'max_attempts'=>(int)$schedule['max_attempts'],
            ]);
            $stmt = $pdo->prepare('UPDATE scheduled_jobs SET last_run_at=next_run_at, next_run_at=DATE_ADD(next_run_at, INTERVAL interval_seconds SECOND), updated_at=NOW() WHERE id=?');
            $stmt->execute([(int)$schedule['id']]);
            $count++;
        }
        $pdo->commit();
        return $count;
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

