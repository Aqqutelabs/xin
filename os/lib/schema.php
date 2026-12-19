<?php
declare(strict_types=1);

function os_ensure_schema(PDO $pdo): void
{
    static $ready = [];
    $key = spl_object_id($pdo);
    if (isset($ready[$key])) return;

    $queries = [
        "CREATE TABLE IF NOT EXISTS os_projects (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            name VARCHAR(120) NOT NULL,
            project_type VARCHAR(40) NOT NULL DEFAULT 'fixed',
            priority_rank INT NOT NULL DEFAULT 50,
            color CHAR(7) NOT NULL DEFAULT '#7dd3fc',
            status ENUM('idea','planned','active','paused','completed','cancelled','deferred','closed','archived') NOT NULL DEFAULT 'active',
            milestone_gate VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_project_user_name (user_id, name),
            INDEX idx_os_projects_user_status (user_id, status, priority_rank),
            CONSTRAINT fk_os_projects_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_goals (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            outcome TEXT NULL,
            horizon ENUM('week','month','quarter','year','someday') NOT NULL DEFAULT 'quarter',
            target_date DATE NULL,
            status ENUM('active','achieved','paused','cancelled') NOT NULL DEFAULT 'active',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_goals_user_status (user_id, status, target_date),
            CONSTRAINT fk_os_goals_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_tasks (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            project_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            notes TEXT NULL,
            status ENUM('inbox','next','doing','waiting','done','cancelled') NOT NULL DEFAULT 'next',
            priority TINYINT UNSIGNED NOT NULL DEFAULT 2,
            due_at DATETIME NULL,
            do_at DATETIME NULL,
            do_bucket VARCHAR(24) NOT NULL DEFAULT 'this_week',
            estimate_minutes INT UNSIGNED NULL,
            cost_minor BIGINT UNSIGNED NOT NULL DEFAULT 0,
            currency CHAR(3) NOT NULL DEFAULT 'NGN',
            completed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_tasks_user_work (user_id, status, due_at, priority),
            CONSTRAINT fk_os_tasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_tasks_project FOREIGN KEY (project_id) REFERENCES os_projects(id) ON DELETE RESTRICT
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_task_subtasks (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            task_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            is_done TINYINT(1) NOT NULL DEFAULT 0,
            completed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_task_subtasks_task (task_id, is_done, id),
            CONSTRAINT fk_os_task_subtasks_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_task_subtasks_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_daily_priorities (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            focus_date DATE NOT NULL,
            slot TINYINT UNSIGNED NOT NULL,
            task_id BIGINT UNSIGNED NULL,
            title VARCHAR(255) NOT NULL,
            is_done TINYINT(1) NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_big_three_slot (user_id, focus_date, slot),
            CONSTRAINT fk_os_daily_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_daily_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_captures (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            body TEXT NOT NULL,
            source VARCHAR(40) NOT NULL DEFAULT 'quick_capture',
            processed_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_captures_inbox (user_id, processed_at, created_at),
            CONSTRAINT fk_os_captures_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_focus_sessions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            task_id BIGINT UNSIGNED NULL,
            intention VARCHAR(255) NOT NULL,
            resume_note TEXT NULL,
            started_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            ended_at DATETIME NULL,
            status ENUM('active','paused','completed','abandoned') NOT NULL DEFAULT 'active',
            INDEX idx_os_focus_active (user_id, status, started_at),
            CONSTRAINT fk_os_focus_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_focus_state (
            user_id BIGINT UNSIGNED PRIMARY KEY,
            selected_task_id BIGINT UNSIGNED NULL,
            current_session_id BIGINT UNSIGNED NULL,
            default_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_os_focus_state_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_state_task FOREIGN KEY (selected_task_id) REFERENCES os_tasks(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_focus_intervals (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            session_id BIGINT UNSIGNED NOT NULL,
            user_id BIGINT UNSIGNED NOT NULL,
            task_id BIGINT UNSIGNED NOT NULL,
            project_id BIGINT UNSIGNED NULL,
            started_at DATETIME NOT NULL,
            ended_at DATETIME NULL,
            duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_focus_interval_day (user_id, started_at, ended_at),
            INDEX idx_os_focus_interval_task (task_id, started_at),
            CONSTRAINT fk_os_focus_interval_session FOREIGN KEY (session_id) REFERENCES os_focus_sessions(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_interval_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_interval_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_interval_project FOREIGN KEY (project_id) REFERENCES os_projects(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_focus_interruptions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            session_id BIGINT UNSIGNED NOT NULL,
            source_task_id BIGINT UNSIGNED NOT NULL,
            destination_task_id BIGINT UNSIGNED NULL,
            reason VARCHAR(60) NOT NULL,
            note VARCHAR(500) NULL,
            focus_seconds_before INT UNSIGNED NOT NULL DEFAULT 0,
            interrupted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_focus_interruptions_user (user_id, interrupted_at),
            CONSTRAINT fk_os_focus_interruptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_interruptions_session FOREIGN KEY (session_id) REFERENCES os_focus_sessions(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_interruptions_source FOREIGN KEY (source_task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_focus_interruptions_destination FOREIGN KEY (destination_task_id) REFERENCES os_tasks(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_task_completion_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            task_id BIGINT UNSIGNED NOT NULL,
            completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            source VARCHAR(40) NOT NULL DEFAULT 'ui',
            completion_key VARCHAR(100) NOT NULL,
            UNIQUE KEY uq_os_completion_key (completion_key),
            INDEX idx_os_completion_day (user_id, completed_at, task_id),
            CONSTRAINT fk_os_completion_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_completion_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_interruptions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            focus_session_id BIGINT UNSIGNED NULL,
            note VARCHAR(500) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            resolved_at DATETIME NULL,
            INDEX idx_os_interruptions_open (user_id, resolved_at, created_at),
            CONSTRAINT fk_os_interruptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_interruptions_focus FOREIGN KEY (focus_session_id) REFERENCES os_focus_sessions(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_jobs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NULL,
            job_type VARCHAR(80) NOT NULL,
            payload JSON NOT NULL,
            status ENUM('queued','running','completed','failed') NOT NULL DEFAULT 'queued',
            attempts TINYINT UNSIGNED NOT NULL DEFAULT 0,
            available_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            locked_at DATETIME NULL,
            completed_at DATETIME NULL,
            last_error VARCHAR(1000) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_jobs_claim (status, available_at, id),
            CONSTRAINT fk_os_jobs_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_side_quests (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            hypothesis TEXT NULL,
            success_criterion TEXT NULL,
            time_cap_minutes INT UNSIGNED NULL,
            spend_cap_minor BIGINT UNSIGNED NULL,
            currency CHAR(3) NOT NULL DEFAULT 'NGN',
            status ENUM('idea','approved','active','paused','promoted','completed','dropped') NOT NULL DEFAULT 'idea',
            review_at DATE NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_quests_user_status (user_id, status, review_at),
            CONSTRAINT fk_os_quests_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_goal_versions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            goal_id BIGINT UNSIGNED NOT NULL,
            version_no INT UNSIGNED NOT NULL,
            snapshot_json JSON NOT NULL,
            reason VARCHAR(255) NULL,
            actor_user_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_goal_version (goal_id, version_no),
            CONSTRAINT fk_os_goal_versions_goal FOREIGN KEY (goal_id) REFERENCES os_goals(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_goal_versions_actor FOREIGN KEY (actor_user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_daily_plan_versions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            focus_date DATE NOT NULL,
            version_no INT UNSIGNED NOT NULL,
            snapshot_json JSON NOT NULL,
            reason VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_plan_version (user_id, focus_date, version_no),
            CONSTRAINT fk_os_plan_versions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_chat_threads (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL DEFAULT 'Flox conversation',
            pinned TINYINT(1) NOT NULL DEFAULT 0,
            archived TINYINT(1) NOT NULL DEFAULT 0,
            last_message_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_chat_threads_user (user_id, archived, pinned, updated_at),
            CONSTRAINT fk_os_chat_threads_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_chat_messages (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            thread_id BIGINT UNSIGNED NOT NULL,
            role ENUM('user','assistant','system','tool') NOT NULL,
            content TEXT NOT NULL,
            model VARCHAR(100) NULL,
            sources_json JSON NULL,
            status ENUM('complete','failed') NOT NULL DEFAULT 'complete',
            tool_action_reference VARCHAR(255) NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_chat_messages_thread (thread_id, id),
            CONSTRAINT fk_os_chat_messages_thread FOREIGN KEY (thread_id) REFERENCES os_chat_threads(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_notes (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            content MEDIUMTEXT NOT NULL,
            note_type ENUM('general','idea','diary') NOT NULL DEFAULT 'general',
            pinned TINYINT(1) NOT NULL DEFAULT 0,
            archived_at DATETIME NULL,
            source_thread_id BIGINT UNSIGNED NULL,
            privacy_level ENUM('private','shared') NOT NULL DEFAULT 'private',
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_notes_user_type (user_id, note_type, archived_at, updated_at),
            CONSTRAINT fk_os_notes_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_notes_thread FOREIGN KEY (source_thread_id) REFERENCES os_chat_threads(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_note_links (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            note_id BIGINT UNSIGNED NOT NULL,
            entity_type VARCHAR(40) NOT NULL,
            entity_id BIGINT UNSIGNED NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_note_link (note_id, entity_type, entity_id),
            INDEX idx_os_note_links_entity (user_id, entity_type, entity_id),
            CONSTRAINT fk_os_note_links_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            CONSTRAINT fk_os_note_links_note FOREIGN KEY (note_id) REFERENCES os_notes(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_reminders (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            title VARCHAR(255) NOT NULL,
            message TEXT NULL,
            remind_at DATETIME NOT NULL,
            timezone VARCHAR(64) NOT NULL DEFAULT 'Africa/Lagos',
            linked_entity_type VARCHAR(40) NULL,
            linked_entity_id BIGINT UNSIGNED NULL,
            status ENUM('scheduled','due','snoozed','completed','cancelled') NOT NULL DEFAULT 'scheduled',
            completed_at DATETIME NULL,
            snoozed_until DATETIME NULL,
            delivered_at DATETIME NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_os_reminders_due (status, remind_at, snoozed_until),
            INDEX idx_os_reminders_user (user_id, status, remind_at),
            CONSTRAINT fk_os_reminders_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_audit_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            user_id BIGINT UNSIGNED NOT NULL,
            actor_type VARCHAR(30) NOT NULL DEFAULT 'owner',
            object_type VARCHAR(60) NOT NULL,
            object_id VARCHAR(80) NOT NULL,
            operation VARCHAR(60) NOT NULL,
            before_json JSON NULL,
            after_json JSON NULL,
            correlation_id CHAR(36) NOT NULL,
            created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_os_audit_user_time (user_id, created_at),
            CONSTRAINT fk_os_audit_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_project_goals (
            project_id BIGINT UNSIGNED NOT NULL, goal_id BIGINT UNSIGNED NOT NULL, contribution_note VARCHAR(500) NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(project_id,goal_id), CONSTRAINT fk_os_pg_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE, CONSTRAINT fk_os_pg_goal FOREIGN KEY(goal_id) REFERENCES os_goals(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_goal_milestones (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL, goal_id BIGINT UNSIGNED NOT NULL, project_id BIGINT UNSIGNED NULL,
            title VARCHAR(255) NOT NULL, description TEXT NULL, value DECIMAL(18,2) NULL, unit VARCHAR(40) NULL, status ENUM('pending','achieved','cancelled') NOT NULL DEFAULT 'pending', target_date DATE NULL, achieved_at DATETIME NULL,
            source_type ENUM('manual','project_completion','financial_transaction','skill_achievement','external_event','other') NOT NULL DEFAULT 'manual', source_event_id VARCHAR(120) NULL, evidence TEXT NULL, created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP, updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            UNIQUE KEY uq_os_milestone_source(goal_id,source_type,source_event_id), INDEX idx_os_milestone_goal(goal_id,status,target_date), CONSTRAINT fk_os_milestone_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE, CONSTRAINT fk_os_milestone_goal FOREIGN KEY(goal_id) REFERENCES os_goals(id) ON DELETE CASCADE, CONSTRAINT fk_os_milestone_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_milestone_trigger_rules (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,goal_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NULL,trigger_type ENUM('project_completed','payment_received','skill_verified','manual_approval','external_confirmed') NOT NULL,title_template VARCHAR(255) NOT NULL,value DECIMAL(18,2) NULL,unit VARCHAR(40) NULL,is_active TINYINT(1) NOT NULL DEFAULT 1,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_os_trigger(goal_id,project_id,trigger_type),CONSTRAINT fk_os_trigger_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_trigger_goal FOREIGN KEY(goal_id) REFERENCES os_goals(id) ON DELETE CASCADE,CONSTRAINT fk_os_trigger_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_skills (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,name VARCHAR(120) NOT NULL,mastery_level ENUM('unassessed','beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'unassessed',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,UNIQUE KEY uq_os_skill(user_id,name),CONSTRAINT fk_os_skill_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_task_skills (
            task_id BIGINT UNSIGNED NOT NULL,skill_id BIGINT UNSIGNED NOT NULL,difficulty_level ENUM('beginner','intermediate','advanced','expert') NOT NULL DEFAULT 'beginner',xp_allocation_percent TINYINT UNSIGNED NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(task_id,skill_id),CONSTRAINT fk_os_ts_task FOREIGN KEY(task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,CONSTRAINT fk_os_ts_skill FOREIGN KEY(skill_id) REFERENCES os_skills(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_skill_xp_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,skill_id BIGINT UNSIGNED NOT NULL,task_id BIGINT UNSIGNED NOT NULL,completion_event_id BIGINT UNSIGNED NOT NULL,event_type ENUM('award','reversal','correction') NOT NULL,xp INT NOT NULL,difficulty_level VARCHAR(20) NOT NULL,idempotency_key VARCHAR(180) NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_os_xp_key(idempotency_key),INDEX idx_os_xp_skill(skill_id,created_at),CONSTRAINT fk_os_xp_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_xp_skill FOREIGN KEY(skill_id) REFERENCES os_skills(id) ON DELETE CASCADE,CONSTRAINT fk_os_xp_task FOREIGN KEY(task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,CONSTRAINT fk_os_xp_completion FOREIGN KEY(completion_event_id) REFERENCES os_task_completion_events(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_recurrence_rules (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,template_task_id BIGINT UNSIGNED NOT NULL,frequency ENUM('daily','weekly','monthly','custom') NOT NULL,pattern_json JSON NOT NULL,time_of_day TIME NULL,month_end_policy ENUM('last_day','skip') NOT NULL DEFAULT 'last_day',status ENUM('active','paused','ended') NOT NULL DEFAULT 'active',starts_on DATE NOT NULL,ends_on DATE NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,CONSTRAINT fk_os_rr_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_rr_task FOREIGN KEY(template_task_id) REFERENCES os_tasks(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_financial_transactions (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NULL,task_id BIGINT UNSIGNED NULL,milestone_id BIGINT UNSIGNED NULL,direction ENUM('income','expense') NOT NULL,status ENUM('planned','contracted','posted','reversed') NOT NULL DEFAULT 'posted',amount_minor BIGINT UNSIGNED NOT NULL,currency CHAR(3) NOT NULL,description VARCHAR(255) NOT NULL,occurred_at DATETIME NOT NULL,external_transaction_id VARCHAR(120) NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,UNIQUE KEY uq_os_fin_external(user_id,external_transaction_id),INDEX idx_os_fin_project(project_id,status,occurred_at),CONSTRAINT fk_os_fin_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_fin_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE SET NULL,CONSTRAINT fk_os_fin_task FOREIGN KEY(task_id) REFERENCES os_tasks(id) ON DELETE SET NULL,CONSTRAINT fk_os_fin_milestone FOREIGN KEY(milestone_id) REFERENCES os_goal_milestones(id) ON DELETE SET NULL
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_manual_time_logs (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,task_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NOT NULL,started_at DATETIME NOT NULL,ended_at DATETIME NOT NULL,duration_seconds INT UNSIGNED NOT NULL,note VARCHAR(500) NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,CONSTRAINT fk_os_mtl_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_mtl_task FOREIGN KEY(task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,CONSTRAINT fk_os_mtl_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
        "CREATE TABLE IF NOT EXISTS os_domain_events (
            id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,event_type VARCHAR(80) NOT NULL,aggregate_type VARCHAR(40) NOT NULL,aggregate_id BIGINT UNSIGNED NOT NULL,idempotency_key VARCHAR(180) NOT NULL,payload_json JSON NOT NULL,occurred_at DATETIME NOT NULL,published_at DATETIME NULL,UNIQUE KEY uq_os_domain_key(idempotency_key),INDEX idx_os_domain_outbox(published_at,id),CONSTRAINT fk_os_domain_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci",
    ];

    foreach ($queries as $query) $pdo->exec($query);

    // Keep existing local installations forward-compatible while this module is
    // still using lazy schema setup. These statements are idempotent in MariaDB.
    $pdo->exec("ALTER TABLE os_chat_threads ADD COLUMN IF NOT EXISTS pinned TINYINT(1) NOT NULL DEFAULT 0");
    $pdo->exec("ALTER TABLE os_chat_threads ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0");
    $pdo->exec("ALTER TABLE os_chat_threads ADD COLUMN IF NOT EXISTS last_message_at DATETIME NULL");
    $pdo->exec("ALTER TABLE os_chat_messages MODIFY role ENUM('user','assistant','system','tool') NOT NULL");
    $pdo->exec("ALTER TABLE os_chat_messages ADD COLUMN IF NOT EXISTS status ENUM('complete','failed') NOT NULL DEFAULT 'complete'");
    $pdo->exec("ALTER TABLE os_chat_messages ADD COLUMN IF NOT EXISTS tool_action_reference VARCHAR(255) NULL");
    $pdo->exec("UPDATE os_chat_threads th SET last_message_at=(SELECT MAX(m.created_at) FROM os_chat_messages m WHERE m.thread_id=th.id) WHERE last_message_at IS NULL");
    $pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS estimate_minutes INT UNSIGNED NULL AFTER due_at");
    $pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS do_at DATETIME NULL AFTER due_at");
    $pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS do_bucket VARCHAR(24) NOT NULL DEFAULT 'this_week' AFTER do_at");
    $pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS cost_minor BIGINT UNSIGNED NOT NULL DEFAULT 0 AFTER estimate_minutes");
    $pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS currency CHAR(3) NOT NULL DEFAULT 'NGN' AFTER cost_minor");
    $pdo->exec("ALTER TABLE os_projects MODIFY status ENUM('idea','planned','active','paused','completed','cancelled','deferred','closed','archived') NOT NULL DEFAULT 'active'");
    foreach(["description TEXT NULL","client_or_organization VARCHAR(255) NULL","portfolio VARCHAR(120) NULL","owner VARCHAR(120) NULL","expected_outcome TEXT NULL","next_action_task_id BIGINT UNSIGNED NULL","commitment_type ENUM('core','side_quest') NOT NULL DEFAULT 'core'","start_date DATE NULL","deadline DATE NULL","completed_at DATETIME NULL","budget_minor BIGINT UNSIGNED NULL","currency CHAR(3) NOT NULL DEFAULT 'NGN'","revenue_type ENUM('fixed','recurring','variable','none','unknown') NOT NULL DEFAULT 'unknown'","expected_revenue_minor BIGINT UNSIGNED NULL","contracted_revenue_minor BIGINT UNSIGNED NULL","recurring_revenue_frequency VARCHAR(30) NULL","source_type VARCHAR(40) NOT NULL DEFAULT 'native'","external_tracker_id VARCHAR(120) NULL","archived_at DATETIME NULL"] as $column){$pdo->exec("ALTER TABLE os_projects ADD COLUMN IF NOT EXISTS {$column}");}
    foreach(["blocker TEXT NULL","waiting_for VARCHAR(255) NULL","follow_up_date DATE NULL","project_sort_order INT NOT NULL DEFAULT 0"] as $column){$pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS {$column}");}
    $pdo->exec("ALTER TABLE os_goal_milestones ADD COLUMN IF NOT EXISTS acceptance_criteria TEXT NULL, ADD COLUMN IF NOT EXISTS dependencies TEXT NULL, ADD COLUMN IF NOT EXISTS complete_on_project_completion TINYINT(1) NOT NULL DEFAULT 0");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_project_notes (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NOT NULL,body TEXT NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_os_project_notes(project_id,created_at),CONSTRAINT fk_os_pn_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_pn_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_project_resources (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NOT NULL,label VARCHAR(160) NOT NULL,url VARCHAR(2048) NOT NULL,resource_type ENUM('link','tracker','repository','document') NOT NULL DEFAULT 'link',created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_os_project_resources(project_id,resource_type),CONSTRAINT fk_os_pr_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_pr_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_project_decisions (id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,user_id BIGINT UNSIGNED NOT NULL,project_id BIGINT UNSIGNED NOT NULL,decision_text VARCHAR(500) NOT NULL,rationale TEXT NULL,decided_on DATE NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,INDEX idx_os_project_decisions(project_id,decided_on),CONSTRAINT fk_os_pd_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,CONSTRAINT fk_os_pd_project FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("CREATE TABLE IF NOT EXISTS os_milestone_tasks (milestone_id BIGINT UNSIGNED NOT NULL,task_id BIGINT UNSIGNED NOT NULL,created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,PRIMARY KEY(milestone_id,task_id),CONSTRAINT fk_os_mt_milestone FOREIGN KEY(milestone_id) REFERENCES os_goal_milestones(id) ON DELETE CASCADE,CONSTRAINT fk_os_mt_task FOREIGN KEY(task_id) REFERENCES os_tasks(id) ON DELETE CASCADE) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
    $pdo->exec("ALTER TABLE os_goals MODIFY status ENUM('draft','active','paused','achieved','abandoned','archived','cancelled') NOT NULL DEFAULT 'active'");
    foreach(["description TEXT NULL","goal_type ENUM('life_direction','major_achievement') NOT NULL DEFAULT 'major_achievement'","measurement_type ENUM('monetary','count','percentage','skill_mastery','milestone_based','qualitative') NOT NULL DEFAULT 'milestone_based'","target_value DECIMAL(18,2) NULL","unit VARCHAR(40) NULL","start_date DATE NULL","deadline DATE NULL","priority INT NOT NULL DEFAULT 50","completed_at DATETIME NULL"] as $column){$pdo->exec("ALTER TABLE os_goals ADD COLUMN IF NOT EXISTS {$column}");}
    foreach(["important TINYINT(1) NOT NULL DEFAULT 0","effort_category ENUM('small','medium','complex') NOT NULL DEFAULT 'medium'","planned_start_at DATETIME NULL","actual_started_at DATETIME NULL","recurrence_rule_id BIGINT UNSIGNED NULL","recurrence_template_id BIGINT UNSIGNED NULL","occurrence_date DATE NULL","priority_position INT NOT NULL DEFAULT 0","source_type VARCHAR(40) NOT NULL DEFAULT 'native'","external_task_id VARCHAR(180) NULL","archived_at DATETIME NULL"] as $column){$pdo->exec("ALTER TABLE os_tasks ADD COLUMN IF NOT EXISTS {$column}");}
    // Inbox is seeded per authenticated user in os_seed_user(). Avoid a global
    // INSERT ... SELECT across every account during lazy schema initialization.
    $pdo->exec("UPDATE os_tasks t JOIN os_projects p ON p.user_id=t.user_id AND p.name='Inbox' SET t.project_id=p.id WHERE t.project_id IS NULL");
    $columnExists=static function(PDO $pdo,string $table,string $column):bool{$q=$pdo->prepare('SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=?');$q->execute([$table,$column]);return (bool)$q->fetchColumn();};
    $dropColumn=static function(PDO $pdo,string $table,string $column)use($columnExists):void{if(!$columnExists($pdo,$table,$column))return;$q=$pdo->prepare('SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=? AND COLUMN_NAME=? AND REFERENCED_TABLE_NAME IS NOT NULL');$q->execute([$table,$column]);foreach($q->fetchAll(PDO::FETCH_COLUMN) as $fk)$pdo->exec('ALTER TABLE `'.$table.'` DROP FOREIGN KEY `'.str_replace('`','',$fk).'`');$pdo->exec('ALTER TABLE `'.$table.'` DROP COLUMN `'.$column.'`');};
    if($columnExists($pdo,'os_goals','project_id'))$pdo->exec('INSERT IGNORE INTO os_project_goals(project_id,goal_id) SELECT project_id,id FROM os_goals WHERE project_id IS NOT NULL');
    if($columnExists($pdo,'os_tasks','goal_id'))$pdo->exec('INSERT IGNORE INTO os_project_goals(project_id,goal_id) SELECT DISTINCT project_id,goal_id FROM os_tasks WHERE project_id IS NOT NULL AND goal_id IS NOT NULL');
    $dropColumn($pdo,'os_tasks','goal_id');$dropColumn($pdo,'os_goals','project_id');
    $hasRequiredProjectForeignKey=static function(PDO $pdo):bool{$q=$pdo->query("SELECT 1 FROM information_schema.KEY_COLUMN_USAGE k JOIN information_schema.REFERENTIAL_CONSTRAINTS r ON r.CONSTRAINT_SCHEMA=k.CONSTRAINT_SCHEMA AND r.TABLE_NAME=k.TABLE_NAME AND r.CONSTRAINT_NAME=k.CONSTRAINT_NAME WHERE k.CONSTRAINT_SCHEMA=DATABASE() AND k.TABLE_NAME='os_tasks' AND k.COLUMN_NAME='project_id' AND k.REFERENCED_TABLE_NAME='os_projects' AND k.REFERENCED_COLUMN_NAME='id' AND r.DELETE_RULE='RESTRICT' LIMIT 1");return (bool)$q->fetchColumn();};
    if(!$hasRequiredProjectForeignKey($pdo)){
        $lock=$pdo->query("SELECT GET_LOCK('os_tasks_project_fk_migration',10)")->fetchColumn();
        if((int)$lock!==1)throw new RuntimeException('Could not acquire the task project schema migration lock.');
        try{
            if(!$hasRequiredProjectForeignKey($pdo)){
                $q=$pdo->query("SELECT CONSTRAINT_NAME FROM information_schema.KEY_COLUMN_USAGE WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='os_tasks' AND COLUMN_NAME='project_id' AND REFERENCED_TABLE_NAME IS NOT NULL");
                foreach($q->fetchAll(PDO::FETCH_COLUMN) as $fk)$pdo->exec('ALTER TABLE os_tasks DROP FOREIGN KEY `'.str_replace('`','',$fk).'`');
                $pdo->exec("ALTER TABLE os_tasks MODIFY project_id BIGINT UNSIGNED NOT NULL, MODIFY status ENUM('backlog','todo','in_progress','paused','blocked','done','cancelled','inbox','next','doing','waiting') NOT NULL DEFAULT 'todo'");
                $constraintName='fk_os_tasks_project_required';
                $nameCheck=$pdo->prepare('SELECT 1 FROM information_schema.TABLE_CONSTRAINTS WHERE CONSTRAINT_SCHEMA=DATABASE() AND CONSTRAINT_NAME=? LIMIT 1');
                $nameCheck->execute([$constraintName]);
                if($nameCheck->fetchColumn())$constraintName='fk_os_tasks_project_required_v2';
                $pdo->exec('ALTER TABLE os_tasks ADD CONSTRAINT `'.$constraintName.'` FOREIGN KEY(project_id) REFERENCES os_projects(id) ON DELETE RESTRICT');
            }
        }finally{$pdo->query("SELECT RELEASE_LOCK('os_tasks_project_fk_migration')");}
    }
    try{$pdo->exec('ALTER TABLE os_tasks ADD UNIQUE KEY uq_os_task_external(user_id,external_task_id)');}catch(PDOException $e){if(!str_contains($e->getMessage(),'Duplicate key name'))throw $e;}
    $pdo->exec("ALTER TABLE os_focus_sessions MODIFY status ENUM('active','running','paused','completed','stopped','interrupted','abandoned') NOT NULL DEFAULT 'active'");
    $pdo->exec("ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS project_id BIGINT UNSIGNED NULL AFTER task_id");
    $pdo->exec("ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS planned_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER intention");
    $pdo->exec("ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS accumulated_seconds INT UNSIGNED NOT NULL DEFAULT 0 AFTER planned_duration_minutes");
    $pdo->exec("ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS running_started_at DATETIME NULL AFTER accumulated_seconds");
    $pdo->exec("ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL AFTER ended_at");
    $pdo->exec("ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER status");
    $scheduler = $pdo->query("SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME='scheduled_jobs'")->fetchColumn();
    if ($scheduler) {
        $pdo->exec("INSERT INTO scheduled_jobs(name,queue_name,job_type,payload,interval_seconds,max_attempts,enabled,next_run_at,created_at,updated_at) VALUES ('os-reminders','default','os_reminders_due','{}',60,5,1,NOW(),NOW(),NOW()) ON DUPLICATE KEY UPDATE job_type=VALUES(job_type),queue_name=VALUES(queue_name),interval_seconds=VALUES(interval_seconds),enabled=1");
    }
    $ready[$key] = true;
}
