<?php
return static function (PDO $pdo): void {
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_handles (
    handle VARCHAR(64) CHARACTER SET ascii COLLATE ascii_general_ci PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    claimed_at DATETIME NOT NULL,
    INDEX owner_claims (user_id, claimed_at)
) ENGINE=InnoDB;");
};
