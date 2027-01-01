<?php
declare(strict_types=1);
require_once __DIR__ . '/../includes/xing-ask.php';
return static function (PDO $pdo): void {
    xinng_ask_ensure($pdo);
    // Give existing active accounts an Ask link without requiring onboarding.
    $users = $pdo->query("SELECT id, name FROM users WHERE status = 'active' AND deleted_at IS NULL ORDER BY id ASC");
    while ($user = $users->fetch(PDO::FETCH_ASSOC)) {
        xinng_ask_profile($pdo, (int)$user['id'], (string)$user['name']);
    }
};
