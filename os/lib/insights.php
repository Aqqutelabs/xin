<?php
declare(strict_types=1);

function os_insights_date_range(string $period): array
{
    $today = new DateTimeImmutable('today', new DateTimeZone('Africa/Lagos'));
    $from = match ($period) {
        'day' => $today,
        'week' => $today->modify('monday this week'),
        'month' => $today->modify('first day of this month'),
        'year' => $today->setDate((int)$today->format('Y'), 1, 1),
    };
    $days = (int)$from->diff($today)->days + 1;
    $previousTo = $from->modify('-1 day');
    $previousFrom = $previousTo->modify('-' . ($days - 1) . ' days');
    return [
        'from' => $from->format('Y-m-d'),
        'to' => $today->format('Y-m-d'),
        'previous_from' => $previousFrom->format('Y-m-d'),
        'previous_to' => $previousTo->format('Y-m-d'),
        'days' => $days,
    ];
}

function os_insights_run(PDO $pdo, string $sql, array $params): array
{
    $query = $pdo->prepare($sql);
    $query->execute($params);
    return $query->fetchAll();
}

function os_insights_interval_days(string $startedAt, ?string $endedAt, string $rangeStart, string $rangeEnd): array
{
    $timezone = new DateTimeZone('Africa/Lagos');
    $start = (new DateTimeImmutable($startedAt, $timezone))->getTimestamp();
    $end = $endedAt ? (new DateTimeImmutable($endedAt, $timezone))->getTimestamp() : (new DateTimeImmutable('now', $timezone))->getTimestamp();
    $windowStart = (new DateTimeImmutable($rangeStart, $timezone))->getTimestamp();
    $windowEnd = (new DateTimeImmutable($rangeEnd, $timezone))->getTimestamp();
    $start = max($start, $windowStart);
    $end = min($end, $windowEnd);
    if ($end <= $start) return [];

    $segments = [];
    $intervalStart = (new DateTimeImmutable('@' . $start))->setTimezone($timezone);
    $intervalEnd = (new DateTimeImmutable('@' . $end))->setTimezone($timezone);
    $cursor = (new DateTimeImmutable('@' . $start))->setTimezone($timezone)->setTime(0, 0);
    while ($cursor->getTimestamp() < $end) {
        $nextDay = $cursor->modify('+1 day');
        $seconds = os_interval_overlap_seconds($intervalStart, $intervalEnd, $cursor, $nextDay);
        if ($seconds > 0) $segments[$cursor->format('Y-m-d')] = $seconds;
        $cursor = $nextDay;
    }
    return $segments;
}

function os_insights_snapshot(PDO $pdo, int $userId, string $period): array
{
    if (!in_array($period, ['day', 'week', 'month', 'year'], true)) {
        throw new InvalidArgumentException('Choose a valid Insights period.');
    }

    $range = os_insights_date_range($period);
    $from = $range['from'];
    $to = $range['to'];
    $previousFrom = $range['previous_from'];
    $previousTo = $range['previous_to'];
    $trendStart = $period === 'day' ? (new DateTimeImmutable($to))->modify('-6 days')->format('Y-m-d') : $from;
    $allFrom = min($from, $previousFrom, $trendStart);
    $allTo = $to;
    $startAt = static fn(string $date): string => $date . ' 00:00:00';
    $endAt = static fn(string $date): string => (new DateTimeImmutable($date, new DateTimeZone('Africa/Lagos')))->modify('+1 day')->format('Y-m-d 00:00:00');
    $fromAt = $startAt($from);
    $toExclusive = $endAt($to);
    $previousFromAt = $startAt($previousFrom);
    $previousToExclusive = $endAt($previousTo);
    $allFromAt = $startAt($allFrom);
    $allToExclusive = $endAt($allTo);

    $completionRows = os_insights_run($pdo, 'SELECT DATE(completed_at) AS record_date,COUNT(*) AS total FROM os_task_completion_events WHERE user_id=? AND completed_at>=? AND completed_at<? GROUP BY DATE(completed_at)', [$userId, $allFromAt, $allToExclusive]);
    $plannedRows = os_insights_run($pdo, "SELECT DATE(COALESCE(do_at,due_at)) AS record_date,COUNT(*) AS total FROM os_tasks WHERE user_id=? AND status<>'cancelled' AND COALESCE(do_at,due_at)>=? AND COALESCE(do_at,due_at)<? GROUP BY DATE(COALESCE(do_at,due_at))", [$userId, $allFromAt, $allToExclusive]);
    $plannedCompletionRows = os_insights_run($pdo, "SELECT DATE(ce.completed_at) AS record_date,COUNT(DISTINCT t.id) AS total FROM os_task_completion_events ce JOIN os_tasks t ON t.id=ce.task_id AND t.user_id=ce.user_id WHERE ce.user_id=? AND ce.completed_at>=? AND ce.completed_at<? AND COALESCE(t.do_at,t.due_at)>=? AND COALESCE(t.do_at,t.due_at)<? AND DATE(COALESCE(t.do_at,t.due_at))=DATE(ce.completed_at) GROUP BY DATE(ce.completed_at)", [$userId, $allFromAt, $allToExclusive, $allFromAt, $allToExclusive]);
    $milestoneRows = os_insights_run($pdo, "SELECT DATE(achieved_at) AS record_date,COUNT(*) AS total FROM os_goal_milestones WHERE user_id=? AND status='achieved' AND achieved_at>=? AND achieved_at<? GROUP BY DATE(achieved_at)", [$userId, $allFromAt, $allToExclusive]);
    $daily = [];
    $focusByProject = [];
    $manualByProject = [];
    $focusEvidence = [];
    $manualEvidence = [];
    $focusIntervals = os_insights_run($pdo, 'SELECT fi.id,fi.task_id,fi.project_id,fi.started_at,fi.ended_at,t.title AS task_title,p.name AS project_name FROM os_focus_intervals fi LEFT JOIN os_tasks t ON t.id=fi.task_id AND t.user_id=fi.user_id LEFT JOIN os_projects p ON p.id=fi.project_id AND p.user_id=fi.user_id WHERE fi.user_id=? AND fi.started_at<? AND COALESCE(fi.ended_at,NOW())>? ORDER BY fi.started_at DESC', [$userId, $allToExclusive, $allFromAt]);
    $periodStartAt = $startAt($from);
    $periodEndAt = $endAt($to);
    foreach ($focusIntervals as $interval) {
        $segments = os_insights_interval_days((string)$interval['started_at'], $interval['ended_at'] ?: null, $allFromAt, $allToExclusive);
        foreach ($segments as $date => $seconds) {
            $daily[$date] ??= ['focus_seconds' => 0, 'completed' => 0, 'planned' => 0, 'planned_completed' => 0, 'milestones' => 0];
            $daily[$date]['focus_seconds'] += $seconds;
            if ($date >= $from && $date <= $to && $interval['project_id']) {
                $projectId = (int)$interval['project_id'];
                $focusByProject[$projectId] = ($focusByProject[$projectId] ?? 0) + $seconds;
            }
        }
        $currentSeconds = array_sum(os_insights_interval_days((string)$interval['started_at'], $interval['ended_at'] ?: null, $periodStartAt, $periodEndAt));
        if ($currentSeconds > 0 && count($focusEvidence) < 8) {
            $focusEvidence[] = ['id' => (int)$interval['id'], 'task_id' => $interval['task_id'] ? (int)$interval['task_id'] : null, 'project_id' => $interval['project_id'] ? (int)$interval['project_id'] : null, 'task_title' => $interval['task_title'], 'project_name' => $interval['project_name'], 'focus_seconds' => $currentSeconds, 'happened_at' => $interval['started_at']];
        }
    }
    $manualLogs = os_insights_run($pdo, 'SELECT mt.id,mt.task_id,mt.project_id,mt.started_at,mt.ended_at,mt.duration_seconds,t.title AS task_title,p.name AS project_name FROM os_manual_time_logs mt LEFT JOIN os_tasks t ON t.id=mt.task_id AND t.user_id=mt.user_id LEFT JOIN os_projects p ON p.id=mt.project_id AND p.user_id=mt.user_id WHERE mt.user_id=? AND mt.started_at<? AND mt.ended_at>? ORDER BY mt.started_at DESC', [$userId, $periodEndAt, $periodStartAt]);
    foreach ($manualLogs as $log) {
        $segments = os_insights_interval_days((string)$log['started_at'], (string)$log['ended_at'], $periodStartAt, $periodEndAt);
        $seconds = array_sum($segments);
        if ($seconds <= 0) continue;
        if ($log['project_id']) {
            $projectId = (int)$log['project_id'];
            $manualByProject[$projectId] = ($manualByProject[$projectId] ?? 0) + $seconds;
        }
        if (count($manualEvidence) < 5) $manualEvidence[] = ['id' => (int)$log['id'], 'task_id' => $log['task_id'] ? (int)$log['task_id'] : null, 'project_id' => $log['project_id'] ? (int)$log['project_id'] : null, 'task_title' => $log['task_title'], 'project_name' => $log['project_name'], 'duration_seconds' => $seconds, 'happened_at' => $log['started_at']];
    }
    foreach (['completed' => $completionRows, 'planned' => $plannedRows, 'planned_completed' => $plannedCompletionRows, 'milestones' => $milestoneRows] as $key => $rows) {
        foreach ($rows as $row) {
            $date = (string)$row['record_date'];
            $daily[$date] ??= ['focus_seconds' => 0, 'completed' => 0, 'planned' => 0, 'planned_completed' => 0, 'milestones' => 0];
            $daily[$date][$key] = (int)$row['total'];
        }
    }

    $sumDaily = static function (array $daily, string $start, string $end, string $key): int {
        $sum = 0;
        foreach ($daily as $date => $values) {
            if ($date >= $start && $date <= $end) $sum += $values[$key];
        }
        return $sum;
    };
    $focusSeconds = $sumDaily($daily, $from, $to, 'focus_seconds');
    $completed = $sumDaily($daily, $from, $to, 'completed');
    $plannedCompleted = $sumDaily($daily, $from, $to, 'planned_completed');
    $planned = $sumDaily($daily, $from, $to, 'planned');
    $milestones = $sumDaily($daily, $from, $to, 'milestones');
    $previousFocus = $sumDaily($daily, $previousFrom, $previousTo, 'focus_seconds');
    $previousCompleted = $sumDaily($daily, $previousFrom, $previousTo, 'completed');
    $previousPlannedCompleted = $sumDaily($daily, $previousFrom, $previousTo, 'planned_completed');
    $previousPlanned = $sumDaily($daily, $previousFrom, $previousTo, 'planned');
    $previousMilestones = $sumDaily($daily, $previousFrom, $previousTo, 'milestones');

    $trendBuckets = [];
    if ($period === 'year') {
        for ($month = 1; $month <= 12; $month++) {
            $start = sprintf('%s-%02d-01', substr($from, 0, 4), $month);
            $end = (new DateTimeImmutable($start))->modify('last day of this month')->format('Y-m-d');
            $trendBuckets[] = ['from' => $start, 'to' => min($end, $to), 'label' => date('M', strtotime($start))];
        }
    } elseif ($period === 'month') {
        $cursor = new DateTimeImmutable($from);
        while ($cursor->format('Y-m-d') <= $to) {
            $start = $cursor->format('Y-m-d');
            $end = min($cursor->modify('sunday this week')->format('Y-m-d'), $to);
            $trendBuckets[] = ['from' => $start, 'to' => $end, 'label' => $cursor->format('M j')];
            $cursor = (new DateTimeImmutable($end))->modify('+1 day');
        }
    } else {
        $start = $trendStart;
        $cursor = new DateTimeImmutable($start);
        while ($cursor->format('Y-m-d') <= $to) {
            $date = $cursor->format('Y-m-d');
            $trendBuckets[] = ['from' => $date, 'to' => $date, 'label' => $cursor->format('M j')];
            $cursor = $cursor->modify('+1 day');
        }
    }
    $trend = [];
    foreach ($trendBuckets as $bucket) {
        $focus = $sumDaily($daily, $bucket['from'], $bucket['to'], 'focus_seconds');
        $done = $sumDaily($daily, $bucket['from'], $bucket['to'], 'completed');
        $doneAsPlanned = $sumDaily($daily, $bucket['from'], $bucket['to'], 'planned_completed');
        $expected = $sumDaily($daily, $bucket['from'], $bucket['to'], 'planned');
        $trend[] = [
            'label' => $bucket['label'],
            'focus_seconds' => $focus,
            'completed' => $done,
            'planned_completed' => $doneAsPlanned,
            'planned' => $expected,
            'execution_score' => $expected > 0 ? round($doneAsPlanned / $expected * 100, 1) : null,
        ];
    }

    $projects = os_insights_run($pdo, "SELECT p.id,p.name,p.commitment_type,p.status,
        COALESCE((SELECT SUM(t.estimate_minutes) FROM os_tasks t WHERE t.user_id=p.user_id AND t.project_id=p.id AND t.status<>'cancelled' AND COALESCE(t.do_at,t.due_at)>=? AND COALESCE(t.do_at,t.due_at)<?),0) AS planned_minutes,
        (SELECT COUNT(*) FROM os_task_completion_events ce JOIN os_tasks t ON t.id=ce.task_id AND t.user_id=ce.user_id WHERE ce.user_id=p.user_id AND t.project_id=p.id AND ce.completed_at>=? AND ce.completed_at<?) AS completed_tasks,
        (SELECT COUNT(*) FROM os_goal_milestones m WHERE m.user_id=p.user_id AND m.project_id=p.id AND m.status='achieved' AND m.achieved_at>=? AND m.achieved_at<?) AS achieved_milestones
        FROM os_projects p WHERE p.user_id=? AND p.status NOT IN ('cancelled','archived') ORDER BY p.priority_rank,p.name", [$fromAt, $toExclusive, $fromAt, $toExclusive, $fromAt, $toExclusive, $userId]);

    $projectMoney = os_insights_run($pdo, "SELECT project_id,currency,
        SUM(CASE WHEN type='revenue' THEN amount_minor ELSE 0 END) AS income_minor,
        SUM(CASE WHEN type IN ('expense','interest_expense') THEN amount_minor ELSE 0 END) AS expense_minor
        FROM os_financial_transactions WHERE user_id=? AND project_id IS NOT NULL AND status='posted' AND voided_at IS NULL AND occurred_at>=? AND occurred_at<?
        AND type IN ('revenue','expense','interest_expense') GROUP BY project_id,currency ORDER BY project_id,currency", [$userId, $fromAt, $toExclusive]);
    $moneyByProject = [];
    foreach ($projectMoney as $row) $moneyByProject[(int)$row['project_id']][] = $row;
    foreach ($projects as &$project) {
        $project['id'] = (int)$project['id'];
        foreach (['planned_minutes', 'completed_tasks', 'achieved_milestones'] as $field) $project[$field] = (int)$project[$field];
        $project['focus_seconds'] = $focusByProject[$project['id']] ?? 0;
        $project['manual_seconds'] = $manualByProject[$project['id']] ?? 0;
        $project['actual_seconds'] = $project['focus_seconds'] + $project['manual_seconds'];
        $project['money'] = $moneyByProject[$project['id']] ?? [];
    }
    unset($project);

    $goals = os_insights_run($pdo, "SELECT g.id,g.title,g.status,g.deadline,
        (SELECT COUNT(*) FROM os_goal_milestones m WHERE m.user_id=g.user_id AND m.goal_id=g.id AND m.status='pending') AS pending_milestones,
        (SELECT COUNT(*) FROM os_goal_milestones m WHERE m.user_id=g.user_id AND m.goal_id=g.id AND m.status='achieved' AND m.achieved_at>=? AND m.achieved_at<?) AS period_milestones
        FROM os_goals g WHERE g.user_id=? AND g.status IN ('active','paused') ORDER BY g.priority,g.title", [$fromAt, $toExclusive, $userId]);

    $skills = os_insights_run($pdo, "SELECT s.id,s.name,s.mastery_level,s.importance_rating,
        COALESCE((SELECT SUM(e.practice_minutes) FROM os_skill_evidence e WHERE e.user_id=s.user_id AND e.skill_id=s.id AND e.verified=1 AND e.voided_at IS NULL AND e.practiced_at>=? AND e.practiced_at<?),0) AS practice_minutes,
        COALESCE((SELECT SUM(e.practice_minutes) FROM os_skill_evidence e WHERE e.user_id=s.user_id AND e.skill_id=s.id AND e.verified=1 AND e.voided_at IS NULL AND e.practiced_at>=? AND e.practiced_at<?),0) AS previous_practice_minutes,
        COALESCE((SELECT SUM(x.xp) FROM os_skill_xp_events x WHERE x.user_id=s.user_id AND x.skill_id=s.id AND x.created_at>=? AND x.created_at<?),0) AS period_xp,
        (SELECT COUNT(*) FROM os_skill_assessments a WHERE a.user_id=s.user_id AND a.skill_id=s.id AND a.assessed_at>=? AND a.assessed_at<?) AS assessments
        FROM os_skills s WHERE s.user_id=? AND s.status<>'archived' ORDER BY s.importance_rating DESC,s.name", [$fromAt, $toExclusive, $previousFromAt, $previousToExclusive, $fromAt, $toExclusive, $fromAt, $toExclusive, $userId]);

    $finance = os_insights_run($pdo, "SELECT currency,
        SUM(CASE WHEN occurred_at>=? AND occurred_at<? AND type='revenue' THEN amount_minor ELSE 0 END) AS income_minor,
        SUM(CASE WHEN occurred_at>=? AND occurred_at<? AND type IN ('expense','interest_expense') THEN amount_minor ELSE 0 END) AS expense_minor,
        SUM(CASE WHEN occurred_at>=? AND occurred_at<? AND type='revenue' THEN amount_minor ELSE 0 END) AS previous_income_minor,
        SUM(CASE WHEN occurred_at>=? AND occurred_at<? AND type IN ('expense','interest_expense') THEN amount_minor ELSE 0 END) AS previous_expense_minor,
        SUM(CASE WHEN occurred_at>=? AND occurred_at<? THEN 1 ELSE 0 END) AS transaction_count
        FROM os_financial_transactions WHERE user_id=? AND status='posted' AND voided_at IS NULL AND occurred_at>=? AND occurred_at<?
        AND type IN ('revenue','expense','interest_expense') GROUP BY currency ORDER BY currency", [$fromAt, $toExclusive, $fromAt, $toExclusive, $previousFromAt, $previousToExclusive, $previousFromAt, $previousToExclusive, $fromAt, $toExclusive, $userId, $allFromAt, $allToExclusive]);
    $debtPayments = os_insights_run($pdo, "SELECT d.currency,
        SUM(CASE WHEN dp.paid_at>=? AND dp.paid_at<? THEN dp.principal_minor ELSE 0 END) AS principal_repaid_minor,
        SUM(CASE WHEN dp.paid_at>=? AND dp.paid_at<? THEN dp.principal_minor ELSE 0 END) AS previous_principal_repaid_minor
        FROM os_debt_payments dp JOIN os_debts d ON d.id=dp.debt_id AND d.user_id=dp.user_id
        WHERE dp.user_id=? AND dp.reversed_at IS NULL AND dp.paid_at>=? AND dp.paid_at<? GROUP BY d.currency ORDER BY d.currency", [$fromAt, $toExclusive, $previousFromAt, $previousToExclusive, $userId, $allFromAt, $allToExclusive]);
    $completedProjects = os_insights_run($pdo, "SELECT COUNT(*) AS total FROM os_projects WHERE user_id=? AND status='completed' AND completed_at>=? AND completed_at<?", [$userId, $fromAt, $toExclusive])[0]['total'] ?? 0;

    $evidence = [];
    foreach (os_insights_run($pdo, "SELECT ce.task_id AS id,t.title,p.id AS project_id,p.name AS project_name,ce.completed_at AS happened_at FROM os_task_completion_events ce JOIN os_tasks t ON t.id=ce.task_id AND t.user_id=ce.user_id JOIN os_projects p ON p.id=t.project_id AND p.user_id=t.user_id WHERE ce.user_id=? AND ce.completed_at>=? AND ce.completed_at<? ORDER BY ce.completed_at DESC LIMIT 8", [$userId, $fromAt, $toExclusive]) as $row) {
        $evidence[] = ['type' => 'task', 'id' => (int)$row['id'], 'title' => $row['title'], 'project_id' => (int)$row['project_id'], 'project_name' => $row['project_name'], 'happened_at' => $row['happened_at']];
    }
    foreach (os_insights_run($pdo, "SELECT m.id,m.title,m.goal_id,g.title AS goal_title,m.project_id,p.name AS project_name,m.achieved_at AS happened_at FROM os_goal_milestones m JOIN os_goals g ON g.id=m.goal_id AND g.user_id=m.user_id LEFT JOIN os_projects p ON p.id=m.project_id AND p.user_id=m.user_id WHERE m.user_id=? AND m.status='achieved' AND m.achieved_at>=? AND m.achieved_at<? ORDER BY m.achieved_at DESC LIMIT 5", [$userId, $fromAt, $toExclusive]) as $row) {
        $evidence[] = ['type' => 'milestone', 'id' => (int)$row['id'], 'title' => $row['title'], 'goal_id' => (int)$row['goal_id'], 'goal_title' => $row['goal_title'], 'project_id' => $row['project_id'] ? (int)$row['project_id'] : null, 'project_name' => $row['project_name'], 'happened_at' => $row['happened_at']];
    }
    foreach (os_insights_run($pdo, "SELECT id,type,description,project_id,amount_minor,currency,occurred_at AS happened_at FROM os_financial_transactions WHERE user_id=? AND status='posted' AND voided_at IS NULL AND type IN ('revenue','expense','interest_expense') AND occurred_at>=? AND occurred_at<? ORDER BY occurred_at DESC LIMIT 5", [$userId, $fromAt, $toExclusive]) as $row) {
        $evidence[] = ['type' => 'transaction', 'id' => (int)$row['id'], 'title' => $row['description'], 'transaction_type' => $row['type'], 'project_id' => $row['project_id'] ? (int)$row['project_id'] : null, 'amount_minor' => (int)$row['amount_minor'], 'currency' => $row['currency'], 'happened_at' => $row['happened_at']];
    }
    foreach ($focusEvidence as $row) {
        $evidence[] = ['type' => 'focus', 'id' => $row['id'], 'title' => $row['task_title'] ?: ($row['project_name'] ?: 'Unlinked focus'), 'task_id' => $row['task_id'], 'project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'focus_seconds' => $row['focus_seconds'], 'happened_at' => $row['happened_at']];
    }
    foreach ($manualEvidence as $row) {
        $evidence[] = ['type' => 'time_log', 'id' => $row['id'], 'title' => $row['task_title'] ?: ($row['project_name'] ?: 'Unlinked manual time'), 'task_id' => $row['task_id'], 'project_id' => $row['project_id'], 'project_name' => $row['project_name'], 'duration_seconds' => $row['duration_seconds'], 'happened_at' => $row['happened_at']];
    }
    foreach ($skills as $skill) {
        if ((int)$skill['practice_minutes'] > 0 || (int)$skill['assessments'] > 0) {
            $evidence[] = ['type' => 'skill', 'id' => (int)$skill['id'], 'title' => $skill['name'], 'practice_minutes' => (int)$skill['practice_minutes'], 'assessments' => (int)$skill['assessments']];
        }
    }

    $label = match ($period) { 'day' => 'Today', 'week' => 'This week', 'month' => 'This month', 'year' => 'This year' };
    return [
        'period' => ['key' => $period, 'label' => $label, 'from' => $from, 'to' => $to, 'previous_from' => $previousFrom, 'previous_to' => $previousTo],
        'metrics' => [
            'focus_seconds' => $focusSeconds,
            'previous_focus_seconds' => $previousFocus,
            'tasks_completed' => $completed,
            'previous_tasks_completed' => $previousCompleted,
            'tasks_planned' => $planned,
            'planned_completed' => $plannedCompleted,
            'execution_score' => $planned > 0 ? round($plannedCompleted / $planned * 100, 1) : null,
            'previous_tasks_planned' => $previousPlanned,
            'previous_planned_completed' => $previousPlannedCompleted,
            'previous_execution_score' => $previousPlanned > 0 ? round($previousPlannedCompleted / $previousPlanned * 100, 1) : null,
            'achieved_milestones' => $milestones,
            'previous_achieved_milestones' => $previousMilestones,
            'completed_projects' => (int)$completedProjects,
            'active_goals' => count($goals),
        ],
        'trend' => $trend,
        'projects' => $projects,
        'goals' => $goals,
        'skills' => $skills,
        'finance' => ['currencies' => $finance, 'debt_payments' => $debtPayments],
        'evidence' => $evidence,
    ];
}
