<?php
declare(strict_types=1);

function xinng_run_migrations(PDO $pdo, string $directory): array {
    $pdo->exec('CREATE TABLE IF NOT EXISTS schema_migrations (version VARCHAR(100) PRIMARY KEY, checksum CHAR(64) NOT NULL, execution_ms INT UNSIGNED NOT NULL DEFAULT 0, applied_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci');
    $locked = (int)$pdo->query("SELECT GET_LOCK('xinng_schema_migrations', 10)")->fetchColumn();
    if ($locked !== 1) throw new RuntimeException('Could not acquire the database migration lock.');
    $applied = [];
    try {
        $files = glob(rtrim($directory, '/\\') . '/*.php') ?: [];
        sort($files, SORT_STRING);
        $known = $pdo->query('SELECT version, checksum FROM schema_migrations')->fetchAll(PDO::FETCH_KEY_PAIR);
        foreach ($files as $file) {
            $version = basename($file, '.php');
            if (!preg_match('/^[0-9]{12}_[a-z0-9_]+$/', $version)) throw new RuntimeException("Invalid migration filename: {$version}");
            $checksum = hash_file('sha256', $file);
            if (isset($known[$version])) {
                if (!hash_equals((string)$known[$version], $checksum)) throw new RuntimeException("Applied migration changed: {$version}");
                continue;
            }
            $migration = require $file;
            if (!is_callable($migration)) throw new RuntimeException("Migration must return a callable: {$version}");
            $started = microtime(true);
            $migration($pdo);
            $elapsed = (int)round((microtime(true) - $started) * 1000);
            $stmt = $pdo->prepare('INSERT INTO schema_migrations (version, checksum, execution_ms, applied_at) VALUES (?, ?, ?, NOW())');
            $stmt->execute([$version, $checksum, $elapsed]);
            $applied[] = $version;
        }
    } finally {
        $pdo->query("SELECT RELEASE_LOCK('xinng_schema_migrations')");
    }
    return $applied;
}

