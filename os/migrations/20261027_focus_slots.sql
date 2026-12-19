-- FLOX durable Focus & Slots upgrade. Safe to run after the base os_* schema.
ALTER TABLE os_focus_sessions MODIFY status ENUM('active','running','paused','completed','stopped','interrupted','abandoned') NOT NULL DEFAULT 'active';
ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS project_id BIGINT UNSIGNED NULL AFTER task_id;
ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS planned_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30 AFTER intention;
ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS accumulated_seconds INT UNSIGNED NOT NULL DEFAULT 0 AFTER planned_duration_minutes;
ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS running_started_at DATETIME NULL AFTER accumulated_seconds;
ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS completed_at DATETIME NULL AFTER ended_at;
ALTER TABLE os_focus_sessions ADD COLUMN IF NOT EXISTS updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP AFTER status;

CREATE TABLE IF NOT EXISTS os_focus_state (
  user_id BIGINT UNSIGNED PRIMARY KEY, selected_task_id BIGINT UNSIGNED NULL,
  current_session_id BIGINT UNSIGNED NULL, default_duration_minutes SMALLINT UNSIGNED NOT NULL DEFAULT 30,
  updated_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  CONSTRAINT fk_os_focus_state_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_state_task FOREIGN KEY (selected_task_id) REFERENCES os_tasks(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_focus_intervals (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, session_id BIGINT UNSIGNED NOT NULL,
  user_id BIGINT UNSIGNED NOT NULL, task_id BIGINT UNSIGNED NOT NULL, project_id BIGINT UNSIGNED NULL,
  started_at DATETIME NOT NULL, ended_at DATETIME NULL, duration_seconds INT UNSIGNED NOT NULL DEFAULT 0,
  created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_os_focus_interval_day (user_id,started_at,ended_at), INDEX idx_os_focus_interval_task (task_id,started_at),
  CONSTRAINT fk_os_focus_interval_session FOREIGN KEY (session_id) REFERENCES os_focus_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_interval_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_interval_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_interval_project FOREIGN KEY (project_id) REFERENCES os_projects(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_focus_interruptions (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  session_id BIGINT UNSIGNED NOT NULL, source_task_id BIGINT UNSIGNED NOT NULL,
  destination_task_id BIGINT UNSIGNED NULL, reason VARCHAR(60) NOT NULL, note VARCHAR(500) NULL,
  focus_seconds_before INT UNSIGNED NOT NULL DEFAULT 0, interrupted_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  INDEX idx_os_focus_interruptions_user (user_id,interrupted_at),
  CONSTRAINT fk_os_focus_interruptions_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_interruptions_session FOREIGN KEY (session_id) REFERENCES os_focus_sessions(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_interruptions_source FOREIGN KEY (source_task_id) REFERENCES os_tasks(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_focus_interruptions_destination FOREIGN KEY (destination_task_id) REFERENCES os_tasks(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_task_completion_events (
  id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY, user_id BIGINT UNSIGNED NOT NULL,
  task_id BIGINT UNSIGNED NOT NULL, completed_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  source VARCHAR(40) NOT NULL DEFAULT 'ui', completion_key VARCHAR(100) NOT NULL,
  UNIQUE KEY uq_os_completion_key (completion_key), INDEX idx_os_completion_day (user_id,completed_at,task_id),
  CONSTRAINT fk_os_completion_user FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
  CONSTRAINT fk_os_completion_task FOREIGN KEY (task_id) REFERENCES os_tasks(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
