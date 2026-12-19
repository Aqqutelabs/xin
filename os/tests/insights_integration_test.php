<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/bootstrap.php';

$pdo = os_db();
$userId = (int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if (!$userId) throw new RuntimeException('Insights integration test needs an existing user.');
$before = os_insights_snapshot($pdo, $userId, 'day');
$assert = static function (bool $condition, string $message): void {
    if (!$condition) throw new RuntimeException($message);
};

$pdo->beginTransaction();
try {
    $unique = os_uuid();
    $pdo->prepare("INSERT INTO os_projects(user_id,name,project_type,status,commitment_type) VALUES (?,?,'fixed','active','core')")
        ->execute([$userId, 'Insights test ' . $unique]);
    $projectId = (int)$pdo->lastInsertId();
    $pdo->prepare("INSERT INTO os_goals(user_id,title,status) VALUES (?,?,'active')")
        ->execute([$userId, 'Insights test ' . $unique]);
    $goalId = (int)$pdo->lastInsertId();

    $now = new DateTimeImmutable('now', new DateTimeZone('Africa/Lagos'));
    $timestamp = $now->format('Y-m-d H:i:s');
    $focusStartedAt = $now->modify('-15 minutes')->format('Y-m-d H:i:s');
    $manualStartedAt = $now->modify('-10 minutes')->format('Y-m-d H:i:s');
    $pdo->prepare("UPDATE os_projects SET status='completed',completed_at=? WHERE id=? AND user_id=?")
        ->execute([$timestamp, $projectId, $userId]);
    $pdo->prepare("INSERT INTO os_tasks(user_id,project_id,title,status,do_at,estimate_minutes,completed_at) VALUES (?,?,?,'done',?,15,?)")
        ->execute([$userId, $projectId, 'Insights test task', $timestamp, $timestamp]);
    $taskId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO os_task_completion_events(user_id,task_id,completed_at,source,completion_key) VALUES (?,?,?,\'test\',?)')
        ->execute([$userId, $taskId, $timestamp, 'insights-test-' . $unique]);
    $pdo->prepare("INSERT INTO os_goal_milestones(user_id,goal_id,project_id,title,status,achieved_at) VALUES (?,?,?,'Insights test milestone','achieved',?)")
        ->execute([$userId, $goalId, $projectId, $timestamp]);
    $pdo->prepare("INSERT INTO os_focus_sessions(user_id,task_id,intention,status,started_at,ended_at,accumulated_seconds) VALUES (?,?, 'Insights test', 'completed', ?, ?, 900)")
        ->execute([$userId, $taskId, $focusStartedAt, $timestamp]);
    $sessionId = (int)$pdo->lastInsertId();
    $pdo->prepare('INSERT INTO os_focus_intervals(session_id,user_id,task_id,project_id,started_at,ended_at,duration_seconds) VALUES (?,?,?,?,?,?,900)')
        ->execute([$sessionId, $userId, $taskId, $projectId, $focusStartedAt, $timestamp]);
    $pdo->prepare('INSERT INTO os_manual_time_logs(user_id,task_id,project_id,started_at,ended_at,duration_seconds,note) VALUES (?,?,?,?,?,600,?)')
        ->execute([$userId, $taskId, $projectId, $manualStartedAt, $timestamp, 'Insights test']);

    $snapshot = os_insights_snapshot($pdo, $userId, 'day');
    $assert($snapshot['metrics']['focus_seconds'] - $before['metrics']['focus_seconds'] === 900, 'Focus time must use saved interval duration.');
    $assert($snapshot['metrics']['tasks_completed'] - $before['metrics']['tasks_completed'] === 1, 'Tasks Slayed must count completion events.');
    $assert($snapshot['metrics']['tasks_planned'] - $before['metrics']['tasks_planned'] === 1, 'Execution denominator must count scheduled tasks.');
    $assert($snapshot['metrics']['planned_completed'] - $before['metrics']['planned_completed'] === 1, 'Execution must count planned tasks completed on their planned date.');
    $expectedScore = round($snapshot['metrics']['planned_completed'] / $snapshot['metrics']['tasks_planned'] * 100, 1);
    $assert($snapshot['metrics']['execution_score'] === $expectedScore, 'Execution score must compare planned tasks completed on their planned date against scheduled tasks.');
    $assert($snapshot['metrics']['achieved_milestones'] - $before['metrics']['achieved_milestones'] === 1, 'Outcomes must count achieved milestones.');
    $assert($snapshot['metrics']['completed_projects'] - $before['metrics']['completed_projects'] === 1, 'Outcomes must include delivered projects.');
    $testProject = array_values(array_filter($snapshot['projects'], static fn(array $project): bool => (int)$project['id'] === $projectId))[0] ?? null;
    $assert($testProject !== null && $testProject['focus_seconds'] === 900 && $testProject['manual_seconds'] === 600 && $testProject['actual_seconds'] === 1500 && $testProject['completed_tasks'] === 1, 'Project allocation must include focus and manual time alongside delivered work.');

    $invalidPeriodRejected = false;
    try {
        os_insights_snapshot($pdo, $userId, 'quarter');
    } catch (InvalidArgumentException) {
        $invalidPeriodRejected = true;
    }
    $assert($invalidPeriodRejected, 'Unsupported periods must be rejected.');
    echo "Insights integration test passed.\n";
} finally {
    $pdo->rollBack();
}
