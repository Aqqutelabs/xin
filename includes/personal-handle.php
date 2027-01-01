<?php
declare(strict_types=1);

// Signup creates the first creator page. Editing another page must never switch identities.
function xinng_personal_page(PDO $pdo, int $userId): ?array {
    $stmt = $pdo->prepare("SELECT id, slug FROM pages
        WHERE user_id=? AND page_type='creator' AND deleted_at IS NULL
        ORDER BY id LIMIT 1");
    $stmt->execute([$userId]);
    return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
}

function xinng_handle_unlock(PDO $pdo, int $userId): ?string {
    $stmt = $pdo->prepare("SELECT DATE_FORMAT(changed_at + INTERVAL 72 HOUR,'%Y-%m-%d %H:%i:%s UTC')
        FROM personal_handle_limits WHERE user_id=? AND changed_at > UTC_TIMESTAMP() - INTERVAL 72 HOUR");
    $stmt->execute([$userId]);
    return $stmt->fetchColumn() ?: null;
}

class XinngHandleCooldown extends RuntimeException {}

// Serialize all page mutations for the same owner, including conversions and deletions.
function xinng_begin_page_change(PDO $pdo, int $userId): ?string {
    $pdo->beginTransaction();
    $stmt = $pdo->prepare('SELECT id FROM users WHERE id=? FOR UPDATE');
    $stmt->execute([$userId]);
    if (!$stmt->fetchColumn()) throw new RuntimeException('Missing page owner.');
    return xinng_personal_page($pdo, $userId)['slug'] ?? null;
}

function xinng_check_page_change(PDO $pdo, int $userId, ?string $before): void {
    $after = xinng_personal_page($pdo, $userId)['slug'] ?? null;
    if ($before === $after) return;
    if ($after === null) {
        // Do not block deletion, but recreating a page must respect the same cooldown.
        $pdo->prepare('INSERT INTO personal_handle_limits(user_id,removed_slug) VALUES (?,?)
            ON DUPLICATE KEY UPDATE removed_slug=VALUES(removed_slug)')->execute([$userId,$before]);
        return;
    }
    if ($before === null) {
        $stmt = $pdo->prepare('SELECT removed_slug FROM personal_handle_limits WHERE user_id=?');
        $stmt->execute([$userId]);
        $before = $stmt->fetchColumn();
        if (!$before || $before === $after) return;
    }
    if ($until = xinng_handle_unlock($pdo, $userId)) {
        throw new XinngHandleCooldown("You can change your Xing handle again on $until.");
    }
    $pdo->prepare('INSERT INTO personal_handle_limits(user_id,changed_at) VALUES (?,UTC_TIMESTAMP())
        ON DUPLICATE KEY UPDATE changed_at=UTC_TIMESTAMP(), removed_slug=NULL')->execute([$userId]);
}
