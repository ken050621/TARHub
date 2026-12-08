-- TARHub Module 4 cancellation and refund records.

SET NAMES utf8mb4;

CREATE TABLE IF NOT EXISTS `event_refunds` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `registration_id` BIGINT UNSIGNED NOT NULL,
    `event_id` BIGINT UNSIGNED NOT NULL,
    `student_id` VARCHAR(30) NOT NULL,
    `amount` DECIMAL(10,2) NOT NULL,
    `status` ENUM('pending','issued','failed','not_required') NOT NULL DEFAULT 'pending',
    `reason` VARCHAR(255) NOT NULL,
    `processed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_refunds_registration` (`registration_id`),
    KEY `idx_event_refunds_event_status` (`event_id`, `status`),
    CONSTRAINT `fk_event_refunds_registration` FOREIGN KEY (`registration_id`)
        REFERENCES `event_registrations` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_event_refunds_event` FOREIGN KEY (`event_id`)
        REFERENCES `module4_events` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_event_refunds_amount` CHECK (`amount` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
