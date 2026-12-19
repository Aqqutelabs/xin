-- FLOX Skills & Mastery Progression schema boundary.
-- XP and verified competence are separate: os_skill_xp_events is the single
-- authoritative XP ledger, while os_skill_assessments governs mastery_level.
-- os/lib/skills.php is the idempotent executable installer for existing sites.

ALTER TABLE os_skills
    MODIFY COLUMN mastery_level ENUM('unassessed','exploring','developing','practicing','proficient','beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'unassessed',
    ADD COLUMN IF NOT EXISTS category VARCHAR(80) NULL AFTER name,
    ADD COLUMN IF NOT EXISTS why TEXT NULL AFTER category,
    ADD COLUMN IF NOT EXISTS starting_level VARCHAR(24) NOT NULL DEFAULT 'unassessed' AFTER mastery_level,
    ADD COLUMN IF NOT EXISTS target_level VARCHAR(24) NOT NULL DEFAULT 'proficient' AFTER starting_level,
    ADD COLUMN IF NOT EXISTS practice_plan TEXT NULL AFTER target_level,
    ADD COLUMN IF NOT EXISTS rubric_notes TEXT NULL AFTER practice_plan,
    ADD COLUMN IF NOT EXISTS confidence TINYINT UNSIGNED NULL AFTER rubric_notes,
    ADD COLUMN IF NOT EXISTS importance_rating TINYINT UNSIGNED NULL AFTER confidence,
    ADD COLUMN IF NOT EXISTS xp_per_10_minutes TINYINT UNSIGNED NOT NULL DEFAULT 1 AFTER confidence,
    ADD COLUMN IF NOT EXISTS daily_xp_cap INT UNSIGNED NOT NULL DEFAULT 12 AFTER xp_per_10_minutes,
    ADD COLUMN IF NOT EXISTS policy_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER daily_xp_cap,
    ADD COLUMN IF NOT EXISTS last_practiced_at DATETIME NULL AFTER policy_version,
    ADD COLUMN IF NOT EXISTS next_review_at DATE NULL AFTER last_practiced_at,
    ADD COLUMN IF NOT EXISTS status ENUM('active','paused','archived') NOT NULL DEFAULT 'active' AFTER next_review_at;

CREATE TABLE IF NOT EXISTS os_skill_goal_links (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_skill_project_links (
    skill_id BIGINT UNSIGNED NOT NULL,
    project_id BIGINT UNSIGNED NOT NULL,
    user_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (skill_id, project_id),
    INDEX idx_os_spl_project (project_id),
    CONSTRAINT fk_os_spl_skill FOREIGN KEY (skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,
    CONSTRAINT fk_os_spl_project FOREIGN KEY (project_id) REFERENCES os_projects(id) ON DELETE CASCADE,
    CONSTRAINT fk_os_spl_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_skill_evidence (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_focus_skill_allocations (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_skill_assessments (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_skill_policies (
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
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

ALTER TABLE os_task_skills
    MODIFY COLUMN difficulty_level VARCHAR(24) NOT NULL DEFAULT 'practicing';

ALTER TABLE os_skill_xp_events
    MODIFY COLUMN task_id BIGINT UNSIGNED NULL,
    MODIFY COLUMN completion_event_id BIGINT UNSIGNED NULL,
    MODIFY COLUMN difficulty_level VARCHAR(24) NOT NULL DEFAULT 'practicing',
    ADD COLUMN IF NOT EXISTS source_kind ENUM('task_completion','focus_practice','manual_practice','deliverable','assessment','adjustment') NOT NULL DEFAULT 'task_completion' AFTER event_type,
    ADD COLUMN IF NOT EXISTS minutes INT UNSIGNED NOT NULL DEFAULT 0 AFTER xp,
    ADD COLUMN IF NOT EXISTS focus_session_id BIGINT UNSIGNED NULL AFTER completion_event_id,
    ADD COLUMN IF NOT EXISTS evidence_id BIGINT UNSIGNED NULL AFTER focus_session_id,
    ADD COLUMN IF NOT EXISTS assessment_id BIGINT UNSIGNED NULL AFTER evidence_id,
    ADD COLUMN IF NOT EXISTS policy_version INT UNSIGNED NOT NULL DEFAULT 1 AFTER difficulty_level,
    ADD COLUMN IF NOT EXISTS daily_cap_override TINYINT(1) NOT NULL DEFAULT 0 AFTER policy_version,
    ADD COLUMN IF NOT EXISTS reversal_of_id BIGINT UNSIGNED NULL AFTER daily_cap_override,
    ADD COLUMN IF NOT EXISTS note VARCHAR(500) NULL AFTER reversal_of_id,
    ADD COLUMN IF NOT EXISTS occurred_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP AFTER note;
