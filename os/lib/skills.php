<?php
declare(strict_types=1);

function os_skills_ensure_schema(PDO $pdo): void
{
    static $ready = [];
    $key = spl_object_id($pdo);
    if (isset($ready[$key])) return;

    $pdo->exec("ALTER TABLE os_skills MODIFY COLUMN mastery_level ENUM('unassessed','exploring','developing','practicing','proficient','beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'unassessed'");
    foreach ([
        "category VARCHAR(80) NULL AFTER name",
        "why TEXT NULL AFTER category",
        "starting_level VARCHAR(24) NOT NULL DEFAULT 'unassessed' AFTER mastery_level",
        "target_level VARCHAR(24) NOT NULL DEFAULT 'proficient' AFTER starting_level",
        "practice_plan TEXT NULL AFTER target_level",
        "rubric_notes TEXT NULL AFTER practice_plan",
        "confidence TINYINT UNSIGNED NULL AFTER rubric_notes",
        "importance_rating TINYINT UNSIGNED NULL AFTER confidence",
        "xp_per_10_minutes TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER confidence",
        "daily_xp_cap INT UNSIGNED NOT NULL DEFAULT 12 AFTER xp_per_10_minutes",
        "policy_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER daily_xp_cap",
        "last_practiced_at DATETIME NULL AFTER policy_version",
        "next_review_at DATE NULL AFTER last_practiced_at",
        "status ENUM('active','paused','archived') NOT NULL DEFAULT 'active' AFTER next_review_at",
    ] as $column) {
        $pdo->exec("ALTER TABLE os_skills ADD COLUMN IF NOT EXISTS {$column}");
    }

    $queries = [
        "CREATE TABLE IF NOT EXISTS os_skill_goal_links (
            skill_id BIGINT UNSIGNED NOT NULL,
            goal_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            contribution_note VARCHAR(500) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (skill_id, goal_id),
            INDEX idx_os_sgl_goal (goal_id),
            CONSTRAINT fk_os_sgl_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_sgl_goal FOREIGN KEY (goal_id) REFERENCES os_goals(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_sgl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_skill_project_links (
            skill_id BIGINT UNSIGNED NOT NULL,
            project_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (skill_id, project_id),
            INDEX idx_os_spl_project (project_id),
            CONSTRAINT fk_os_spl_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_spl_project FOREIGN KEY (project_id) REFERENCES os_projects(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_spl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_skill_evidence (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            skill_id BIGINT UNSIGNED NOT NULL,
            task_id BIGINT UNSIGNED NULL,
            project_id BIGINT UNSIGNED NULL,
            focus_session_id BIGINT UNSIGNED NULL,
            evidence_type ENUM('practice_log','deliverable','assessment','note','link','certificate') NOT NULL DEFAULT 'practice_log',
            title VARCHAR(255) NOT NULL,
            summary TEXT NULL,
            artifact_url VARCHAR(2048) NULL,
            rubric_grade ENUM('baseline','solid','strong','exceptional') NULL,
            practice_minutes INT UNSIGNED NOT NULL DEFAULT 0,
            verified TINYINT(1) NOT NULL DEFAULT 1,
            practiced_at DATETIME NOT NULL,
            voided_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_se_skill (user_id, skill_id, practiced_at),
            CONSTRAINT fk_os_se_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_se_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_se_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE SET NULL,
            CONSTRAINT fk_os_se_project FOREIGN KEY (project_id) REFERENCES os_projects(id) ON DELETE SET NULL,
            CONSTRAINT fk_os_se_session FOREIGN KEY (focus_session_id) REFERENCES os_focus_sessions(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_focus_skill_allocations (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            session_id BIGINT UNSIGNED NOT NULL,
            skill_id BIGINT UNSIGNED NOT NULL,
            allocated_seconds INT UNSIGNED NOT NULL,
            evidence_id BIGINT UNSIGNED NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_focus_skill (session_id, skill_id),
            INDEX idx_os_fsa_skill (user_id, skill_id),
            CONSTRAINT fk_os_fsa_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_fsa_session FOREIGN KEY (session_id) REFERENCES os_focus_sessions(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_fsa_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_fsa_evidence FOREIGN KEY (evidence_id) REFERENCES os_skill_evidence(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_skill_assessments (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            skill_id BIGINT UNSIGNED NOT NULL,
            level_before VARCHAR(24) NOT NULL,
            level_after VARCHAR(24) NOT NULL,
            confidence TINYINT UNSIGNED NULL,
            rubric_json JSON NULL,
            notes TEXT NULL,
            evidence_id BIGINT UNSIGNED NULL,
            next_review_at DATE NULL,
            assessed_at DATETIME NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_sa_skill (user_id, skill_id, assessed_at),
            CONSTRAINT fk_os_sa_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_sa_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_sa_evidence FOREIGN KEY (evidence_id) REFERENCES os_skill_evidence(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_skill_policies (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            skill_id BIGINT UNSIGNED NOT NULL,
            version_no INT UNSIGNED NOT NULL,
            xp_per_10_minutes TINYINT UNSIGNED NOT NULL DEFAULT 1,
            daily_xp_cap INT UNSIGNED NOT NULL DEFAULT 12,
            reason VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_skill_policy (skill_id, version_no),
            CONSTRAINT fk_os_sp_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_sp_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];
    foreach ($queries as $query) {
        $pdo->exec($query);
    }

    $pdo->exec("ALTER TABLE os_task_skills MODIFY COLUMN difficulty_level VARCHAR(24) NOT NULL DEFAULT 'practicing'");
    $pdo->exec("ALTER TABLE os_skill_xp_events MODIFY COLUMN task_id BIGINT UNSIGNED NULL, MODIFY COLUMN completion_event_id BIGINT UNSIGNED NULL, MODIFY COLUMN difficulty_level VARCHAR(24) NOT NULL DEFAULT 'practicing'");
    foreach ([
        "source_kind ENUM('task_completion','focus_practice','manual_practice','deliverable','assessment','adjustment') NOT NULL DEFAULT 'task_completion' AFTER event_type",
        "minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER xp",
        "focus_session_id BIGINT UNSIGNED NULL AFTER completion_event_id",
        "evidence_id BIGINT UNSIGNED NULL AFTER focus_session_id",
        "assessment_id BIGINT UNSIGNED NULL AFTER evidence_id",
        "policy_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER difficulty_level",
        "daily_cap_override TINYINT(1) NOT NULL DEFAULT 0 AFTER policy_version",
        "reversal_of_id BIGINT UNSIGNED NULL AFTER daily_cap_override",
        "note VARCHAR(500) NULL AFTER reversal_of_id",
        "occurred_at DATETIME NULL AFTER note",
    ] as $column) {
        $pdo->exec("ALTER TABLE os_skill_xp_events ADD COLUMN IF NOT EXISTS {$column}");
    }
    $pdo->exec("UPDATE os_skill_xp_events SET occurred_at = created_at WHERE occurred_at IS NULL");
    $pdo->exec("ALTER TABLE os_skill_xp_events MODIFY COLUMN occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP");

    try {
        $pdo->exec("ALTER TABLE os_skill_xp_events ADD INDEX idx_os_xp_user_skill_date (user_id, skill_id, occurred_at)");
    } catch (PDOException $e) {
        if (!str_contains($e->getMessage(), 'Duplicate key name')) throw $e;
    }

    $ready[$key] = true;
}

function os_skill_levels(): array
{
    return [
        'unassessed' => 'Unassessed',
        'exploring' => 'Exploring',
        'developing' => 'Developing',
        'practicing' => 'Practicing',
        'proficient' => 'Proficient',
        'advanced' => 'Advanced',
        'expert' => 'Expert',
    ];
}

function os_skill_normalize_level(mixed $value, bool $allowUnassessed = true): string
{
    if (!is_string($value)) {
        throw new InvalidArgumentException('Choose a valid mastery level.');
    }
    $clean = strtolower(trim($value));
    $legacyMap = [
        'beginner' => 'developing',
        'intermediate' => 'practicing',
    ];
    if (isset($legacyMap[$clean])) {
        $clean = $legacyMap[$clean];
    }
    $levels = os_skill_levels();
    if (!$allowUnassessed) {
        unset($levels['unassessed']);
    }
    if (!isset($levels[$clean])) {
        throw new InvalidArgumentException('Choose a valid mastery level.');
    }
    return $clean;
}

function os_skill_practice_xp_calc(int $verifiedMinutes, int $xpPer10Minutes, int $dailyCap, int $alreadyEarnedToday, bool $capOverride = false): array
{
    if ($verifiedMinutes <= 0 || $verifiedMinutes > 1440) {
        throw new InvalidArgumentException('Practice duration must be between 1 and 1,440 minutes.');
    }
    $rate = max(1, min(20, $xpPer10Minutes));
    $cap = max(1, min(500, $dailyCap));
    $rawXp = intdiv($verifiedMinutes, 10) * $rate;
    if ($capOverride) {
        return ['raw_xp' => $rawXp, 'awarded_xp' => $rawXp, 'capped' => false];
    }
    $remaining = max(0, $cap - max(0, $alreadyEarnedToday));
    $awarded = min($rawXp, $remaining);
    return ['raw_xp' => $rawXp, 'awarded_xp' => $awarded, 'capped' => $awarded < $rawXp];
}

function os_skill_deliverable_xp(string $grade): int
{
    return match ($grade) {
        'baseline' => 5,
        'solid' => 12,
        'strong' => 18,
        'exceptional' => 25,
        default => throw new InvalidArgumentException('Choose a valid deliverable rubric grade.'),
    };
}

function os_skill_assessment_xp(string $grade): int
{
    return match ($grade) {
        'baseline' => 10,
        'solid' => 20,
        'strong' => 35,
        'exceptional' => 50,
        default => throw new InvalidArgumentException('Choose a valid assessment rubric grade.'),
    };
}

function os_skill_owned(PDO $pdo, int $skillId, int $userId): array|false
{
    if ($skillId <= 0) return false;
    $q = $pdo->prepare('SELECT * FROM os_skills WHERE id = ? AND user_id = ? LIMIT 1');
    $q->execute([$skillId, $userId]);
    return $q->fetch();
}

function os_skill_parse_date(mixed $value, string $label = 'date'): ?string
{
    if ($value === null) return null;
    if (!is_string($value)) throw new InvalidArgumentException("Choose a valid {$label}.");
    $raw = trim($value);
    if ($raw === '') return null;
    $date = DateTimeImmutable::createFromFormat('!Y-m-d', $raw);
    $errors = DateTimeImmutable::getLastErrors();
    if (!$date || $date->format('Y-m-d') !== $raw || ($errors !== false && ($errors['warning_count'] || $errors['error_count']))) {
        throw new InvalidArgumentException("Choose a valid {$label}.");
    }
    return $raw;
}

function os_skill_parse_datetime(mixed $value): DateTimeImmutable
{
    $zone = new DateTimeZone('Africa/Lagos');
    if ($value === null || trim((string)$value) === '') {
        return new DateTimeImmutable('now', $zone);
    }
    if (!is_string($value)) {
        throw new InvalidArgumentException('Choose a valid date and time.');
    }
    $raw = trim($value);
    foreach (['!Y-m-d\TH:i', '!Y-m-d H:i:s', '!Y-m-d H:i'] as $fmt) {
        $dt = DateTimeImmutable::createFromFormat($fmt, $raw, $zone);
        $errors = DateTimeImmutable::getLastErrors();
        if ($dt && ($errors === false || (!$errors['warning_count'] && !$errors['error_count']))) {
            return $dt;
        }
    }
    throw new InvalidArgumentException('Choose a valid date and time.');
}

function os_skill_parse_url(mixed $value): ?string
{
    if ($value === null) return null;
    if (!is_string($value)) throw new InvalidArgumentException('Enter a valid http(s) URL.');
    $raw = trim($value);
    if ($raw === '') return null;
    if (mb_strlen($raw) > 2048 || !filter_var($raw, FILTER_VALIDATE_URL) || !in_array(strtolower((string)parse_url($raw, PHP_URL_SCHEME)), ['http', 'https'], true)) {
        throw new InvalidArgumentException('Enter a valid http(s) URL.');
    }
    return $raw;
}

function os_skill_save(PDO $pdo, int $userId, array $input): int
{
    $id = (int)($input['id'] ?? 0);
    $before = null;
    if ($id > 0) {
        $before = os_skill_owned($pdo, $id, $userId);
        if (!$before) {
            throw new DomainException('Skill not found.');
        }
    }

    $name = os_text($input['name'] ?? ($before['name'] ?? ''), 120);
    if ($name === '') {
        throw new InvalidArgumentException('Skill name is required.');
    }

    $q = $pdo->prepare('SELECT id FROM os_skills WHERE user_id = ? AND LOWER(name) = LOWER(?) AND id <> ? LIMIT 1');
    $q->execute([$userId, $name, $id]);
    if ($q->fetchColumn()) {
        throw new InvalidArgumentException('You already have a skill with that name.');
    }

    $category = os_text($input['category'] ?? ($before['category'] ?? ''), 80) ?: null;
    $why = os_text($input['why'] ?? ($before['why'] ?? ''), 4000) ?: null;
    $startingLevel = array_key_exists('starting_level', $input)
        ? os_skill_normalize_level($input['starting_level'], true)
        : (string)($before['starting_level'] ?? 'unassessed');
    $targetLevel = array_key_exists('target_level', $input)
        ? os_skill_normalize_level($input['target_level'], false)
        : (string)($before['target_level'] ?? 'proficient');
    $practicePlan = os_text($input['practice_plan'] ?? ($before['practice_plan'] ?? ''), 4000) ?: null;
    $rubricNotes = os_text($input['rubric_notes'] ?? ($before['rubric_notes'] ?? ''), 4000) ?: null;

    $confidenceRaw = $input['confidence'] ?? ($before['confidence'] ?? null);
    $confidence = null;
    if ($confidenceRaw !== null && trim((string)$confidenceRaw) !== '') {
        $confInt = filter_var($confidenceRaw, FILTER_VALIDATE_INT);
        if ($confInt === false || $confInt < 1 || $confInt > 5) {
            throw new InvalidArgumentException('Confidence must be between 1 and 5.');
        }
        $confidence = (int)$confInt;
    }

    $importanceRaw = $input['importance_rating'] ?? ($before['importance_rating'] ?? null);
    $importance = null;
    if ($importanceRaw !== null && trim((string)$importanceRaw) !== '') {
        $importanceInt = filter_var($importanceRaw, FILTER_VALIDATE_INT);
        if ($importanceInt === false || $importanceInt < 1 || $importanceInt > 10) {
            throw new InvalidArgumentException('Importance must be between 1 and 10.');
        }
        $importance = (int)$importanceInt;
    }

    $xpRateRaw = $input['xp_per_10_minutes'] ?? ($before['xp_per_10_minutes'] ?? 1);
    $xpRate = filter_var($xpRateRaw, FILTER_VALIDATE_INT);
    if ($xpRate === false || $xpRate < 1 || $xpRate > 20) {
        throw new InvalidArgumentException('XP per 10 verified minutes must be between 1 and 20.');
    }

    $dailyCapRaw = $input['daily_xp_cap'] ?? ($before['daily_xp_cap'] ?? 12);
    $dailyCap = filter_var($dailyCapRaw, FILTER_VALIDATE_INT);
    if ($dailyCap === false || $dailyCap < 1 || $dailyCap > 500) {
        throw new InvalidArgumentException('Daily XP cap must be between 1 and 500.');
    }

    $nextReviewAt = array_key_exists('next_review_at', $input)
        ? os_skill_parse_date($input['next_review_at'], 'review date')
        : ($before['next_review_at'] ?? null);

    $status = (string)($input['status'] ?? ($before['status'] ?? 'active'));
    if (!in_array($status, ['active', 'paused', 'archived'], true)) {
        throw new InvalidArgumentException('Choose a valid skill status.');
    }

    $goalIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['goal_ids'] ?? [])), fn($v) => $v > 0)));
    if ($goalIds) {
        $marks = implode(',', array_fill(0, count($goalIds), '?'));
        $check = $pdo->prepare("SELECT COUNT(*) FROM os_goals WHERE user_id = ? AND id IN ({$marks})");
        $check->execute([$userId, ...$goalIds]);
        if ((int)$check->fetchColumn() !== count($goalIds)) {
            throw new InvalidArgumentException('One or more linked goals were not found.');
        }
    }

    $projectIds = array_values(array_unique(array_filter(array_map('intval', (array)($input['project_ids'] ?? [])), fn($v) => $v > 0)));
    if ($projectIds) {
        $marks = implode(',', array_fill(0, count($projectIds), '?'));
        $check = $pdo->prepare("SELECT COUNT(*) FROM os_projects WHERE user_id = ? AND id IN ({$marks})");
        $check->execute([$userId, ...$projectIds]);
        if ((int)$check->fetchColumn() !== count($projectIds)) {
            throw new InvalidArgumentException('One or more linked projects were not found.');
        }
    }

    $ownTx = !$pdo->inTransaction();
    if ($ownTx) $pdo->beginTransaction();
    try {
        if (!$before) {
            // Competence starts unassessed until verified via assessment; starting_level records baseline context.
            $ins = $pdo->prepare("INSERT INTO os_skills (user_id, name, category, why, mastery_level, starting_level, target_level, practice_plan, rubric_notes, confidence, importance_rating, xp_per_10_minutes, daily_xp_cap, policy_version, next_review_at, status, created_at, updated_at) VALUES (?, ?, ?, ?, 'unassessed', ?, ?, ?, ?, ?, ?, ?, ?, 1, ?, ?, NOW(), NOW())");
            $ins->execute([$userId, $name, $category, $why, $startingLevel, $targetLevel, $practicePlan, $rubricNotes, $confidence, $importance, (int)$xpRate, (int)$dailyCap, $nextReviewAt, $status]);
            $id = (int)$pdo->lastInsertId();
            $pdo->prepare('INSERT INTO os_skill_policies (user_id, skill_id, version_no, xp_per_10_minutes, daily_xp_cap, reason) VALUES (?, ?, 1, ?, ?, ?)')->execute([$userId, $id, (int)$xpRate, (int)$dailyCap, 'Initial XP policy']);
        } else {
            $policyChanged = (int)$before['xp_per_10_minutes'] !== (int)$xpRate || (int)$before['daily_xp_cap'] !== (int)$dailyCap;
            $policyVersion = (int)$before['policy_version'] + ($policyChanged ? 1 : 0);
            // Note: mastery_level is intentionally NOT editable here; competence changes only via os_skill_record_assessment().
            $upd = $pdo->prepare('UPDATE os_skills SET name = ?, category = ?, why = ?, starting_level = ?, target_level = ?, practice_plan = ?, rubric_notes = ?, confidence = ?, importance_rating = ?, xp_per_10_minutes = ?, daily_xp_cap = ?, policy_version = ?, next_review_at = ?, status = ?, updated_at = NOW() WHERE id = ? AND user_id = ?');
            $upd->execute([$name, $category, $why, $startingLevel, $targetLevel, $practicePlan, $rubricNotes, $confidence, $importance, (int)$xpRate, (int)$dailyCap, $policyVersion, $nextReviewAt, $status, $id, $userId]);
            if ($policyChanged) {
                $reason = os_text($input['policy_reason'] ?? 'Owner XP formula update', 255) ?: 'Owner XP formula update';
                $pdo->prepare('INSERT INTO os_skill_policies (user_id, skill_id, version_no, xp_per_10_minutes, daily_xp_cap, reason) VALUES (?, ?, ?, ?, ?, ?)')->execute([$userId, $id, $policyVersion, (int)$xpRate, (int)$dailyCap, $reason]);
            }
        }

        if (array_key_exists('goal_ids', $input) || !$before) {
            $pdo->prepare('DELETE FROM os_skill_goal_links WHERE skill_id = ? AND user_id = ?')->execute([$id, $userId]);
            $insGoal = $pdo->prepare('INSERT INTO os_skill_goal_links (skill_id, goal_id, user_id, contribution_note) VALUES (?, ?, ?, ?)');
            $note = os_text($input['goal_contribution_note'] ?? '', 500) ?: null;
            foreach ($goalIds as $goalId) {
                $insGoal->execute([$id, $goalId, $userId, $note]);
            }
        }

        if (array_key_exists('project_ids', $input) || !$before) {
            $pdo->prepare('DELETE FROM os_skill_project_links WHERE skill_id = ? AND user_id = ?')->execute([$id, $userId]);
            $insProj = $pdo->prepare('INSERT INTO os_skill_project_links (skill_id, project_id, user_id) VALUES (?, ?, ?)');
            foreach ($projectIds as $projectId) {
                $insProj->execute([$id, $projectId, $userId]);
            }
        }

        $after = os_skill_owned($pdo, $id, $userId);
        os_audit($pdo, $userId, 'skill', $id, $before ? 'update' : 'create', $before, $after);
        os_emit_domain_event($pdo, $userId, $before ? 'skill.updated' : 'skill.created', 'skill', $id, ['name' => $name, 'status' => $status]);
        if ($ownTx) $pdo->commit();
        return $id;
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function os_skill_sync_task_links(PDO $pdo, int $userId, int $taskId, array $links): void
{
    $q = $pdo->prepare('SELECT id FROM os_tasks WHERE id = ? AND user_id = ? LIMIT 1');
    $q->execute([$taskId, $userId]);
    if (!$q->fetchColumn()) {
        throw new DomainException('Task not found.');
    }

    $normalized = [];
    $totalPct = 0;
    foreach ($links as $item) {
        if (!is_array($item)) continue;
        $skillId = (int)($item['skill_id'] ?? 0);
        if ($skillId <= 0) continue;
        if (isset($normalized[$skillId])) {
            throw new InvalidArgumentException('Each skill can be linked at most once to the same task.');
        }
        if (!os_skill_owned($pdo, $skillId, $userId)) {
            throw new InvalidArgumentException('Choose a skill you own.');
        }
        $pct = filter_var($item['xp_allocation_percent'] ?? 100, FILTER_VALIDATE_INT);
        if ($pct === false || $pct < 1 || $pct > 100) {
            throw new InvalidArgumentException('Skill XP allocation must be between 1% and 100%.');
        }
        $difficulty = os_skill_normalize_level($item['difficulty_level'] ?? 'practicing', false);
        $totalPct += (int)$pct;
        if ($totalPct > 100) {
            throw new InvalidArgumentException('Total skill XP allocation on a task cannot exceed 100%.');
        }
        $normalized[$skillId] = [
            'skill_id' => $skillId,
            'xp_allocation_percent' => (int)$pct,
            'difficulty_level' => $difficulty,
        ];
    }

    $pdo->prepare('DELETE FROM os_task_skills WHERE task_id = ?')->execute([$taskId]);
    if ($normalized) {
        $ins = $pdo->prepare('INSERT INTO os_task_skills (task_id, skill_id, difficulty_level, xp_allocation_percent) VALUES (?, ?, ?, ?)');
        foreach ($normalized as $row) {
            $ins->execute([$taskId, $row['skill_id'], $row['difficulty_level'], $row['xp_allocation_percent']]);
        }
    }
}

function os_skill_daily_practice_xp(PDO $pdo, int $userId, int $skillId, string $lagosDate): int
{
    $q = $pdo->prepare("SELECT COALESCE(SUM(xp), 0) FROM os_skill_xp_events WHERE user_id = ? AND skill_id = ? AND source_kind IN ('focus_practice', 'manual_practice') AND DATE(occurred_at) = ?");
    $q->execute([$userId, $skillId, $lagosDate]);
    return max(0, (int)$q->fetchColumn());
}

function os_skill_log_practice(PDO $pdo, int $userId, array $input): array
{
    $skillId = (int)($input['skill_id'] ?? 0);
    $skill = os_skill_owned($pdo, $skillId, $userId);
    if (!$skill || $skill['status'] === 'archived') {
        throw new InvalidArgumentException('Choose an active or paused skill.');
    }

    $idempotencyKey = os_text($input['idempotency_key'] ?? '', 150);
    if ($idempotencyKey !== '') {
        $scopedKey = 'skill-practice:' . $userId . ':' . $idempotencyKey;
        $existing = $pdo->prepare('SELECT id, xp, minutes, evidence_id FROM os_skill_xp_events WHERE user_id = ? AND idempotency_key = ? LIMIT 1');
        $existing->execute([$userId, $scopedKey]);
        $prev = $existing->fetch();
        if ($prev) {
            return ['event_id' => (int)$prev['id'], 'xp_awarded' => (int)$prev['xp'], 'minutes' => (int)$prev['minutes'], 'evidence_id' => (int)($prev['evidence_id'] ?? 0), 'capped' => false];
        }
    } else {
        $scopedKey = 'skill-practice:' . $userId . ':' . os_uuid();
    }

    $sessionId = (int)($input['focus_session_id'] ?? $input['session_id'] ?? 0) ?: null;
    $minutesRaw = filter_var($input['minutes'] ?? null, FILTER_VALIDATE_INT);
    if ($minutesRaw === false || $minutesRaw < 1 || $minutesRaw > 1440) {
        throw new InvalidArgumentException('Enter verified practice duration between 1 and 1,440 minutes.');
    }
    $minutes = (int)$minutesRaw;

    $taskId = (int)($input['task_id'] ?? 0) ?: null;
    $projectId = (int)($input['project_id'] ?? 0) ?: null;
    if ($taskId) {
        $taskCheck = $pdo->prepare('SELECT project_id FROM os_tasks WHERE id = ? AND user_id = ? LIMIT 1');
        $taskCheck->execute([$taskId, $userId]);
        $taskProject = $taskCheck->fetchColumn();
        if ($taskProject === false) {
            throw new InvalidArgumentException('Linked task was not found.');
        }
        if (!$projectId) $projectId = (int)$taskProject;
    }
    if ($projectId && !os_user_project($pdo, $userId, $projectId)) {
        throw new InvalidArgumentException('Linked project was not found.');
    }

    $title = os_text($input['title'] ?? '', 255);
    $summary = os_text($input['summary'] ?? '', 4000) ?: null;
    $artifactUrl = os_skill_parse_url($input['artifact_url'] ?? null);
    $practicedAt = os_skill_parse_datetime($input['practiced_at'] ?? null);
    $capOverride = !empty($input['cap_override']);
    if ($capOverride && ($summary === null || mb_strlen($summary) < 8)) {
        throw new InvalidArgumentException('Add a brief reason in notes when overriding the daily XP cap.');
    }

    $ownTx = !$pdo->inTransaction();
    if ($ownTx) $pdo->beginTransaction();
    try {
        if ($sessionId) {
            $sq = $pdo->prepare('SELECT * FROM os_focus_sessions WHERE id = ? AND user_id = ? FOR UPDATE');
            $sq->execute([$sessionId, $userId]);
            $session = $sq->fetch();
            if (!$session) {
                throw new InvalidArgumentException('Focus session not found.');
            }
            if (in_array($session['status'], ['running', 'active'], true)) {
                throw new InvalidArgumentException('Pause or complete the focus session before allocating its minutes.');
            }
            $totalSessionSeconds = (int)$session['accumulated_seconds'];
            if ($totalSessionSeconds < 60) {
                throw new InvalidArgumentException('Focus session has less than 1 verified minute to allocate.');
            }
            $dup = $pdo->prepare('SELECT id FROM os_focus_skill_allocations WHERE session_id = ? AND skill_id = ? LIMIT 1');
            $dup->execute([$sessionId, $skillId]);
            if ($dup->fetchColumn()) {
                throw new InvalidArgumentException('This focus session already has time allocated to that skill.');
            }
            $allocQ = $pdo->prepare('SELECT COALESCE(SUM(allocated_seconds), 0) FROM os_focus_skill_allocations WHERE session_id = ?');
            $allocQ->execute([$sessionId]);
            $alreadyAllocatedSeconds = (int)$allocQ->fetchColumn();
            $requestedSeconds = $minutes * 60;
            // Allow allocating the floor minutes when remaining seconds cover the requested minutes.
            $availableMinutes = intdiv(max(0, $totalSessionSeconds - $alreadyAllocatedSeconds), 60);
            if ($minutes > $availableMinutes) {
                throw new InvalidArgumentException("Only {$availableMinutes} unallocated minute(s) remain on this focus session.");
            }
            if (!$taskId && !empty($session['task_id'])) {
                $taskId = (int)$session['task_id'];
                if (!$projectId) {
                    $tp = $pdo->prepare('SELECT project_id FROM os_tasks WHERE id = ? AND user_id = ?');
                    $tp->execute([$taskId, $userId]);
                    $projectId = (int)($tp->fetchColumn() ?: 0) ?: null;
                }
            }
            if ($title === '') {
                $title = 'Focused practice session (' . $minutes . 'm)';
            }
            $scopedKey = 'focus-alloc:' . $sessionId . ':skill:' . $skillId;
        } else {
            if ($title === '') {
                throw new InvalidArgumentException('Describe what you practiced.');
            }
        }

        // Lock skill row so concurrent requests cannot bypass daily_xp_cap.
        $lockSkill = $pdo->prepare('SELECT * FROM os_skills WHERE id = ? AND user_id = ? FOR UPDATE');
        $lockSkill->execute([$skillId, $userId]);
        $skill = $lockSkill->fetch();

        $practicedStr = $practicedAt->format('Y-m-d H:i:s');
        $practicedDate = $practicedAt->format('Y-m-d');
        $earnedToday = os_skill_daily_practice_xp($pdo, $userId, $skillId, $practicedDate);
        $calc = os_skill_practice_xp_calc(
            $minutes,
            (int)$skill['xp_per_10_minutes'],
            (int)$skill['daily_xp_cap'],
            $earnedToday,
            $capOverride
        );

        $evIns = $pdo->prepare("INSERT INTO os_skill_evidence (user_id, skill_id, task_id, project_id, focus_session_id, evidence_type, title, summary, artifact_url, practice_minutes, verified, practiced_at) VALUES (?, ?, ?, ?, ?, 'practice_log', ?, ?, ?, ?, 1, ?)");
        $evIns->execute([$userId, $skillId, $taskId, $projectId, $sessionId, $title, $summary, $artifactUrl, $minutes, $practicedStr]);
        $evidenceId = (int)$pdo->lastInsertId();

        if ($sessionId) {
            $pdo->prepare('INSERT INTO os_focus_skill_allocations (user_id, session_id, skill_id, allocated_seconds, evidence_id) VALUES (?, ?, ?, ?, ?)')->execute([$userId, $sessionId, $skillId, $minutes * 60, $evidenceId]);
        }

        $sourceKind = $sessionId ? 'focus_practice' : 'manual_practice';
        $xpIns = $pdo->prepare("INSERT INTO os_skill_xp_events (user_id, skill_id, task_id, focus_session_id, evidence_id, event_type, source_kind, xp, minutes, difficulty_level, policy_version, daily_cap_override, idempotency_key, note, occurred_at, created_at) VALUES (?, ?, ?, ?, ?, 'award', ?, ?, ?, ?, ?, ?, ?, ?, ?, NOW())");
        $xpIns->execute([
            $userId,
            $skillId,
            $taskId,
            $sessionId,
            $evidenceId,
            $sourceKind,
            $calc['awarded_xp'],
            $minutes,
            (string)$skill['mastery_level'],
            (int)$skill['policy_version'],
            $capOverride ? 1 : 0,
            $scopedKey,
            $title,
            $practicedStr,
        ]);
        $eventId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE os_skills SET last_practiced_at = GREATEST(COALESCE(last_practiced_at, ?), ?), updated_at = NOW() WHERE id = ? AND user_id = ?')->execute([$practicedStr, $practicedStr, $skillId, $userId]);
        os_audit($pdo, $userId, 'skill_practice', $eventId, 'log', null, ['skill_id' => $skillId, 'minutes' => $minutes, 'xp' => $calc['awarded_xp'], 'session_id' => $sessionId]);
        os_emit_domain_event($pdo, $userId, 'skill.practice_logged', 'skill', $skillId, ['event_id' => $eventId, 'minutes' => $minutes, 'xp' => $calc['awarded_xp']]);

        if ($ownTx) $pdo->commit();
        return [
            'event_id' => $eventId,
            'evidence_id' => $evidenceId,
            'xp_awarded' => $calc['awarded_xp'],
            'raw_xp' => $calc['raw_xp'],
            'minutes' => $minutes,
            'capped' => $calc['capped'],
        ];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function os_skill_log_deliverable(PDO $pdo, int $userId, array $input): array
{
    $skillId = (int)($input['skill_id'] ?? 0);
    $skill = os_skill_owned($pdo, $skillId, $userId);
    if (!$skill || $skill['status'] === 'archived') {
        throw new InvalidArgumentException('Choose an active or paused skill.');
    }

    $title = os_text($input['title'] ?? '', 255);
    $summary = os_text($input['summary'] ?? '', 4000) ?: null;
    $artifactUrl = os_skill_parse_url($input['artifact_url'] ?? null);
    if ($title === '') {
        throw new InvalidArgumentException('Deliverable title is required.');
    }
    if ($summary === null && $artifactUrl === null) {
        throw new InvalidArgumentException('Applied-work XP requires concrete evidence (add an artifact link or outcome summary).');
    }

    $grade = strtolower(trim((string)($input['rubric_grade'] ?? 'solid')));
    $xp = os_skill_deliverable_xp($grade);
    $evidenceType = in_array($input['evidence_type'] ?? '', ['deliverable', 'link', 'certificate'], true)
        ? (string)$input['evidence_type']
        : 'deliverable';

    $taskId = (int)($input['task_id'] ?? 0) ?: null;
    $projectId = (int)($input['project_id'] ?? 0) ?: null;
    if ($taskId) {
        $tc = $pdo->prepare('SELECT project_id FROM os_tasks WHERE id = ? AND user_id = ? LIMIT 1');
        $tc->execute([$taskId, $userId]);
        $tp = $tc->fetchColumn();
        if ($tp === false) throw new InvalidArgumentException('Linked task was not found.');
        if (!$projectId) $projectId = (int)$tp;
    }
    if ($projectId && !os_user_project($pdo, $userId, $projectId)) {
        throw new InvalidArgumentException('Linked project was not found.');
    }

    $practicedAt = os_skill_parse_datetime($input['practiced_at'] ?? null);
    $practicedStr = $practicedAt->format('Y-m-d H:i:s');
    $idempotencyKey = os_text($input['idempotency_key'] ?? '', 150);
    $scopedKey = 'skill-deliverable:' . $userId . ':' . ($idempotencyKey !== '' ? $idempotencyKey : os_uuid());

    if ($idempotencyKey !== '') {
        $existing = $pdo->prepare('SELECT id, xp, evidence_id FROM os_skill_xp_events WHERE user_id = ? AND idempotency_key = ? LIMIT 1');
        $existing->execute([$userId, $scopedKey]);
        $prev = $existing->fetch();
        if ($prev) {
            return ['event_id' => (int)$prev['id'], 'evidence_id' => (int)$prev['evidence_id'], 'xp_awarded' => (int)$prev['xp']];
        }
    }

    $ownTx = !$pdo->inTransaction();
    if ($ownTx) $pdo->beginTransaction();
    try {
        $evIns = $pdo->prepare("INSERT INTO os_skill_evidence (user_id, skill_id, task_id, project_id, evidence_type, title, summary, artifact_url, rubric_grade, practice_minutes, verified, practiced_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, 0, 1, ?)");
        $evIns->execute([$userId, $skillId, $taskId, $projectId, $evidenceType, $title, $summary, $artifactUrl, $grade, $practicedStr]);
        $evidenceId = (int)$pdo->lastInsertId();

        $xpIns = $pdo->prepare("INSERT INTO os_skill_xp_events (user_id, skill_id, task_id, evidence_id, event_type, source_kind, xp, minutes, difficulty_level, policy_version, idempotency_key, note, occurred_at, created_at) VALUES (?, ?, ?, ?, 'award', 'deliverable', ?, 0, ?, ?, ?, ?, ?, NOW())");
        $xpIns->execute([$userId, $skillId, $taskId, $evidenceId, $xp, (string)$skill['mastery_level'], (int)$skill['policy_version'], $scopedKey, $title, $practicedStr]);
        $eventId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE os_skills SET last_practiced_at = GREATEST(COALESCE(last_practiced_at, ?), ?), updated_at = NOW() WHERE id = ? AND user_id = ?')->execute([$practicedStr, $practicedStr, $skillId, $userId]);
        os_audit($pdo, $userId, 'skill_deliverable', $eventId, 'log', null, ['skill_id' => $skillId, 'grade' => $grade, 'xp' => $xp]);
        os_emit_domain_event($pdo, $userId, 'skill.deliverable_logged', 'skill', $skillId, ['event_id' => $eventId, 'xp' => $xp]);

        if ($ownTx) $pdo->commit();
        return ['event_id' => $eventId, 'evidence_id' => $evidenceId, 'xp_awarded' => $xp];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function os_skill_record_assessment(PDO $pdo, int $userId, array $input): array
{
    $skillId = (int)($input['skill_id'] ?? 0);
    $skill = os_skill_owned($pdo, $skillId, $userId);
    if (!$skill || $skill['status'] === 'archived') {
        throw new InvalidArgumentException('Choose an active or paused skill.');
    }

    $levelAfter = os_skill_normalize_level($input['level_after'] ?? '', false);
    $grade = strtolower(trim((string)($input['rubric_grade'] ?? 'solid')));
    $xp = os_skill_assessment_xp($grade);
    $title = os_text($input['title'] ?? '', 255);
    $notes = os_text($input['notes'] ?? '', 4000) ?: null;
    $artifactUrl = os_skill_parse_url($input['artifact_url'] ?? null);
    if ($title === '' && $notes === null) {
        throw new InvalidArgumentException('Record assessment notes or an evaluation title as competence evidence.');
    }
    if ($title === '') {
        $title = 'Competency assessment → ' . (os_skill_levels()[$levelAfter] ?? $levelAfter);
    }
    if ($notes === null && $artifactUrl === null) {
        throw new InvalidArgumentException('Add rubric notes or an artifact URL to substantiate this mastery assessment.');
    }

    $confidenceRaw = $input['confidence'] ?? $skill['confidence'] ?? null;
    $confidence = null;
    if ($confidenceRaw !== null && trim((string)$confidenceRaw) !== '') {
        $confInt = filter_var($confidenceRaw, FILTER_VALIDATE_INT);
        if ($confInt === false || $confInt < 1 || $confInt > 5) {
            throw new InvalidArgumentException('Confidence must be between 1 and 5.');
        }
        $confidence = (int)$confInt;
    }

    $nextReviewAt = os_skill_parse_date($input['next_review_at'] ?? null, 'next review date');
    $assessedAt = os_skill_parse_datetime($input['assessed_at'] ?? null);
    $assessedStr = $assessedAt->format('Y-m-d H:i:s');

    $rubric = [
        'grade' => $grade,
        'criteria_met' => os_text($input['criteria_met'] ?? '', 2000) ?: null,
        'gaps_identified' => os_text($input['gaps_identified'] ?? '', 2000) ?: null,
    ];

    $idempotencyKey = os_text($input['idempotency_key'] ?? '', 150);
    $scopedKey = 'skill-assessment:' . $userId . ':' . ($idempotencyKey !== '' ? $idempotencyKey : os_uuid());
    if ($idempotencyKey !== '') {
        $existing = $pdo->prepare('SELECT id, xp, assessment_id, evidence_id FROM os_skill_xp_events WHERE user_id = ? AND idempotency_key = ? LIMIT 1');
        $existing->execute([$userId, $scopedKey]);
        $prev = $existing->fetch();
        if ($prev) {
            return ['assessment_id' => (int)$prev['assessment_id'], 'event_id' => (int)$prev['id'], 'xp_awarded' => (int)$prev['xp'], 'level_after' => $levelAfter];
        }
    }

    $ownTx = !$pdo->inTransaction();
    if ($ownTx) $pdo->beginTransaction();
    try {
        $lock = $pdo->prepare('SELECT * FROM os_skills WHERE id = ? AND user_id = ? FOR UPDATE');
        $lock->execute([$skillId, $userId]);
        $skill = $lock->fetch();
        $levelBefore = os_skill_normalize_level((string)$skill['mastery_level'], true);

        $evIns = $pdo->prepare("INSERT INTO os_skill_evidence (user_id, skill_id, evidence_type, title, summary, artifact_url, rubric_grade, practice_minutes, verified, practiced_at) VALUES (?, ?, 'assessment', ?, ?, ?, ?, 0, 1, ?)");
        $evIns->execute([$userId, $skillId, $title, $notes, $artifactUrl, $grade, $assessedStr]);
        $evidenceId = (int)$pdo->lastInsertId();

        $asIns = $pdo->prepare('INSERT INTO os_skill_assessments (user_id, skill_id, level_before, level_after, confidence, rubric_json, notes, evidence_id, next_review_at, assessed_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)');
        $asIns->execute([$userId, $skillId, $levelBefore, $levelAfter, $confidence, json_encode($rubric, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), $notes, $evidenceId, $nextReviewAt, $assessedStr]);
        $assessmentId = (int)$pdo->lastInsertId();

        $xpIns = $pdo->prepare("INSERT INTO os_skill_xp_events (user_id, skill_id, evidence_id, assessment_id, event_type, source_kind, xp, minutes, difficulty_level, policy_version, idempotency_key, note, occurred_at, created_at) VALUES (?, ?, ?, ?, 'award', 'assessment', ?, 0, ?, ?, ?, ?, ?, NOW())");
        $xpIns->execute([$userId, $skillId, $evidenceId, $assessmentId, $xp, $levelAfter, (int)$skill['policy_version'], $scopedKey, $title, $assessedStr]);
        $eventId = (int)$pdo->lastInsertId();

        $pdo->prepare('UPDATE os_skills SET mastery_level = ?, confidence = COALESCE(?, confidence), next_review_at = COALESCE(?, next_review_at), last_practiced_at = GREATEST(COALESCE(last_practiced_at, ?), ?), updated_at = NOW() WHERE id = ? AND user_id = ?')
            ->execute([$levelAfter, $confidence, $nextReviewAt, $assessedStr, $assessedStr, $skillId, $userId]);

        os_audit($pdo, $userId, 'skill_assessment', $assessmentId, 'assess', ['mastery_level' => $levelBefore], ['mastery_level' => $levelAfter, 'xp' => $xp]);
        os_emit_domain_event($pdo, $userId, 'skill.assessed', 'skill', $skillId, ['assessment_id' => $assessmentId, 'level_before' => $levelBefore, 'level_after' => $levelAfter, 'xp' => $xp]);

        if ($ownTx) $pdo->commit();
        return ['assessment_id' => $assessmentId, 'event_id' => $eventId, 'evidence_id' => $evidenceId, 'xp_awarded' => $xp, 'level_before' => $levelBefore, 'level_after' => $levelAfter];
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function os_skill_reverse_event(PDO $pdo, int $userId, int $eventId, string $reason = 'Owner reversal'): int
{
    $ownTx = !$pdo->inTransaction();
    if ($ownTx) $pdo->beginTransaction();
    try {
        $q = $pdo->prepare('SELECT * FROM os_skill_xp_events WHERE id = ? AND user_id = ? FOR UPDATE');
        $q->execute([$eventId, $userId]);
        $event = $q->fetch();
        if (!$event) {
            throw new DomainException('XP event not found.');
        }
        if ($event['event_type'] !== 'award') {
            throw new InvalidArgumentException('Only award entries can be reversed.');
        }
        $dup = $pdo->prepare("SELECT id FROM os_skill_xp_events WHERE user_id = ? AND reversal_of_id = ? AND event_type = 'reversal' LIMIT 1");
        $dup->execute([$userId, $eventId]);
        if ($dup->fetchColumn()) {
            throw new RuntimeException('This XP entry has already been reversed.');
        }

        $reasonClean = os_text($reason, 255) ?: 'Owner reversal';
        $revKey = 'xp-reversal:' . $userId . ':' . $eventId;
        $ins = $pdo->prepare("INSERT INTO os_skill_xp_events (user_id, skill_id, task_id, completion_event_id, focus_session_id, evidence_id, assessment_id, event_type, source_kind, xp, minutes, difficulty_level, policy_version, reversal_of_id, idempotency_key, note, occurred_at, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, 'reversal', ?, ?, 0, ?, ?, ?, ?, ?, ?, NOW())");
        $ins->execute([
            $userId,
            (int)$event['skill_id'],
            $event['task_id'],
            $event['completion_event_id'],
            $event['focus_session_id'],
            $event['evidence_id'],
            $event['assessment_id'],
            (string)$event['source_kind'],
            -abs((int)$event['xp']),
            (string)$event['difficulty_level'],
            (int)$event['policy_version'],
            $eventId,
            $revKey,
            $reasonClean,
            (string)$event['occurred_at'],
        ]);
        $reversalId = (int)$pdo->lastInsertId();

        if (!empty($event['evidence_id'])) {
            $pdo->prepare('UPDATE os_skill_evidence SET voided_at = NOW() WHERE id = ? AND user_id = ?')->execute([(int)$event['evidence_id'], $userId]);
        }
        if (!empty($event['focus_session_id'])) {
            $pdo->prepare('DELETE FROM os_focus_skill_allocations WHERE session_id = ? AND skill_id = ? AND user_id = ?')->execute([(int)$event['focus_session_id'], (int)$event['skill_id'], $userId]);
        }

        os_audit($pdo, $userId, 'skill_xp_event', $eventId, 'reverse', $event, ['reversal_id' => $reversalId, 'reason' => $reasonClean]);
        if ($ownTx) $pdo->commit();
        return $reversalId;
    } catch (Throwable $e) {
        if ($ownTx && $pdo->inTransaction()) $pdo->rollBack();
        throw $e;
    }
}

function os_skills_snapshot(PDO $pdo, int $userId, string $from, string $to, string $statusFilter = 'active'): array
{
    $today = os_lagos_today();
    $statusWhere = $statusFilter === 'all' ? '' : " AND s.status = 'active'";
    $sql = "SELECT s.*,
        COALESCE((SELECT SUM(x.xp) FROM os_skill_xp_events x WHERE x.skill_id = s.id AND x.user_id = s.user_id), 0) AS total_xp,
        COALESCE((SELECT SUM(x.xp) FROM os_skill_xp_events x WHERE x.skill_id = s.id AND x.user_id = s.user_id AND DATE(x.occurred_at) BETWEEN ? AND ?), 0) AS period_xp,
        COALESCE((SELECT SUM(e.practice_minutes) FROM os_skill_evidence e WHERE e.skill_id = s.id AND e.user_id = s.user_id AND e.voided_at IS NULL AND e.verified = 1 AND DATE(e.practiced_at) BETWEEN ? AND ?), 0) AS period_minutes,
        COALESCE((SELECT SUM(e.practice_minutes) FROM os_skill_evidence e WHERE e.skill_id = s.id AND e.user_id = s.user_id AND e.voided_at IS NULL AND e.verified = 1), 0) AS total_minutes,
        COALESCE((SELECT COUNT(*) FROM os_skill_evidence e WHERE e.skill_id = s.id AND e.user_id = s.user_id AND e.voided_at IS NULL), 0) AS evidence_count,
        COALESCE((SELECT COUNT(*) FROM os_skill_assessments a WHERE a.skill_id = s.id AND a.user_id = s.user_id), 0) AS assessment_count,
        COALESCE((SELECT COUNT(*) FROM os_task_skills ts JOIN os_tasks t ON t.id = ts.task_id WHERE ts.skill_id = s.id AND t.user_id = s.user_id AND t.status NOT IN ('done', 'cancelled')), 0) AS open_task_count
        FROM os_skills s
        WHERE s.user_id = ?{$statusWhere}
        ORDER BY FIELD(s.status, 'active', 'paused', 'archived'), s.name";
    $q = $pdo->prepare($sql);
    $q->execute([$from, $to, $from, $to, $userId]);
    $skills = $q->fetchAll();

    $goalMap = [];
    $gq = $pdo->prepare('SELECT sgl.skill_id, g.id, g.title, g.status FROM os_skill_goal_links sgl JOIN os_goals g ON g.id = sgl.goal_id WHERE sgl.user_id = ? ORDER BY g.priority, g.title');
    $gq->execute([$userId]);
    foreach ($gq->fetchAll() as $row) {
        $goalMap[(int)$row['skill_id']][] = ['id' => (int)$row['id'], 'title' => $row['title'], 'status' => $row['status']];
    }

    $projectMap = [];
    $pq = $pdo->prepare('SELECT spl.skill_id, p.id, p.name, p.color FROM os_skill_project_links spl JOIN os_projects p ON p.id = spl.project_id WHERE spl.user_id = ? ORDER BY p.priority_rank, p.name');
    $pq->execute([$userId]);
    foreach ($pq->fetchAll() as $row) {
        $projectMap[(int)$row['skill_id']][] = ['id' => (int)$row['id'], 'name' => $row['name'], 'color' => $row['color']];
    }

    $levels = os_skill_levels();
    foreach ($skills as &$s) {
        $sid = (int)$s['id'];
        $normLevel = os_skill_normalize_level((string)$s['mastery_level'], true);
        $normTarget = os_skill_normalize_level((string)$s['target_level'], false);
        $s['mastery_level'] = $normLevel;
        $s['mastery_label'] = $levels[$normLevel] ?? ucfirst($normLevel);
        $normStart = os_skill_normalize_level((string)$s['starting_level'], true);
        $s['starting_level'] = $normStart;
        $s['starting_label'] = $levels[$normStart] ?? ucfirst($normStart);
        $s['target_level'] = $normTarget;
        $s['target_label'] = $levels[$normTarget] ?? ucfirst($normTarget);
        $s['total_xp'] = (int)$s['total_xp'];
        $s['period_xp'] = (int)$s['period_xp'];
        $s['period_minutes'] = (int)$s['period_minutes'];
        $s['total_minutes'] = (int)$s['total_minutes'];
        $s['evidence_count'] = (int)$s['evidence_count'];
        $s['assessment_count'] = (int)$s['assessment_count'];
        $s['open_task_count'] = (int)$s['open_task_count'];
        $s['review_due'] = ($s['status'] === 'active') && (($s['next_review_at'] !== null && $s['next_review_at'] <= $today) || $normLevel === 'unassessed');
        $s['goals'] = $goalMap[$sid] ?? [];
        $s['projects'] = $projectMap[$sid] ?? [];
    }
    unset($s);

    // Overall period metrics across ALL user skills (preventing filter distortion and never double-counting focus time)
    $mq = $pdo->prepare("SELECT
        COUNT(*) AS active_skills,
        COALESCE(SUM(mastery_level <> 'unassessed'), 0) AS assessed_skills,
        COALESCE(SUM(CASE WHEN next_review_at IS NOT NULL AND next_review_at <= ? THEN 1 WHEN mastery_level = 'unassessed' THEN 1 ELSE 0 END), 0) AS reviews_due
        FROM os_skills WHERE user_id = ? AND status = 'active'");
    $mq->execute([$today, $userId]);
    $counts = $mq->fetch() ?: ['active_skills' => 0, 'assessed_skills' => 0, 'reviews_due' => 0];

    $pq2 = $pdo->prepare("SELECT
        COALESCE((SELECT SUM(practice_minutes) FROM os_skill_evidence WHERE user_id = ? AND voided_at IS NULL AND verified = 1 AND DATE(practiced_at) BETWEEN ? AND ?), 0) AS period_minutes,
        COALESCE((SELECT SUM(xp) FROM os_skill_xp_events WHERE user_id = ? AND DATE(occurred_at) BETWEEN ? AND ?), 0) AS period_xp,
        COALESCE((SELECT COUNT(*) FROM os_skill_evidence WHERE user_id = ? AND voided_at IS NULL), 0) AS total_evidence");
    $pq2->execute([$userId, $from, $to, $userId, $from, $to, $userId]);
    $totals = $pq2->fetch() ?: ['period_minutes' => 0, 'period_xp' => 0, 'total_evidence' => 0];

    // Recent completed/stopped/paused focus sessions with >= 1 unallocated minute
    $uq = $pdo->prepare("SELECT fs.id, fs.task_id, fs.status, fs.accumulated_seconds, fs.started_at, fs.ended_at, t.title AS task_title, p.name AS project_name,
        COALESCE((SELECT SUM(fsa.allocated_seconds) FROM os_focus_skill_allocations fsa WHERE fsa.session_id = fs.id), 0) AS allocated_seconds
        FROM os_focus_sessions fs
        LEFT JOIN os_tasks t ON t.id = fs.task_id
        LEFT JOIN os_projects p ON p.id = t.project_id
        WHERE fs.user_id = ? AND fs.status NOT IN ('running', 'active') AND fs.accumulated_seconds >= 60
        HAVING (fs.accumulated_seconds - allocated_seconds) >= 60
        ORDER BY COALESCE(fs.ended_at, fs.started_at) DESC
        LIMIT 12");
    $uq->execute([$userId]);
    $unallocated = [];
    foreach ($uq->fetchAll() as $row) {
        $remMinutes = intdiv(max(0, (int)$row['accumulated_seconds'] - (int)$row['allocated_seconds']), 60);
        if ($remMinutes < 1) continue;
        $unallocated[] = [
            'id' => (int)$row['id'],
            'task_id' => $row['task_id'] ? (int)$row['task_id'] : null,
            'task_title' => $row['task_title'] ?: 'Focus session',
            'project_name' => $row['project_name'] ?: null,
            'total_minutes' => intdiv((int)$row['accumulated_seconds'], 60),
            'remaining_minutes' => $remMinutes,
            'ended_at' => $row['ended_at'] ?: $row['started_at'],
        ];
    }

    return [
        'metrics' => [
            'active_skills' => (int)$counts['active_skills'],
            'assessed_skills' => (int)$counts['assessed_skills'],
            'reviews_due' => (int)$counts['reviews_due'],
            'period_minutes' => (int)$totals['period_minutes'],
            'period_xp' => (int)$totals['period_xp'],
            'total_evidence' => (int)$totals['total_evidence'],
        ],
        'skills' => $skills,
        'unallocated_sessions' => $unallocated,
        'levels' => $levels,
    ];
}

function os_skill_detail(PDO $pdo, int $userId, int $skillId): array
{
    $skill = os_skill_owned($pdo, $skillId, $userId);
    if (!$skill) {
        throw new DomainException('Skill not found.');
    }
    $levels = os_skill_levels();
    $normLevel = os_skill_normalize_level((string)$skill['mastery_level'], true);
    $normStart = os_skill_normalize_level((string)$skill['starting_level'], true);
    $normTarget = os_skill_normalize_level((string)$skill['target_level'], false);
    $skill['mastery_level'] = $normLevel;
    $skill['mastery_label'] = $levels[$normLevel] ?? ucfirst($normLevel);
    $skill['starting_level'] = $normStart;
    $skill['starting_label'] = $levels[$normStart] ?? ucfirst($normStart);
    $skill['target_level'] = $normTarget;
    $skill['target_label'] = $levels[$normTarget] ?? ucfirst($normTarget);

    $today = os_lagos_today();
    $skill['earned_today_xp'] = os_skill_daily_practice_xp($pdo, $userId, $skillId, $today);

    $sumQ = $pdo->prepare("SELECT
        COALESCE((SELECT SUM(xp) FROM os_skill_xp_events WHERE skill_id = ? AND user_id = ?), 0) AS total_xp,
        COALESCE((SELECT SUM(practice_minutes) FROM os_skill_evidence WHERE skill_id = ? AND user_id = ? AND voided_at IS NULL AND verified = 1), 0) AS total_minutes");
    $sumQ->execute([$skillId, $userId, $skillId, $userId]);
    $sums = $sumQ->fetch();
    $skill['total_xp'] = (int)$sums['total_xp'];
    $skill['total_minutes'] = (int)$sums['total_minutes'];

    $gq = $pdo->prepare('SELECT g.id, g.title, g.status, g.measurement_type, sgl.contribution_note FROM os_skill_goal_links sgl JOIN os_goals g ON g.id = sgl.goal_id WHERE sgl.skill_id = ? AND sgl.user_id = ? ORDER BY g.priority, g.title');
    $gq->execute([$skillId, $userId]);
    $goals = $gq->fetchAll();

    $pq = $pdo->prepare('SELECT p.id, p.name, p.status, p.color FROM os_skill_project_links spl JOIN os_projects p ON p.id = spl.project_id WHERE spl.skill_id = ? AND spl.user_id = ? ORDER BY p.priority_rank, p.name');
    $pq->execute([$skillId, $userId]);
    $projects = $pq->fetchAll();

    $tq = $pdo->prepare("SELECT t.id, t.title, t.status, t.due_at, t.do_bucket, t.estimate_minutes, t.effort_category, p.name AS project_name, ts.xp_allocation_percent, ts.difficulty_level
        FROM os_task_skills ts
        JOIN os_tasks t ON t.id = ts.task_id
        JOIN os_projects p ON p.id = t.project_id
        WHERE ts.skill_id = ? AND t.user_id = ?
        ORDER BY t.status = 'done', t.priority, COALESCE(t.due_at, '9999-12-31'), t.id DESC
        LIMIT 50");
    $tq->execute([$skillId, $userId]);
    $tasks = $tq->fetchAll();

    $eq = $pdo->prepare("SELECT e.*, t.title AS task_title, p.name AS project_name
        FROM os_skill_evidence e
        LEFT JOIN os_tasks t ON t.id = e.task_id
        LEFT JOIN os_projects p ON p.id = e.project_id
        WHERE e.skill_id = ? AND e.user_id = ? AND e.voided_at IS NULL
        ORDER BY e.practiced_at DESC, e.id DESC
        LIMIT 60");
    $eq->execute([$skillId, $userId]);
    $evidence = $eq->fetchAll();

    $aq = $pdo->prepare('SELECT a.*, e.artifact_url, e.rubric_grade FROM os_skill_assessments a LEFT JOIN os_skill_evidence e ON e.id = a.evidence_id WHERE a.skill_id = ? AND a.user_id = ? ORDER BY a.assessed_at DESC, a.id DESC LIMIT 30');
    $aq->execute([$skillId, $userId]);
    $assessments = [];
    foreach ($aq->fetchAll() as $row) {
        $row['level_before_label'] = $levels[os_skill_normalize_level((string)$row['level_before'], true)] ?? $row['level_before'];
        $row['level_after_label'] = $levels[os_skill_normalize_level((string)$row['level_after'], true)] ?? $row['level_after'];
        $row['rubric'] = json_decode((string)($row['rubric_json'] ?? '{}'), true) ?: [];
        $assessments[] = $row;
    }

    $xq = $pdo->prepare("SELECT x.*, t.title AS task_title,
        EXISTS(SELECT 1 FROM os_skill_xp_events r WHERE r.user_id = x.user_id AND r.reversal_of_id = x.id AND r.event_type = 'reversal') AS is_reversed
        FROM os_skill_xp_events x
        LEFT JOIN os_tasks t ON t.id = x.task_id
        WHERE x.skill_id = ? AND x.user_id = ?
        ORDER BY x.occurred_at DESC, x.id DESC
        LIMIT 80");
    $xq->execute([$skillId, $userId]);
    $xpEvents = $xq->fetchAll();

    $polQ = $pdo->prepare('SELECT * FROM os_skill_policies WHERE skill_id = ? AND user_id = ? ORDER BY version_no DESC LIMIT 20');
    $polQ->execute([$skillId, $userId]);
    $policies = $polQ->fetchAll();

    // 8-week verified practice minutes chart series (explicit Monday-Sunday buckets in Africa/Lagos)
    $zone = new DateTimeZone('Africa/Lagos');
    $mondayThisWeek = (new DateTimeImmutable('now', $zone))->modify('monday this week')->setTime(0, 0, 0);
    $startWeek = $mondayThisWeek->modify('-7 weeks');
    $wq = $pdo->prepare('SELECT DATE(practiced_at) AS d, SUM(practice_minutes) AS mins FROM os_skill_evidence WHERE skill_id = ? AND user_id = ? AND voided_at IS NULL AND verified = 1 AND practiced_at >= ? GROUP BY DATE(practiced_at)');
    $wq->execute([$skillId, $userId, $startWeek->format('Y-m-d 00:00:00')]);
    $byDate = [];
    foreach ($wq->fetchAll() as $r) {
        $byDate[$r['d']] = (int)$r['mins'];
    }
    $series = [];
    for ($w = 0; $w < 8; $w++) {
        $ws = $startWeek->modify("+{$w} weeks");
        $we = $ws->modify('+6 days');
        $mins = 0;
        for ($d = 0; $d < 7; $d++) {
            $key = $ws->modify("+{$d} days")->format('Y-m-d');
            $mins += $byDate[$key] ?? 0;
        }
        $series[] = [
            'week_start' => $ws->format('Y-m-d'),
            'week_end' => $we->format('Y-m-d'),
            'label' => $ws->format('j M'),
            'minutes' => $mins,
        ];
    }

    return [
        'skill' => $skill,
        'goals' => $goals,
        'projects' => $projects,
        'tasks' => $tasks,
        'evidence' => $evidence,
        'assessments' => $assessments,
        'xp_events' => $xpEvents,
        'policies' => $policies,
        'practice_series' => $series,
        'levels' => $levels,
    ];
}
