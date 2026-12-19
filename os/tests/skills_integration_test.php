<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/lib/bootstrap.php';

$pdo = os_db();
$userId = (int)$pdo->query('SELECT id FROM users ORDER BY id LIMIT 1')->fetchColumn();
if (!$userId) {
    throw new RuntimeException('Skills integration test needs an existing user.');
}

$assert = static function (bool $condition, string $message): void {
    if (!$condition) {
        throw new RuntimeException($message);
    }
    echo "PASS: {$message}\n";
};

$pdo->beginTransaction();
try {
    $q = $pdo->prepare("INSERT INTO os_goals (user_id, title, status, goal_type, measurement_type, created_at, updated_at) VALUES (?, ?, 'active', 'major_achievement', 'skill_mastery', NOW(), NOW())");
    $q->execute([$userId, 'Goal ' . os_uuid()]);
    $goalId = (int)$pdo->lastInsertId();

    $q = $pdo->prepare("INSERT INTO os_projects (user_id, name, project_type, status, created_at, updated_at) VALUES (?, ?, 'fixed', 'active', NOW(), NOW())");
    $q->execute([$userId, 'Proj ' . os_uuid()]);
    $projectId = (int)$pdo->lastInsertId();

    $skillA = os_skill_save($pdo, $userId, [
        'name' => 'NDT Ultrasonics ' . os_uuid(),
        'category' => 'Engineering',
        'why' => 'Core field inspection mastery',
        'starting_level' => 'exploring',
        'target_level' => 'advanced',
        'practice_plan' => '3x weekly calibration drills',
        'rubric_notes' => 'Zero false negatives on test weld blocks',
        'confidence' => 2,
        'xp_per_10_minutes' => 1,
        'daily_xp_cap' => 12,
        'goal_ids' => [$goalId],
        'project_ids' => [$projectId],
    ]);

    $skillB = os_skill_save($pdo, $userId, [
        'name' => 'Signal Interpretation ' . os_uuid(),
        'category' => 'Engineering',
        'target_level' => 'proficient',
    ]);

    $rowA = os_skill_owned($pdo, $skillA, $userId);
    $assert($rowA['mastery_level'] === 'unassessed', 'New skills start unassessed regardless of XP or target');
    $assert((int)$rowA['policy_version'] === 1, 'Initial XP policy version is 1');

    // Practice XP + daily cap enforcement + explicit override
    $pracKey = os_uuid();
    $p1 = os_skill_log_practice($pdo, $userId, [
        'skill_id' => $skillA,
        'minutes' => 100,
        'title' => 'Weld block calibration',
        'idempotency_key' => $pracKey,
    ]);
    $assert($p1['xp_awarded'] === 10 && !$p1['capped'], '100m practice awards 10 XP');
    $p1Retry = os_skill_log_practice($pdo, $userId, [
        'skill_id' => $skillA,
        'minutes' => 100,
        'title' => 'Weld block calibration',
        'idempotency_key' => $pracKey,
    ]);
    $assert($p1Retry['event_id'] === $p1['event_id'], 'Practice retries are idempotent');

    $p2 = os_skill_log_practice($pdo, $userId, [
        'skill_id' => $skillA,
        'minutes' => 50,
        'title' => 'Afternoon scan drills',
    ]);
    $assert($p2['xp_awarded'] === 2 && $p2['capped'], 'Daily cap (12 XP) caps second session at remaining 2 XP');

    $p3 = os_skill_log_practice($pdo, $userId, [
        'skill_id' => $skillA,
        'minutes' => 30,
        'title' => 'Supervised field intensive',
        'summary' => 'Approved intensive workshop override',
        'cap_override' => true,
    ]);
    $assert($p3['xp_awarded'] === 3 && !$p3['capped'], 'Explicit cap override with note awards full XP');

    // Policy version change preserves historical XP
    os_skill_save($pdo, $userId, [
        'id' => $skillA,
        'name' => $rowA['name'],
        'xp_per_10_minutes' => 2,
        'daily_xp_cap' => 20,
        'policy_reason' => 'Increased weighting for lab reps',
    ]);
    $detailAfterPolicy = os_skill_detail($pdo, $userId, $skillA);
    $assert((int)$detailAfterPolicy['skill']['policy_version'] === 2 && count($detailAfterPolicy['policies']) === 2, 'Updating XP formula creates policy v2 snapshot');
    $assert($detailAfterPolicy['skill']['total_xp'] === 15, 'Historical XP events are untouched when policy changes');
    $assert($detailAfterPolicy['skill']['mastery_level'] === 'unassessed', 'Accumulating XP alone never promotes mastery_level');

    // Focus session partitioning without double-counting
    $pdo->prepare("INSERT INTO os_tasks (user_id, project_id, title, status, effort_category, created_at, updated_at) VALUES (?, ?, 'Scan specimen', 'next', 'complex', NOW(), NOW())")->execute([$userId, $projectId]);
    $taskId = (int)$pdo->lastInsertId();
    os_skill_sync_task_links($pdo, $userId, $taskId, [
        ['skill_id' => $skillA, 'xp_allocation_percent' => 60, 'difficulty_level' => 'practicing'],
        ['skill_id' => $skillB, 'xp_allocation_percent' => 40, 'difficulty_level' => 'developing'],
    ]);

    $pdo->prepare("INSERT INTO os_focus_sessions (user_id, task_id, status, planned_duration_minutes, accumulated_seconds, started_at, ended_at, completed_at) VALUES (?, ?, 'completed', 30, 1800, DATE_SUB(NOW(), INTERVAL 35 MINUTE), NOW(), NOW())")->execute([$userId, $taskId]);
    $sessionId = (int)$pdo->lastInsertId();

    $alloc1 = os_skill_log_practice($pdo, $userId, [
        'skill_id' => $skillA,
        'focus_session_id' => $sessionId,
        'minutes' => 20,
    ]);
    $assert($alloc1['minutes'] === 20 && $alloc1['xp_awarded'] === 4, '20m focus allocation uses v2 policy (2 XP/10m = 4 XP)');

    $overAllocated = false;
    try {
        os_skill_log_practice($pdo, $userId, [
            'skill_id' => $skillB,
            'focus_session_id' => $sessionId,
            'minutes' => 15,
        ]);
    } catch (InvalidArgumentException) {
        $overAllocated = true;
    }
    $assert($overAllocated, 'Focus session cannot allocate more minutes than actual accumulated duration');

    $alloc2 = os_skill_log_practice($pdo, $userId, [
        'skill_id' => $skillB,
        'focus_session_id' => $sessionId,
        'minutes' => 10,
    ]);
    $assert($alloc2['minutes'] === 10 && $alloc2['xp_awarded'] === 1, 'Remaining 10m of focus session allocates cleanly to second skill');

    // Reversal restores focus session unallocated time and keeps ledger history
    os_skill_reverse_event($pdo, $userId, $alloc2['event_id'], 'Reallocate test');
    $snap = os_skills_snapshot($pdo, $userId, os_lagos_today(), os_lagos_today(), 'active');
    $foundUnalloc = array_values(array_filter($snap['unallocated_sessions'], static fn(array $s): bool => $s['id'] === $sessionId));
    $assert(count($foundUnalloc) === 1 && $foundUnalloc[0]['remaining_minutes'] === 10, 'Reversing focus allocation releases 10m back to session');

    // Deliverable requires evidence; Assessment updates mastery_level
    $deliv = os_skill_log_deliverable($pdo, $userId, [
        'skill_id' => $skillA,
        'title' => 'Calibration report #14',
        'summary' => 'Verified on steel block specimen',
        'rubric_grade' => 'strong',
    ]);
    $assert($deliv['xp_awarded'] === 18, 'Strong deliverable awards 18 XP');

    $assess = os_skill_record_assessment($pdo, $userId, [
        'skill_id' => $skillA,
        'level_after' => 'proficient',
        'rubric_grade' => 'solid',
        'confidence' => 4,
        'notes' => 'Passed blind flaw detection benchmark',
        'next_review_at' => '2026-12-01',
    ]);
    $assert($assess['xp_awarded'] === 20 && $assess['level_before'] === 'unassessed' && $assess['level_after'] === 'proficient', 'Assessment transitions mastery_level from unassessed to proficient');

    // Task completion XP split & reversal
    os_complete_task($pdo, $userId, $taskId, 'todo');
    $detailA = os_skill_detail($pdo, $userId, $skillA);
    $detailB = os_skill_detail($pdo, $userId, $skillB);
    // Complex task = 20 XP -> 60% = 12 XP to A, 40% = 8 XP to B
    // Skill A total: 15 (manual) + 4 (focus) + 18 (deliverable) + 20 (assessment) + 12 (task) = 69 XP
    $assert($detailA['skill']['total_xp'] === 69 && $detailB['skill']['total_xp'] === 8, 'Task completion splits XP accurately across linked skills');

    $compId = (int)$pdo->query("SELECT id FROM os_task_completion_events WHERE user_id = {$userId} AND task_id = {$taskId} ORDER BY id DESC LIMIT 1")->fetchColumn();
    os_reverse_task_xp($pdo, $userId, $taskId, $compId);
    $detailAAfterRev = os_skill_detail($pdo, $userId, $skillA);
    $assert($detailAAfterRev['skill']['total_xp'] === 57, 'Reopening task reverses task XP cleanly via reversal ledger entry');

    // Archiving goal preserves skill history
    $pdo->prepare("UPDATE os_goals SET status = 'archived' WHERE id = ? AND user_id = ?")->execute([$goalId, $userId]);
    $detailAfterGoalArchive = os_skill_detail($pdo, $userId, $skillA);
    $assert($detailAfterGoalArchive['skill']['total_xp'] === 57 && count($detailAfterGoalArchive['goals']) === 1, 'Archiving linked goal preserves skill history and goal provenance');

    echo "PASS: transactional Skills progression, focus allocation, competence assessment, and reversal integration\n";
} finally {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
}
