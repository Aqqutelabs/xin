<?php
return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_profiles (
        user_id BIGINT UNSIGNED PRIMARY KEY,
        handle VARCHAR(64) NOT NULL UNIQUE,
        accepting BOOLEAN NOT NULL DEFAULT TRUE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_messages (
        id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
        recipient BIGINT UNSIGNED NOT NULL,
        question VARCHAR(240) NOT NULL,
        answer VARCHAR(240),
        reported_at DATETIME,
        created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
        INDEX inbox(recipient,reported_at,id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_limits (
        bucket CHAR(64) PRIMARY KEY,
        hits INT NOT NULL DEFAULT 1,
        expires DATETIME NOT NULL,
        INDEX expiry(expires)
    ) ENGINE=InnoDB");
};
