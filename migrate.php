<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require_once __DIR__ . '/config.php';
require_once __DIR__ . '/includes/migrations.php';

try {
    $pdo = get_db_connection();
    if (!$pdo) throw new RuntimeException('Database connection failed.');
    $applied = xinng_run_migrations($pdo, __DIR__ . '/migrations');
    fwrite(STDOUT, $applied ? "Applied:\n- " . implode("\n- ", $applied) . "\n" : "Database is up to date.\n");
    exit(0);
} catch (Throwable $e) {
    fwrite(STDERR, 'Migration failed: ' . $e->getMessage() . "\n");
    exit(1);
}

