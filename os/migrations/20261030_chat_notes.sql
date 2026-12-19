ALTER TABLE os_chat_threads
    ADD COLUMN IF NOT EXISTS pinned TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS archived TINYINT(1) NOT NULL DEFAULT 0,
    ADD COLUMN IF NOT EXISTS last_message_at DATETIME NULL;

ALTER TABLE os_chat_messages
    MODIFY role ENUM('user','assistant','system','tool') NOT NULL,
    ADD COLUMN IF NOT EXISTS status ENUM('complete','failed') NOT NULL DEFAULT 'complete',
    ADD COLUMN IF NOT EXISTS tool_action_reference VARCHAR(255) NULL;

UPDATE os_chat_threads th
SET last_message_at=(SELECT MAX(m.created_at) FROM os_chat_messages m WHERE m.thread_id=th.id)
WHERE last_message_at IS NULL;

CREATE TABLE IF NOT EXISTS os_notes (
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
    INDEX idx_os_notes_user_type (user_id,note_type,archived_at,updated_at),
    CONSTRAINT fk_os_notes_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_os_notes_thread FOREIGN KEY(source_thread_id) REFERENCES os_chat_threads(id) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_note_links (
    id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    user_id BIGINT UNSIGNED NOT NULL,
    note_id BIGINT UNSIGNED NOT NULL,
    entity_type VARCHAR(40) NOT NULL,
    entity_id BIGINT UNSIGNED NOT NULL,
    created_at DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    UNIQUE KEY uq_os_note_link (note_id,entity_type,entity_id),
    INDEX idx_os_note_links_entity (user_id,entity_type,entity_id),
    CONSTRAINT fk_os_note_links_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE,
    CONSTRAINT fk_os_note_links_note FOREIGN KEY(note_id) REFERENCES os_notes(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS os_reminders (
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
    INDEX idx_os_reminders_due (status,remind_at,snoozed_until),
    INDEX idx_os_reminders_user (user_id,status,remind_at),
    CONSTRAINT fk_os_reminders_user FOREIGN KEY(user_id) REFERENCES users(id) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
