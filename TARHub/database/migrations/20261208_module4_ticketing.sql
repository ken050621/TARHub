-- TARHub Module 4: Ticketing, Attendance & Soft-Skill Points
-- Cross-module event and user identifiers are intentionally not foreign keys.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `module4_events` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `external_event_id` BIGINT UNSIGNED NOT NULL,
    `request_id` VARCHAR(64) NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `venue_id` VARCHAR(64) NULL,
    `venue_name` VARCHAR(180) NOT NULL,
    `venue_capacity` INT UNSIGNED NOT NULL,
    `starts_at` DATETIME NOT NULL,
    `ends_at` DATETIME NOT NULL,
    `organizer_user_id` BIGINT UNSIGNED NOT NULL,
    `organizer_name` VARCHAR(120) NOT NULL,
    `organizer_email` VARCHAR(180) NULL,
    `registration_open_at` DATETIME NOT NULL,
    `registration_close_at` DATETIME NOT NULL,
    `ticket_price` DECIMAL(10,2) NOT NULL DEFAULT 0.00,
    `points_awarded` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `status` ENUM('approved','postponed','cancelled','completed') NOT NULL DEFAULT 'approved',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_module4_events_external_id` (`external_event_id`),
    UNIQUE KEY `uq_module4_events_request_id` (`request_id`),
    KEY `idx_module4_events_catalog` (`status`, `starts_at`),
    CONSTRAINT `chk_module4_events_capacity` CHECK (`venue_capacity` > 0),
    CONSTRAINT `chk_module4_events_time` CHECK (`ends_at` > `starts_at`),
    CONSTRAINT `chk_module4_events_registration_time` CHECK (`registration_close_at` > `registration_open_at`),
    CONSTRAINT `chk_module4_events_price` CHECK (`ticket_price` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_registrations` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `event_id` BIGINT UNSIGNED NOT NULL,
    `student_id` VARCHAR(30) NOT NULL,
    `student_name_snapshot` VARCHAR(120) NOT NULL,
    `student_email_snapshot` VARCHAR(180) NOT NULL,
    `status` ENUM('pending_payment','confirmed','cancelled','checked_in') NOT NULL DEFAULT 'pending_payment',
    `registered_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `cancelled_at` DATETIME NULL,
    `cancellation_reason` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_registrations_student` (`event_id`, `student_id`),
    KEY `idx_event_registrations_event_status` (`event_id`, `status`),
    KEY `idx_event_registrations_student` (`student_id`, `status`),
    CONSTRAINT `fk_event_registrations_event` FOREIGN KEY (`event_id`)
        REFERENCES `module4_events` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_tickets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` BIGINT UNSIGNED NOT NULL,
    `ticket_code` VARCHAR(40) NOT NULL,
    `qr_token_hash` CHAR(64) NOT NULL,
    `issued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `emailed_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_tickets_registration` (`registration_id`),
    UNIQUE KEY `uq_event_tickets_code` (`ticket_code`),
    UNIQUE KEY `uq_event_tickets_qr_hash` (`qr_token_hash`),
    CONSTRAINT `fk_event_tickets_registration` FOREIGN KEY (`registration_id`)
        REFERENCES `event_registrations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `attendance_records` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` BIGINT UNSIGNED NOT NULL,
    `checked_in_by_user_id` BIGINT UNSIGNED NOT NULL,
    `check_in_method` ENUM('qr_scan','manual') NOT NULL DEFAULT 'qr_scan',
    `checked_in_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_attendance_registration` (`registration_id`),
    CONSTRAINT `fk_attendance_registration` FOREIGN KEY (`registration_id`)
        REFERENCES `event_registrations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `activity_points` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` VARCHAR(30) NOT NULL,
    `registration_id` BIGINT UNSIGNED NOT NULL,
    `event_id` BIGINT UNSIGNED NOT NULL,
    `points` SMALLINT UNSIGNED NOT NULL,
    `reason` VARCHAR(255) NOT NULL,
    `awarded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_activity_points_registration` (`registration_id`),
    KEY `idx_activity_points_student` (`student_id`, `awarded_at`),
    CONSTRAINT `fk_activity_points_registration` FOREIGN KEY (`registration_id`)
        REFERENCES `event_registrations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_activity_points_event` FOREIGN KEY (`event_id`)
        REFERENCES `module4_events` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_activity_points_positive` CHECK (`points` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `module4_notifications` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `student_id` VARCHAR(30) NOT NULL,
    `event_id` BIGINT UNSIGNED NULL,
    `notification_type` ENUM('ticket_issued','event_postponed','event_cancelled','refund_issued') NOT NULL,
    `subject` VARCHAR(180) NOT NULL,
    `message` TEXT NOT NULL,
    `sent_at` DATETIME NULL,
    `read_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_module4_notifications_student` (`student_id`, `read_at`, `created_at`),
    CONSTRAINT `fk_module4_notifications_event` FOREIGN KEY (`event_id`)
        REFERENCES `module4_events` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
