<?php
declare(strict_types=1);

// The newest claim starts the cooldown. Prior claims stay reserved for redirects.
function askUnlockTime(int $id): ?string {
    $time = askQuery("SELECT DATE_FORMAT(MAX(claimed_at) + INTERVAL 72 HOUR, '%Y-%m-%dT%H:%i:%sZ')
        FROM ask_handles WHERE user_id=? AND claimed_at > UTC_TIMESTAMP() - INTERVAL 72 HOUR", [$id])->fetchColumn();
    return $time ?: null;
}

function askChangeHandle(int $id, bool $save): void {
    global $pdo;
    $new = is_string($_POST['handle'] ?? null) ? strtolower(trim($_POST['handle'])) : '';
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{1,28}[a-z0-9]$/D', $new))
        askFail('Use 3–30 letters, numbers, hyphens or underscores. Start and end with a letter or number.');
    if (preg_match('/-\d+$/D', $new))
        askFail('Endings like -5 are reserved for automatic links.');
    if (in_array($new, xinng_reserved_back_halves(), true))
        askFail('That handle is reserved.',409);

    if ($save) $pdo->beginTransaction();
    $current = askQuery('SELECT handle FROM ask_profiles WHERE user_id=?'.($save ? ' FOR UPDATE' : ''), [$id])->fetchColumn();
    if ($new === $current) askFail('This is your current handle.');
    if ($until = askUnlockTime($id))
        askFail('You can change your handle again on '.gmdate('M j, Y H:i',strtotime($until)).' UTC.',429);

    $taken = 'This handle is already taken.';
    $owner = askQuery('SELECT user_id FROM ask_handles WHERE handle=?',[$new])->fetchColumn();
    if ($owner && (int)$owner !== $id) askFail($taken,409);
    if (!$save) exit('OK');

    try {
        // Reserve the initial generated link too. Never transfer an alias to another user.
        askQuery('INSERT INTO ask_handles(handle,user_id,claimed_at) VALUES (?,?,UTC_TIMESTAMP())
            ON DUPLICATE KEY UPDATE claimed_at=claimed_at',[$current,$id]);
        if ($owner) {
            askQuery('UPDATE ask_handles SET claimed_at=UTC_TIMESTAMP() WHERE handle=? AND user_id=?',[$new,$id]);
        } else {
            askQuery('INSERT INTO ask_handles(handle,user_id,claimed_at) VALUES (?,?,UTC_TIMESTAMP())',[$new,$id]);
        }
        askQuery('UPDATE ask_profiles SET handle=? WHERE user_id=?',[$new,$id]);
        $pdo->commit();
    } catch (PDOException $e) {
        if (($e->errorInfo[1] ?? 0) === 1062) askFail($taken,409);
        throw $e;
    }
    exit('OK');
}
