-- ============================================================================
-- TARHub Module 5: Budget, Sponsorship & Financial Claim Management
-- Database Schema for MySQL Community Server 8.4.9 (InnoDB / utf8mb4)
-- Author: Lee Kai Sheng
-- Note: External Module 1/2/4 identifiers are stored strictly as unsigned
--       reference IDs without cross-module foreign key constraints.
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Society Treasury Accounts (One account per society per academic term)
--    Actual balances and bank/petty cash splits are derived from
--    opening_balance + treasury_transactions (no mutable balance column).
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `society_accounts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `external_society_id` BIGINT UNSIGNED NOT NULL COMMENT 'External Society ID from Module 1',
    `society_code` VARCHAR(30) NOT NULL,
    `society_name` VARCHAR(150) NOT NULL,
    `academic_term` VARCHAR(60) NOT NULL,
    `opening_balance` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `semester_pool_cap` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `status` ENUM('active','closed') NOT NULL DEFAULT 'active',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_society_accounts_ext_term` (`external_society_id`, `academic_term`),
    UNIQUE KEY `uq_society_accounts_code_term` (`society_code`, `academic_term`),
    CONSTRAINT `chk_society_accounts_nonneg` CHECK (`opening_balance` >= 0.00 AND `semester_pool_cap` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Event Budget Allocations (Approved ceiling per event)
--    Committed/approved spend and remaining budget are calculated from
--    expense_claims + direct vendor transactions inside InnoDB transactions.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `event_budgets` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `society_account_id` BIGINT UNSIGNED NOT NULL,
    `external_event_id` BIGINT UNSIGNED NOT NULL COMMENT 'External Event ID from Module 2',
    `budget_code` VARCHAR(30) NOT NULL,
    `approval_ref` VARCHAR(80) NOT NULL,
    `event_title_snapshot` VARCHAR(180) NOT NULL,
    `event_date_snapshot` DATE NULL,
    `venue_snapshot` VARCHAR(150) NULL,
    `coordinator_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External User ID from Module 1/2',
    `coordinator_name_snapshot` VARCHAR(120) NOT NULL,
    `allocated_amount` DECIMAL(12,2) NOT NULL,
    `rationale` TEXT NULL,
    `allocation_status` ENUM('active','near_limit','completed','cancelled') NOT NULL DEFAULT 'active',
    `approved_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External Treasurer/Approver ID from Module 1',
    `approved_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_event_budgets_code` (`budget_code`),
    UNIQUE KEY `uq_event_budgets_society_event` (`society_account_id`, `external_event_id`),
    KEY `idx_event_budgets_status` (`society_account_id`, `allocation_status`),
    KEY `idx_event_budgets_ext_event` (`external_event_id`),
    CONSTRAINT `fk_event_budgets_society` FOREIGN KEY (`society_account_id`)
        REFERENCES `society_accounts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_event_budgets_alloc` CHECK (`allocated_amount` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Budget Line Items (Category sub-allocations within an Event Budget)
--    Transactional invariant enforced in application layer:
--    SUM(budget_line_items.allocated_amount) <= event_budgets.allocated_amount
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `budget_line_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `event_budget_id` BIGINT UNSIGNED NOT NULL,
    `category_name` VARCHAR(100) NOT NULL,
    `allocated_amount` DECIMAL(12,2) NOT NULL,
    `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_budget_line_items_cat` (`event_budget_id`, `category_name`),
    KEY `idx_budget_line_items_sort` (`event_budget_id`, `sort_order`),
    CONSTRAINT `fk_budget_line_items_budget` FOREIGN KEY (`event_budget_id`)
        REFERENCES `event_budgets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_budget_line_items_alloc` CHECK (`allocated_amount` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Sponsorship Tracking (Cash & In-Kind partners + AES-256-GCM encryption)
--    Cash installments received are recorded in treasury_transactions.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `sponsorships` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `society_account_id` BIGINT UNSIGNED NOT NULL,
    `event_budget_id` BIGINT UNSIGNED NULL,
    `sponsor_code` VARCHAR(30) NOT NULL,
    `organization_name` VARCHAR(150) NOT NULL,
    `tier` ENUM('platinum','gold','silver','community') NOT NULL,
    `contribution_type` ENUM('cash','in_kind') NOT NULL DEFAULT 'cash',
    `mou_reference` VARCHAR(80) NULL,
    `pledged_amount` DECIMAL(12,2) NOT NULL,
    `in_kind_fulfilled_amount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `payment_status` ENUM('pledged','partial','paid','in_kind_fulfilled','cancelled') NOT NULL DEFAULT 'pledged',
    `due_date` DATE NULL,
    `liaison_name` VARCHAR(120) NULL,
    `liaison_email_masked` VARCHAR(120) NULL,
    `bank_name` VARCHAR(80) NULL,
    `bank_account_masked` VARCHAR(32) NULL,
    `sensitive_payload_ciphertext` VARBINARY(1024) NULL COMMENT 'AES-256-GCM encrypted sponsor banking/contact details',
    `sensitive_payload_iv` VARBINARY(16) NULL COMMENT '12-byte random GCM nonce',
    `sensitive_payload_tag` VARBINARY(16) NULL COMMENT '16-byte GCM auth tag',
    `key_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `deliverables_notes` TEXT NULL,
    `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External User ID from Module 1',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_sponsorships_code` (`sponsor_code`),
    UNIQUE KEY `uq_sponsorships_mou` (`mou_reference`),
    KEY `idx_sponsorships_filter` (`society_account_id`, `payment_status`, `tier`),
    KEY `idx_sponsorships_event` (`event_budget_id`),
    CONSTRAINT `fk_sponsorships_society` FOREIGN KEY (`society_account_id`)
        REFERENCES `society_accounts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_sponsorships_budget` FOREIGN KEY (`event_budget_id`)
        REFERENCES `event_budgets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_sponsorships_amounts` CHECK (`pledged_amount` > 0.00 AND `in_kind_fulfilled_amount` >= 0.00),
    CONSTRAINT `chk_sponsorships_gcm_tuple` CHECK (
        (`sensitive_payload_ciphertext` IS NULL AND `sensitive_payload_iv` IS NULL AND `sensitive_payload_tag` IS NULL)
        OR (
            `sensitive_payload_ciphertext` IS NOT NULL
            AND OCTET_LENGTH(`sensitive_payload_ciphertext`) > 0
            AND `sensitive_payload_iv` IS NOT NULL
            AND OCTET_LENGTH(`sensitive_payload_iv`) = 12
            AND `sensitive_payload_tag` IS NOT NULL
            AND OCTET_LENGTH(`sensitive_payload_tag`) = 16
        )
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 5. Post-Event Expense Claims (Supports State Pattern + Threat 2 AES-256-GCM)
--    Committed spend = status IN ('approved','reimbursed')
--    Actual cash outflow = status = 'reimbursed' + treasury_transactions row
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `expense_claims` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `claim_code` VARCHAR(30) NOT NULL,
    `event_budget_id` BIGINT UNSIGNED NOT NULL,
    `budget_line_item_id` BIGINT UNSIGNED NULL,
    `claimant_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External User ID from Module 1',
    `claimant_name_snapshot` VARCHAR(120) NOT NULL,
    `claimant_student_id_snapshot` VARCHAR(30) NULL,
    `title` VARCHAR(180) NOT NULL,
    `category_label` VARCHAR(100) NOT NULL,
    `amount` DECIMAL(12,2) NOT NULL,
    `status` ENUM('submitted','amendment_requested','approved','rejected','reimbursed') NOT NULL DEFAULT 'submitted',
    `category_overrun_warning` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 if claim exceeds category line cap while within overall event budget',
    `payout_bank_name` VARCHAR(80) NULL,
    `payout_account_masked` VARCHAR(32) NULL,
    `payout_account_ciphertext` VARBINARY(512) NULL COMMENT 'AES-256-GCM encrypted reimbursement account number',
    `payout_account_iv` VARBINARY(16) NULL COMMENT '12-byte random GCM nonce',
    `payout_account_tag` VARBINARY(16) NULL COMMENT '16-byte GCM auth tag',
    `key_version` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
    `claimant_note` TEXT NULL,
    `treasurer_remarks` TEXT NULL,
    `reviewer_user_id` BIGINT UNSIGNED NULL COMMENT 'External Treasurer User ID from Module 1',
    `submitted_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `reviewed_at` DATETIME NULL,
    `reimbursed_at` DATETIME NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_expense_claims_code` (`claim_code`),
    KEY `idx_expense_claims_queue` (`status`, `submitted_at`),
    KEY `idx_expense_claims_budget_status` (`event_budget_id`, `status`),
    KEY `idx_expense_claims_line_status` (`budget_line_item_id`, `status`),
    KEY `idx_expense_claims_claimant` (`claimant_user_id`, `status`),
    CONSTRAINT `fk_expense_claims_budget` FOREIGN KEY (`event_budget_id`)
        REFERENCES `event_budgets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_expense_claims_line` FOREIGN KEY (`budget_line_item_id`)
        REFERENCES `budget_line_items` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_expense_claims_amount` CHECK (`amount` > 0.00),
    CONSTRAINT `chk_expense_claims_not_self_reviewed` CHECK (`reviewer_user_id` IS NULL OR `reviewer_user_id` <> `claimant_user_id`),
    CONSTRAINT `chk_expense_claims_gcm_tuple` CHECK (
        (`payout_account_ciphertext` IS NULL AND `payout_account_iv` IS NULL AND `payout_account_tag` IS NULL)
        OR (
            `payout_account_ciphertext` IS NOT NULL
            AND OCTET_LENGTH(`payout_account_ciphertext`) > 0
            AND `payout_account_iv` IS NOT NULL
            AND OCTET_LENGTH(`payout_account_iv`) = 12
            AND `payout_account_tag` IS NOT NULL
            AND OCTET_LENGTH(`payout_account_tag`) = 16
        )
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 6. Claim Receipt Attachments (Threat 1: Magic-byte verified non-webroot refs)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `claim_receipts` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `expense_claim_id` BIGINT UNSIGNED NOT NULL,
    `stored_filename` VARCHAR(80) NULL COMMENT 'Cryptographically randomized filename in storage/receipts/; NULL for metadata-only demo placeholders',
    `original_filename` VARCHAR(255) NOT NULL COMMENT 'Sanitized display label only; never used in storage path',
    `mime_type` VARCHAR(64) NOT NULL,
    `file_size_bytes` INT UNSIGNED NOT NULL,
    `sha256_checksum` CHAR(64) NOT NULL,
    `merchant_name` VARCHAR(150) NULL,
    `invoice_number` VARCHAR(80) NULL,
    `invoice_date` DATE NULL,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `is_demo_placeholder` TINYINT(1) NOT NULL DEFAULT 0 COMMENT '1 = metadata-only demo placeholder without physical file on disk',
    `uploaded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External User ID from Module 1',
    `uploaded_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_claim_receipts_stored_name` (`stored_filename`),
    KEY `idx_claim_receipts_claim_active` (`expense_claim_id`, `is_active`),
    CONSTRAINT `fk_claim_receipts_claim` FOREIGN KEY (`expense_claim_id`)
        REFERENCES `expense_claims` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `chk_claim_receipts_size` CHECK (`file_size_bytes` > 0 AND `file_size_bytes` <= 5242880),
    CONSTRAINT `chk_claim_receipts_mime` CHECK (`mime_type` IN ('application/pdf','image/jpeg','image/png')),
    CONSTRAINT `chk_claim_receipts_demo_flag` CHECK (`is_demo_placeholder` IN (0, 1)),
    CONSTRAINT `chk_claim_receipts_storage_ref` CHECK (
        (`is_demo_placeholder` = 1 AND `stored_filename` IS NULL)
        OR (`is_demo_placeholder` = 0 AND `stored_filename` IS NOT NULL AND CHAR_LENGTH(`stored_filename`) > 0)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 7. Claim Status History (Immutable State Pattern transition audit log)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `claim_status_history` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `expense_claim_id` BIGINT UNSIGNED NOT NULL,
    `from_status` ENUM('submitted','amendment_requested','approved','rejected','reimbursed') NULL,
    `to_status` ENUM('submitted','amendment_requested','approved','rejected','reimbursed') NOT NULL,
    `changed_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External User ID from Module 1',
    `actor_role` VARCHAR(40) NOT NULL,
    `remarks` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    KEY `idx_claim_status_history_claim` (`expense_claim_id`, `created_at`),
    CONSTRAINT `fk_claim_status_history_claim` FOREIGN KEY (`expense_claim_id`)
        REFERENCES `expense_claims` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 8. Treasury Transactions (Unified actual cash inflow/outflow ledger)
--    Drives Dashboard balance/cashflow & Reconciliation actual revenue/spend.
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `treasury_transactions` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `society_account_id` BIGINT UNSIGNED NOT NULL,
    `event_budget_id` BIGINT UNSIGNED NULL,
    `sponsorship_id` BIGINT UNSIGNED NULL,
    `expense_claim_id` BIGINT UNSIGNED NULL,
    `direction` ENUM('inflow','outflow') NOT NULL,
    `source_type` ENUM('sponsorship_cash','ticket_revenue','university_grant','claim_reimbursement','direct_vendor_expense','adjustment') NOT NULL,
    `payment_channel` ENUM('bank','petty_cash') NOT NULL DEFAULT 'bank',
    `amount` DECIMAL(12,2) NOT NULL,
    `description` VARCHAR(255) NOT NULL,
    `external_reference` VARCHAR(120) NULL,
    `occurred_at` DATETIME NOT NULL,
    `recorded_by_user_id` BIGINT UNSIGNED NOT NULL COMMENT 'External User ID from Module 1',
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_treasury_tx_claim_once` (`expense_claim_id`),
    KEY `idx_treasury_tx_cashflow` (`society_account_id`, `direction`, `occurred_at`),
    KEY `idx_treasury_tx_channel` (`society_account_id`, `payment_channel`, `direction`),
    KEY `idx_treasury_tx_recon` (`event_budget_id`, `direction`, `source_type`),
    KEY `idx_treasury_tx_sponsor` (`sponsorship_id`),
    CONSTRAINT `fk_treasury_tx_society` FOREIGN KEY (`society_account_id`)
        REFERENCES `society_accounts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_treasury_tx_budget` FOREIGN KEY (`event_budget_id`)
        REFERENCES `event_budgets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_treasury_tx_sponsor` FOREIGN KEY (`sponsorship_id`)
        REFERENCES `sponsorships` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `fk_treasury_tx_claim` FOREIGN KEY (`expense_claim_id`)
        REFERENCES `expense_claims` (`id`) ON DELETE RESTRICT ON UPDATE RESTRICT,
    CONSTRAINT `chk_treasury_tx_amount` CHECK (`amount` > 0.00),
    CONSTRAINT `chk_treasury_tx_direction_source` CHECK (
        (`direction` = 'inflow' AND `source_type` IN ('sponsorship_cash','ticket_revenue','university_grant','adjustment'))
        OR (`direction` = 'outflow' AND `source_type` IN ('claim_reimbursement','direct_vendor_expense','adjustment'))
    ),
    CONSTRAINT `chk_treasury_tx_claim_link` CHECK (
        (`source_type` = 'claim_reimbursement' AND `expense_claim_id` IS NOT NULL)
        OR (`source_type` <> 'claim_reimbursement' AND `expense_claim_id` IS NULL)
    ),
    CONSTRAINT `chk_treasury_tx_sponsor_link` CHECK (
        (`source_type` = 'sponsorship_cash' AND `sponsorship_id` IS NOT NULL)
        OR (`source_type` <> 'sponsorship_cash' AND `sponsorship_id` IS NULL)
    )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 9. Reconciliation Sign-Offs (Endorsement workflow metadata; P&L calculated live)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `reconciliation_signoffs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `society_account_id` BIGINT UNSIGNED NOT NULL,
    `event_budget_id` BIGINT UNSIGNED NULL COMMENT 'NULL indicates consolidated semester reconciliation',
    `report_ref` VARCHAR(40) NOT NULL,
    `audit_status` ENUM('draft','treasurer_signed','president_verified','advisor_endorsed') NOT NULL DEFAULT 'draft',
    `treasurer_user_id` BIGINT UNSIGNED NULL,
    `treasurer_name_snapshot` VARCHAR(120) NULL,
    `treasurer_signed_at` DATETIME NULL,
    `president_user_id` BIGINT UNSIGNED NULL,
    `president_name_snapshot` VARCHAR(120) NULL,
    `president_signed_at` DATETIME NULL,
    `advisor_user_id` BIGINT UNSIGNED NULL,
    `advisor_name_snapshot` VARCHAR(120) NULL,
    `advisor_signed_at` DATETIME NULL,
    `notes` TEXT NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_recon_signoffs_ref` (`report_ref`),
    KEY `idx_recon_signoffs_scope` (`society_account_id`, `event_budget_id`, `audit_status`),
    CONSTRAINT `fk_recon_signoffs_society` FOREIGN KEY (`society_account_id`)
        REFERENCES `society_accounts` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE,
    CONSTRAINT `fk_recon_signoffs_budget` FOREIGN KEY (`event_budget_id`)
        REFERENCES `event_budgets` (`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 10. Financial Clearance API Logs (Audit trail for Module 2 requests)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `clearance_api_logs` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `request_id` VARCHAR(64) NOT NULL,
    `request_timestamp` DATETIME NOT NULL,
    `society_account_id` BIGINT UNSIGNED NULL,
    `external_society_id` BIGINT UNSIGNED NOT NULL,
    `external_event_id` BIGINT UNSIGNED NULL,
    `requested_amount` DECIMAL(12,2) NOT NULL,
    `available_balance_snapshot` DECIMAL(12,2) NULL,
    `decision_status` ENUM('approved','insufficient_funds','invalid_request','society_not_found','error') NOT NULL,
    `response_status` VARCHAR(30) NOT NULL,
    `response_timestamp` DATETIME NOT NULL,
    `caller_module` VARCHAR(40) NOT NULL DEFAULT 'module2',
    `remarks` VARCHAR(255) NULL,
    `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_clearance_api_request_id` (`request_id`),
    KEY `idx_clearance_api_society_time` (`external_society_id`, `request_timestamp`),
    KEY `idx_clearance_api_event` (`external_event_id`),
    CONSTRAINT `fk_clearance_api_society` FOREIGN KEY (`society_account_id`)
        REFERENCES `society_accounts` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `chk_clearance_api_amount` CHECK (`requested_amount` >= 0.00)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 11. Module 2 Event Proposals and sequential approval audit
-- ----------------------------------------------------------------------------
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
