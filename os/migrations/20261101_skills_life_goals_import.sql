-- FLOX personal skills and life-goals reconciliation support.
ALTER TABLE os_skills ADD COLUMN IF NOT EXISTS importance_rating TINYINT UNSIGNED NULL AFTER confidence;

CREATE TABLE IF NOT EXISTS os_personal_import_records (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    source_key VARCHAR(100) NOT NULL,
    stable_identifier VARCHAR(190) NOT NULL,
    entity_type ENUM('skill','goal','conversion') NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    related_entity_id BIGINT UNSIGNED NULL,
    metadata_json JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_os_personal_import_identifier (user_id, source_key, stable_identifier),
    INDEX idx_os_personal_import_entity (user_id, entity_type, entity_id),
    CONSTRAINT fk_os_personal_import_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_personal_import_runs (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    source_key VARCHAR(100) NOT NULL,
    mode ENUM('dry_run','apply') NOT NULL,
    status ENUM('started','completed','failed') NOT NULL,
    backup_path VARCHAR(500) NULL,
    report_json JSON NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    completed_at DATETIME NULL,
    INDEX idx_os_personal_import_runs (user_id, source_key, created_at),
    CONSTRAINT fk_os_personal_import_run_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
