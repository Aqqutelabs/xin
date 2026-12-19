<?php
declare(strict_types=1);

require_once dirname(__DIR__) . '/config.php';
require_once dirname(__DIR__) . '/includes/migrations.php';

$failures = [];
$expect = static function (bool $condition, string $message) use (&$failures): void {
    if (!$condition) $failures[] = $message;
};

$policies = xinng_file_policies();
$expect(isset($policies['qr_logo'], $policies['bank_receipt'], $policies['page_media']), 'Shared file policies are incomplete.');
$expect(($policies['bank_receipt']['visibility'] ?? '') === 'private', 'Bank receipts must remain private.');
$expect(!isset($policies['qr_logo']['mimes']['text/html']), 'Unsafe HTML uploads must not be allowed.');

$pdo = get_db_connection();
if ($pdo) {
    $applied = xinng_run_migrations($pdo, dirname(__DIR__) . '/migrations');
    $expect($applied === [], 'Already-applied migrations must be idempotent.');
    foreach (['schema_migrations', 'files', 'audit_logs'] as $table) {
        $stmt = $pdo->prepare('SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?');
        $stmt->execute([$table]);
        $expect((int)$stmt->fetchColumn() === 1, "Missing {$table} table.");
    }
    $userId = (int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
    if ($userId > 0) {
        $pdo->beginTransaction();
        try {
            $auditId = xinng_audit_event($pdo, $userId, 'test.verified', 'platform_service', 'test', null, ['suite'=>'platform']);
            $expect($auditId > 0, 'Audit event was not created.');
        } finally {
            if ($pdo->inTransaction()) $pdo->rollBack();
        }
    }
} else {
    fwrite(STDOUT, "SKIP database-backed platform service checks (database unavailable).\n");
}

if ($failures) {
    foreach ($failures as $failure) fwrite(STDERR, "FAIL: {$failure}\n");
    exit(1);
}
fwrite(STDOUT, "Platform service and migration checks passed.\n");

