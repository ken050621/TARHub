CREATE TABLE IF NOT EXISTS `event_proposals` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `society_account_id` BIGINT UNSIGNED NOT NULL,
    `request_id` VARCHAR(64) NOT NULL,
    `proposer_user_id` BIGINT UNSIGNED NOT NULL,
    `proposer_name` VARCHAR(120) NOT NULL,
    `title` VARCHAR(180) NOT NULL,
    `description` TEXT NOT NULL,
    `event_date` DATE NOT NULL,
    `venue` VARCHAR(180) NOT NULL,
    `expected_attendance` INT UNSIGNED NOT NULL,
    `requested_amount` DECIMAL(12,2) NOT NULL,
    `status` ENUM('pending_society_advisor','pending_finance','pending_student_affairs','approved','rejected') NOT NULL DEFAULT 'pending_society_advisor',
    `status_timestamp` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `clearance_request_id` VARCHAR(64) NULL,
    `clearance_request_timestamp` DATETIME NULL,
    `clearance_decision` VARCHAR(32) NULL,
    `clearance_response_timestamp` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_proposals_request_id` (`request_id`),
    KEY `idx_event_proposals_society_status` (`society_account_id`,`status`,`id`),
    CONSTRAINT `fk_event_proposals_society` FOREIGN KEY (`society_account_id`)
        REFERENCES `society_accounts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_event_proposals_amount` CHECK (`requested_amount` > 0.00),
    CONSTRAINT `chk_event_proposals_attendance` CHECK (`expected_attendance` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `event_proposal_approvals` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `event_proposal_id` BIGINT UNSIGNED NOT NULL,
    `step` ENUM('society_advisor','finance','student_affairs') NOT NULL,
    `decision` ENUM('approved','rejected') NOT NULL,
    `actor_user_id` BIGINT UNSIGNED NOT NULL,
    `actor_role` VARCHAR(40) NOT NULL,
    `remarks` VARCHAR(1000) NULL,
    `decided_at` DATETIME NOT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_proposal_approval_step` (`event_proposal_id`,`step`),
    CONSTRAINT `fk_event_proposal_approvals_proposal` FOREIGN KEY (`event_proposal_id`)
        REFERENCES `event_proposals` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
