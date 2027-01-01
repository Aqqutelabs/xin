<?php
return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS personal_handle_limits (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    changed_at DATETIME NULL,
    removed_slug VARCHAR(80) NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("
CREATE TABLE IF NOT EXISTS ask_preferences (
    user_id BIGINT UNSIGNED PRIMARY KEY,
    accepting BOOLEAN NOT NULL DEFAULT TRUE
) ENGINE=InnoDB");
    $pdo->exec("
INSERT IGNORE INTO ask_preferences (user_id, accepting)
SELECT user_id, accepting FROM ask_profiles;");
};
