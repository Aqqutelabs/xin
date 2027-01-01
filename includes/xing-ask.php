<?php
declare(strict_types=1);

/** Xing Ask: standalone, intentionally dependency-free. */
function xinng_ask_ensure(PDO $pdo): void {
    static $ready = false;
    if ($ready) return;
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_profiles (
        user_id BIGINT UNSIGNED NOT NULL PRIMARY KEY,
        username VARCHAR(80) NOT NULL,
        submissions_enabled TINYINT(1) NOT NULL DEFAULT 1,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
        UNIQUE KEY uq_ask_username (username),
        CONSTRAINT fk_ask_profile_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_messages (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        recipient_id BIGINT UNSIGNED NOT NULL,
        body TEXT NOT NULL,
        answer TEXT NULL,
        answered_at DATETIME NULL,
        is_reported TINYINT(1) NOT NULL DEFAULT 0,
        deleted_at DATETIME NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_ask_inbox (recipient_id, deleted_at, created_at),
        CONSTRAINT fk_ask_message_recipient FOREIGN KEY (recipient_id) REFERENCES users(id) ON DELETE CASCADE
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS ask_attempts (
        id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY,
        recipient_id BIGINT UNSIGNED NOT NULL,
        sender_hash CHAR(64) NOT NULL,
        message_hash CHAR(64) NOT NULL,
        created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
        KEY idx_ask_rate (sender_hash, created_at),
        KEY idx_ask_duplicate (recipient_id, sender_hash, message_hash, created_at)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $ready = true;
}

function xinng_ask_escape($value): string {
    return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function xinng_ask_slug(string $name): string {
    $name = strtolower(trim($name));
    $name = trim((string)preg_replace('/[^a-z0-9]+/', '-', $name), '-');
    return substr($name ?: 'user', 0, 52);
}

function xinng_ask_profile(PDO $pdo, int $userId, string $name): array {
    $stmt = $pdo->prepare('SELECT * FROM ask_profiles WHERE user_id = ? LIMIT 1');
    $stmt->execute([$userId]);
    $existing = $stmt->fetch(PDO::FETCH_ASSOC);
    if ($existing) return $existing;
    $base = xinng_ask_slug($name);
    $candidate = $base;
    for ($attempt = 0; $attempt < 4; $attempt++) {
        try {
            $pdo->prepare('INSERT INTO ask_profiles (user_id, username) VALUES (?, ?)')->execute([$userId, $candidate]);
            break;
        } catch (PDOException $e) {
            // Another request may have created this user's profile concurrently.
            $stmt->execute([$userId]);
            $existing = $stmt->fetch(PDO::FETCH_ASSOC);
            if ($existing) return $existing;
            if (($e->errorInfo[1] ?? null) !== 1062) throw $e;
            $candidate = $base . '-' . $userId . ($attempt > 0 ? '-' . $attempt : '');
        }
    }
    $stmt->execute([$userId]);
    $profile = $stmt->fetch(PDO::FETCH_ASSOC);
    if (!$profile) throw new RuntimeException('Unable to create Ask link.');
    return $profile;
}

function xinng_ask_link(string $username): string {
    return rtrim(xinng_public_base_url(), '/') . '/ask/' . rawurlencode($username);
}

function xinng_ask_avatar($url): string {
    $url = trim((string)$url);
    if ($url === '') return '';
    if (preg_match('#^https?://#i', $url)) return filter_var($url, FILTER_VALIDATE_URL) ? $url : '';
    if (str_starts_with($url, '//') || str_contains($url, '..')) return '';
    return preg_match('#^/?[a-zA-Z0-9_./%-]+$#D', $url) ? $url : '';
}

function xinng_ask_normalize(string $text, int $max): string {
    $text = trim(strip_tags($text));
    $text = (string)preg_replace('/\s+/u', ' ', $text);
    $length = function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text);
    if ($length > $max) throw new InvalidArgumentException('Message is too long.');
    return $text;
}

function xinng_ask_send(PDO $pdo, int $recipientId, string $text, string $ip): void {
    $text = xinng_ask_normalize($text, 500);
    if ((function_exists('mb_strlen') ? mb_strlen($text, 'UTF-8') : strlen($text)) < 3) {
        throw new InvalidArgumentException('Write at least three characters.');
    }
    // Block links and a few common high-severity abusive messages without collecting sender identities.
    if (preg_match('~(?:https?://|www\.|\b(?:kill yourself|go die|i will kill you)\b)~iu', $text)) {
        throw new InvalidArgumentException('Please send a respectful message without links.');
    }
    $secret = xinng_env('XINNG_ASK_HASH_SECRET', xinng_env('DB_PASS', 'xing-ask-local'));
    $senderHash = hash_hmac('sha256', $ip ?: 'unknown', $secret);
    $messageHash = hash('sha256', mb_strtolower_safe($text));
    // Serialize rate checks per sender even with concurrent requests.
    $lockName = 'ask_' . substr($senderHash, 0, 24);
    $lockStmt = $pdo->prepare('SELECT GET_LOCK(?, 3)');
    $lockStmt->execute([$lockName]);
    if ((int)$lockStmt->fetchColumn() !== 1) throw new InvalidArgumentException('Please try again.');
    try {
        $rate = $pdo->prepare('SELECT COUNT(*) FROM ask_attempts WHERE sender_hash = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
        $rate->execute([$senderHash]);
        if ((int)$rate->fetchColumn() >= 10) throw new InvalidArgumentException('Too many messages. Try again later.');
        $rate = $pdo->prepare('SELECT COUNT(*) FROM ask_attempts WHERE sender_hash = ? AND recipient_id = ? AND created_at > (NOW() - INTERVAL 10 MINUTE)');
        $rate->execute([$senderHash, $recipientId]);
        if ((int)$rate->fetchColumn() >= 3) throw new InvalidArgumentException('You have sent enough messages for now.');
        $rate = $pdo->prepare('SELECT COUNT(*) FROM ask_attempts WHERE sender_hash = ? AND recipient_id = ? AND message_hash = ? AND created_at > (NOW() - INTERVAL 24 HOUR)');
        $rate->execute([$senderHash, $recipientId, $messageHash]);
        if ((int)$rate->fetchColumn() > 0) throw new InvalidArgumentException('That message was already sent.');
        // Check enabled state again at write time.
        $recipient = $pdo->prepare("SELECT 1 FROM ask_profiles p JOIN users u ON u.id = p.user_id WHERE p.user_id = ? AND p.submissions_enabled = 1 AND u.status = 'active' AND u.deleted_at IS NULL");
        $recipient->execute([$recipientId]);
        if (!$recipient->fetchColumn()) throw new InvalidArgumentException('This inbox is not accepting messages.');
        $pdo->beginTransaction();
        try {
            $pdo->prepare('INSERT INTO ask_messages (recipient_id, body) VALUES (?, ?)')->execute([$recipientId, $text]);
            $pdo->prepare('INSERT INTO ask_attempts (recipient_id, sender_hash, message_hash) VALUES (?, ?, ?)')->execute([$recipientId, $senderHash, $messageHash]);
            $pdo->commit();
        } catch (Throwable $e) {
            if ($pdo->inTransaction()) $pdo->rollBack();
            throw $e;
        }
    } finally {
        $unlock = $pdo->prepare('SELECT RELEASE_LOCK(?)');
        $unlock->execute([$lockName]);
    }
}

function mb_strtolower_safe(string $text): string {
    return function_exists('mb_strtolower') ? mb_strtolower($text, 'UTF-8') : strtolower($text);
}
