-- TARHub Module 4 email notification outbox.
CREATE TABLE IF NOT EXISTS `module4_email_outbox` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `notification_id` BIGINT UNSIGNED NULL,
    `recipient_email` VARCHAR(180) NOT NULL,
    `subject` VARCHAR(180) NOT NULL,
    `body` TEXT NOT NULL,
    `status` ENUM('queued','sent','failed') NOT NULL DEFAULT 'queued',
    `attempts` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `last_error` VARCHAR(255) NULL,
    `queued_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `sent_at` DATETIME NULL,
    PRIMARY KEY (`id`),
    KEY `idx_module4_email_outbox_status` (`status`, `queued_at`),
    CONSTRAINT `fk_module4_email_outbox_notification` FOREIGN KEY (`notification_id`)
        REFERENCES `module4_notifications` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
