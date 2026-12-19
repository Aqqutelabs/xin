<?php
declare(strict_types=1);

function os_chronicle_snapshot_records(PDO $pdo, int $ownerId): array
{
    if ($ownerId <= 0) {
        throw new InvalidArgumentException('Chronicle snapshots require an authenticated owner.');
    }

    $projectsQuery = $pdo->prepare('SELECT * FROM os_projects WHERE user_id = ? ORDER BY priority_rank, id');
    $projectsQuery->execute([$ownerId]);
    $projects = $projectsQuery->fetchAll(PDO::FETCH_ASSOC);

    $goalsQuery = $pdo->prepare('SELECT * FROM os_goals WHERE user_id = ? ORDER BY priority, target_date, id');
    $goalsQuery->execute([$ownerId]);
    $goals = $goalsQuery->fetchAll(PDO::FETCH_ASSOC);

    $milestonesQuery = $pdo->prepare('SELECT * FROM os_goal_milestones WHERE user_id = ? ORDER BY goal_id, id');
    $milestonesQuery->execute([$ownerId]);
    $milestonesByGoal = [];
    foreach ($milestonesQuery->fetchAll(PDO::FETCH_ASSOC) as $milestone) {
        $milestonesByGoal[(int)$milestone['goal_id']][] = $milestone;
    }
    foreach ($goals as &$goal) {
        $goal['milestones'] = $milestonesByGoal[(int)$goal['id']] ?? [];
    }
    unset($goal);

    $tasksQuery = $pdo->prepare(
        "SELECT t.*, p.name AS project
         FROM os_tasks t
         LEFT JOIN os_projects p ON p.id = t.project_id AND p.user_id = t.user_id
         WHERE t.user_id = ? AND t.status IN ('inbox', 'next', 'doing', 'waiting', 'done')
         ORDER BY FIELD(t.status, 'doing', 'next', 'inbox', 'waiting', 'done'),
                  t.priority, t.due_at, t.id"
    );
    $tasksQuery->execute([$ownerId]);
    $tasks = $tasksQuery->fetchAll(PDO::FETCH_ASSOC);

    $subtasksQuery = $pdo->prepare('SELECT * FROM os_task_subtasks WHERE user_id = ? ORDER BY task_id, id');
    $subtasksQuery->execute([$ownerId]);
    $subtasksByTask = [];
    foreach ($subtasksQuery->fetchAll(PDO::FETCH_ASSOC) as $subtask) {
        $subtasksByTask[(int)$subtask['task_id']][] = $subtask;
    }
    foreach ($tasks as &$task) {
        $task['subtasks'] = $subtasksByTask[(int)$task['id']] ?? [];
    }
    unset($task);

    $threadsQuery = $pdo->prepare(
        'SELECT * FROM os_chat_threads WHERE user_id = ? ORDER BY COALESCE(last_message_at, updated_at) DESC, id DESC'
    );
    $threadsQuery->execute([$ownerId]);
    $threads = [];
    foreach ($threadsQuery->fetchAll(PDO::FETCH_ASSOC) as $thread) {
        $thread['messages'] = [];
        $threads[(int)$thread['id']] = $thread;
    }

    if ($threads !== []) {
        $messagesQuery = $pdo->prepare(
            "SELECT m.*
             FROM os_chat_messages m
             JOIN os_chat_threads t ON t.id = m.thread_id
             WHERE t.user_id = ? AND m.role IN ('user', 'assistant')
             ORDER BY m.thread_id, m.id"
        );
        $messagesQuery->execute([$ownerId]);
        foreach ($messagesQuery->fetchAll(PDO::FETCH_ASSOC) as $message) {
            $threads[(int)$message['thread_id']]['messages'][] = $message;
        }
    }

    $transactionsQuery = $pdo->prepare(
        'SELECT * FROM os_financial_transactions WHERE user_id = ? ORDER BY occurred_at DESC, id DESC'
    );
    $transactionsQuery->execute([$ownerId]);
    $transactions = $transactionsQuery->fetchAll(PDO::FETCH_ASSOC);

    $skillsQuery = $pdo->prepare('SELECT * FROM os_skills WHERE user_id = ? ORDER BY name, id');
    $skillsQuery->execute([$ownerId]);
    $skills = $skillsQuery->fetchAll(PDO::FETCH_ASSOC);

    $practiceQuery = $pdo->prepare('SELECT * FROM os_skill_xp_events WHERE user_id = ? ORDER BY skill_id, created_at, id');
    $practiceQuery->execute([$ownerId]);
    $practiceBySkill = [];
    foreach ($practiceQuery->fetchAll(PDO::FETCH_ASSOC) as $practice) {
        $practiceBySkill[(int)$practice['skill_id']][] = $practice;
    }
    foreach ($skills as &$skill) {
        $skill['practice_history'] = $practiceBySkill[(int)$skill['id']] ?? [];
    }
    unset($skill);

    return [
        'tasks' => $tasks,
        'goals' => $goals,
        'projects' => $projects,
        'chats' => array_values($threads),
        'finance_transactions' => $transactions,
        'skills' => $skills,
    ];
}

function os_chronicle_sync_snapshot(PDO $pdo, int $ownerId, ?string $path = null): array
{
    if ($ownerId <= 0) {
        throw new InvalidArgumentException('Chronicle snapshots require an authenticated owner.');
    }

    $path ??= dirname(__DIR__) . '/private/chronicle.json';
    $directory = dirname($path);
    if (is_link($directory) || (file_exists($path) && is_link($path))) {
        throw new RuntimeException('Chronicle storage must not use symbolic links.');
    }
    if (!is_dir($directory) && !mkdir($directory, 0700, true) && !is_dir($directory)) {
        throw new RuntimeException('Chronicle storage directory could not be created.');
    }

    $snapshot = [
        'owner_id' => $ownerId,
        'generated_at' => (new DateTimeImmutable('now', new DateTimeZone('UTC')))->format('Y-m-d\TH:i:s.u\Z'),
        'records' => os_chronicle_snapshot_records($pdo, $ownerId),
    ];

    $lockPath = $path . '.lock';
    if (is_link($lockPath)) {
        throw new RuntimeException('Chronicle lock file must not be a symbolic link.');
    }
    $lock = fopen($lockPath, 'c');
    if ($lock === false) {
        throw new RuntimeException('Chronicle lock file could not be opened.');
    }

    try {
        if (!flock($lock, LOCK_EX)) {
            throw new RuntimeException('Chronicle lock could not be acquired.');
        }

        $document = ['schema_version' => 2, 'generated_at' => $snapshot['generated_at'], 'owners' => []];
        if (is_file($path)) {
            $contents = file_get_contents($path);
            if ($contents === false) {
                throw new RuntimeException('Chronicle file could not be read.');
            }
            try {
                $existing = json_decode($contents, true, 512, JSON_THROW_ON_ERROR);
            } catch (JsonException $exception) {
                throw new RuntimeException('Chronicle file contains invalid JSON.', 0, $exception);
            }
            if (
                is_array($existing)
                && ($existing['schema_version'] ?? null) === 2
                && isset($existing['owners'])
                && is_array($existing['owners'])
            ) {
                $document = $existing;
            }
        }
        $document['generated_at'] = $snapshot['generated_at'];
        $document['owners'][(string)$ownerId] = $snapshot;

        try {
            $json = json_encode(
                $document,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
            ) . PHP_EOL;
        } catch (JsonException $exception) {
            throw new RuntimeException('Chronicle snapshot could not be encoded.', 0, $exception);
        }

        $temporaryPath = tempnam($directory, '.chronicle-');
        if ($temporaryPath === false) {
            throw new RuntimeException('Chronicle temporary file could not be created.');
        }
        try {
            $written = file_put_contents($temporaryPath, $json, LOCK_EX);
            if ($written !== strlen($json)) {
                throw new RuntimeException('Chronicle snapshot could not be fully written.');
            }
            if (!rename($temporaryPath, $path)) {
                throw new RuntimeException('Chronicle snapshot could not be replaced.');
            }
            chmod($path, 0600);
        } finally {
            if (is_file($temporaryPath)) {
                unlink($temporaryPath);
            }
        }
    } finally {
        flock($lock, LOCK_UN);
        fclose($lock);
    }

    return $snapshot;
}
