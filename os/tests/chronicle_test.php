<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/bootstrap.php';

$pdo = os_db();
$ownerId = (int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if ($ownerId <= 0) {
    throw new RuntimeException('Chronicle integration test needs an existing user.');
}

$temporaryDirectory = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'flox-chronicle-' . bin2hex(random_bytes(8));
if (!mkdir($temporaryDirectory, 0700, true)) {
    throw new RuntimeException('Could not create Chronicle test directory.');
}
$path = $temporaryDirectory . DIRECTORY_SEPARATOR . 'chronicle.json';
$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
};

try {
    $snapshot = os_chronicle_sync_snapshot($pdo, $ownerId, $path);
    $contents = file_get_contents($path);
    $assert($contents !== false, 'Chronicle JSON must be written.');
    $document = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
    $assert($document['schema_version'] === 2, 'Chronicle must use the content snapshot schema.');
    $assert(isset($document['owners'][(string)$ownerId]['records']), 'Chronicle must store owner-scoped records.');
    $assert(!array_key_exists('events', $document), 'Chronicle must not be an action/event journal.');

    $expectedCounts = [
        'tasks' => (int)$pdo->query("SELECT COUNT(*) FROM os_tasks WHERE user_id = {$ownerId} AND status IN ('inbox','next','doing','waiting','done')")->fetchColumn(),
        'goals' => (int)$pdo->query("SELECT COUNT(*) FROM os_goals WHERE user_id = {$ownerId}")->fetchColumn(),
        'projects' => (int)$pdo->query("SELECT COUNT(*) FROM os_projects WHERE user_id = {$ownerId}")->fetchColumn(),
        'finance_transactions' => (int)$pdo->query("SELECT COUNT(*) FROM os_financial_transactions WHERE user_id = {$ownerId}")->fetchColumn(),
        'skills' => (int)$pdo->query("SELECT COUNT(*) FROM os_skills WHERE user_id = {$ownerId}")->fetchColumn(),
    ];
    foreach ($expectedCounts as $collection => $expectedCount) {
        $assert(count($snapshot['records'][$collection]) === $expectedCount, "Chronicle must include all owner {$collection} records.");
    }

    $taskQuery = $pdo->prepare(
        "SELECT id, title FROM os_tasks WHERE user_id = ? AND status IN ('inbox','next','doing','waiting','done') ORDER BY id LIMIT 1"
    );
    $taskQuery->execute([$ownerId]);
    $task = $taskQuery->fetch(PDO::FETCH_ASSOC);
    if ($task) {
        $snapshotTask = array_values(array_filter(
            $snapshot['records']['tasks'],
            static fn(array $record): bool => (int)$record['id'] === (int)$task['id']
        ))[0] ?? null;
        $assert($snapshotTask !== null && $snapshotTask['title'] === $task['title'], 'Chronicle must preserve actual task content.');
        $assert(array_key_exists('notes', $snapshotTask) && array_key_exists('subtasks', $snapshotTask), 'Task rows must retain their database fields and checklist content.');
    }

    $chatCount = $pdo->prepare("SELECT COUNT(*) FROM os_chat_messages m JOIN os_chat_threads t ON t.id = m.thread_id WHERE t.user_id = ? AND m.role IN ('user','assistant')");
    $chatCount->execute([$ownerId]);
    $actualMessageCount = (int)$chatCount->fetchColumn();
    $snapshotMessageCount = array_sum(array_map(
        static fn(array $thread): int => count($thread['messages']),
        $snapshot['records']['chats']
    ));
    $assert($snapshotMessageCount === $actualMessageCount, 'Chronicle must include actual owner chat messages.');
    if ($snapshotMessageCount > 0) {
        $firstThreadWithMessages = array_values(array_filter(
            $snapshot['records']['chats'],
            static fn(array $thread): bool => $thread['messages'] !== []
        ))[0];
        $assert(array_key_exists('content', $firstThreadWithMessages['messages'][0]), 'Chat snapshots must retain message content.');
    }

    if ($snapshot['records']['finance_transactions'] !== []) {
        $assert(array_key_exists('amount_minor', $snapshot['records']['finance_transactions'][0]), 'Finance snapshots must retain transaction amounts.');
    }

    $projectQuery = $pdo->prepare('SELECT id FROM os_projects WHERE user_id = ? ORDER BY id LIMIT 1');
    $projectQuery->execute([$ownerId]);
    $projectId = (int)$projectQuery->fetchColumn();
    if ($projectId > 0) {
        $pdo->beginTransaction();
        try {
            $title = 'Chronicle snapshot test ' . bin2hex(random_bytes(6));
            $pdo->prepare("INSERT INTO os_tasks(user_id,project_id,title,notes,status,do_bucket) VALUES (?,?,?,'snapshot content test','next','today')")
                ->execute([$ownerId, $projectId, $title]);
            $updatedSnapshot = os_chronicle_sync_snapshot($pdo, $ownerId, $path);
            $assert(
                in_array($title, array_column($updatedSnapshot['records']['tasks'], 'title'), true),
                'Refreshing Chronicle must capture newly saved database content.'
            );
        } finally {
            $pdo->rollBack();
        }
    }

    echo "Chronicle content snapshot test passed.\n";
} finally {
    foreach ([$path, $path . '.lock'] as $temporaryFile) {
        if (is_file($temporaryFile)) {
            unlink($temporaryFile);
        }
    }
    rmdir($temporaryDirectory);
}
