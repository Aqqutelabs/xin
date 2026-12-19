<?php
declare(strict_types=1);

return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS background_jobs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, queue_name VARCHAR(50) NOT NULL DEFAULT 'default', job_type VARCHAR(80) NOT NULL,
        payload JSON NULL, result JSON NULL, status ENUM('queued','running','completed','dead','cancelled') NOT NULL DEFAULT 'queued',
        priority SMALLINT NOT NULL DEFAULT 0, attempts SMALLINT UNSIGNED NOT NULL DEFAULT 0, max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 5,
        available_at DATETIME NOT NULL, locked_at DATETIME NULL, locked_by VARCHAR(120) NULL, started_at DATETIME NULL,
        completed_at DATETIME NULL, failed_at DATETIME NULL, last_error TEXT NULL, deduplication_key VARCHAR(190) NULL UNIQUE,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_background_jobs_claim (queue_name,status,available_at,priority,id), INDEX idx_background_jobs_locked (status,locked_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS scheduled_jobs (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, name VARCHAR(100) NOT NULL UNIQUE, queue_name VARCHAR(50) NOT NULL DEFAULT 'default',
        job_type VARCHAR(80) NOT NULL, payload JSON NULL, interval_seconds INT UNSIGNED NOT NULL, max_attempts SMALLINT UNSIGNED NOT NULL DEFAULT 5,
        enabled BOOLEAN NOT NULL DEFAULT TRUE, last_run_at DATETIME NULL, next_run_at DATETIME NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        INDEX idx_scheduled_jobs_due (enabled,next_run_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS provider_operations (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, provider_name VARCHAR(80) NOT NULL, operation_name VARCHAR(100) NOT NULL,
        idempotency_key VARCHAR(190) NOT NULL, status ENUM('running','completed','failed') NOT NULL, attempts SMALLINT UNSIGNED NOT NULL DEFAULT 1,
        external_id VARCHAR(190) NULL, response_payload JSON NULL, last_error TEXT NULL, completed_at DATETIME NULL, failed_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_provider_idempotency (provider_name,idempotency_key), INDEX idx_provider_operations_status (provider_name,status,created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("INSERT INTO scheduled_jobs (name,queue_name,job_type,payload,interval_seconds,max_attempts,enabled,next_run_at,created_at,updated_at) VALUES ('weekly-analytics','communications','weekly_analytics','{}',604800,3,1,NOW(),NOW(),NOW()) ON DUPLICATE KEY UPDATE job_type=VALUES(job_type), queue_name=VALUES(queue_name)");
};

