-- ============================================================================
-- TARHub Module 5: Development Demonstration Seed Data (SAMPLE DATA ONLY)
-- Author: Lee Kai Sheng
-- IMPORTANT:
--   - All rows below are clearly marked SAMPLE/DEMO records for local testing.
--   - Do NOT treat as live production records.
--   - Intentionally omits ticket_revenue rows (pending Module 4/group API
--     confirmation) and clearance_api_logs rows (pending Module 2 integration).
--   - Sensitive banking fields store masked labels only in public seed; real
--     AES-256-GCM encryption is applied by the application layer.
-- ============================================================================

SET NAMES utf8mb4;

-- ----------------------------------------------------------------------------
-- 1. Sample Society Account (ID = 1)
-- ----------------------------------------------------------------------------
INSERT INTO `society_accounts` (
    `id`, `external_society_id`, `society_code`, `society_name`, `academic_term`,
    `opening_balance`, `semester_pool_cap`, `status`
) VALUES (
    1, 101, 'CSS', 'Computer Science Society [SAMPLE]', 'FY 2026/2027 · Semester 2',
    12000.00, 22000.00, 'active'
);

-- ----------------------------------------------------------------------------
-- 2. Sample Approved Event Budgets (Total allocated = RM 18,500.00 <= RM 22,000.00)
-- ----------------------------------------------------------------------------
INSERT INTO `event_budgets` (
    `id`, `society_account_id`, `external_event_id`, `budget_code`, `approval_ref`,
    `event_title_snapshot`, `event_date_snapshot`, `venue_snapshot`,
    `coordinator_user_id`, `coordinator_name_snapshot`,
    `allocated_amount`, `rationale`, `allocation_status`,
    `approved_by_user_id`, `approved_at`
) VALUES
(1, 1, 2001, 'BUD-2026-011', 'DSA-DEMO-011', 'TARUMT TechFest 2026 [SAMPLE]', '2026-11-14', 'Dewan Tunku Abdul Rahman (DTAR)', 502, 'Ahmad Danial [SAMPLE]', 6500.00, 'Sample flagship annual tech showcase allocation.', 'active', 501, '2026-10-05 10:00:00'),
(2, 1, 2002, 'BUD-2026-014', 'DSA-DEMO-014', 'Annual Coding Hackathon [SAMPLE]', '2026-11-28', 'Block K Auditorium', 503, 'Chong Wei Xuan [SAMPLE]', 5200.00, 'Sample 24-hour coding hackathon allocation.', 'active', 501, '2026-10-12 14:30:00'),
(3, 1, 2003, 'BUD-2026-019', 'COM-DEMO-019', 'AI & FinTech Career Night [SAMPLE]', '2026-12-05', 'Bangunan Tun Tan Siew Sin', 504, 'Priya Darshini [SAMPLE]', 3800.00, 'Sample alumni panel & networking session.', 'active', 501, '2026-10-25 09:15:00'),
(4, 1, 2004, 'BUD-2026-005', 'ADV-DEMO-005', 'Freshers Orientation Camp [SAMPLE]', '2026-10-18', 'Main Campus & Sports Complex', 505, 'Siti Nurhaliza [SAMPLE]', 3000.00, 'Sample semester orientation camp allocation.', 'completed', 501, '2026-09-20 11:00:00');

-- ----------------------------------------------------------------------------
-- 3. Sample Budget Line Items (SUM per event == event_budgets.allocated_amount)
-- ----------------------------------------------------------------------------
INSERT INTO `budget_line_items` (`id`, `event_budget_id`, `category_name`, `allocated_amount`, `sort_order`) VALUES
-- TechFest (Total: 6,500.00)
(1, 1, 'Venue Setup, Stage & AV Equipment', 2400.00, 1),
(2, 1, 'Catering & Refreshments', 1800.00, 2),
(3, 1, 'Prizes, Trophies & E-Certificates', 1300.00, 3),
(4, 1, 'Publicity & Printing', 1000.00, 4),
-- Hackathon (Total: 5,200.00)
(5, 2, 'Cash Prizes & Sponsor Swag Kits', 2500.00, 1),
(6, 2, '24-Hour Participant Meals & Coffee', 1700.00, 2),
(7, 2, 'Venue & AV Equipment', 600.00, 3),
(8, 2, 'Signage & Registration Supplies', 400.00, 4),
-- Career Night (Total: 3,800.00)
(9, 3, 'Speaker Tokens & Honorarium', 1200.00, 1),
(10, 3, 'Networking Dinner & Hi-Tea', 1500.00, 2),
(11, 3, 'Booth Backdrop & Name Badges', 700.00, 3),
(12, 3, 'Contingency Buffer', 400.00, 4),
-- Orientation Camp (Total: 3,000.00)
(13, 4, 'Group T-Shirts & Welcome Packs', 1400.00, 1),
(14, 4, 'Lunch Packs & Hydration Stations', 1000.00, 2),
(15, 4, 'Welfare & Props', 600.00, 3);

-- ----------------------------------------------------------------------------
-- 4. Sample Sponsorships (Masked display placeholders only; no real secrets)
-- ----------------------------------------------------------------------------
INSERT INTO `sponsorships` (
    `id`, `society_account_id`, `event_budget_id`, `sponsor_code`, `organization_name`,
    `tier`, `contribution_type`, `mou_reference`, `pledged_amount`, `in_kind_fulfilled_amount`,
    `payment_status`, `due_date`, `liaison_name`, `liaison_email_masked`,
    `bank_name`, `bank_account_masked`, `deliverables_notes`, `recorded_by_user_id`
) VALUES
(1, 1, 1, 'SPN-2026-011', 'NexaTech Cloud Sdn. Bhd. [SAMPLE]', 'platinum', 'cash', 'MOU-DEMO-088', 6000.00, 0.00, 'paid', '2026-10-18', 'Jason Lim [SAMPLE]', 'j***@nexatech.example.my', 'Maybank', '**** 1102', '[SAMPLE] Keynote slot & DTAR booths.', 501),
(2, 1, 3, 'SPN-2026-015', 'FinPulse Digital Malaysia [SAMPLE]', 'gold', 'cash', 'MOU-DEMO-091', 4500.00, 0.00, 'partial', '2026-12-12', 'Nurul Aina [SAMPLE]', 'a***@finpulse.example.my', 'CIMB Bank', '**** 2290', '[SAMPLE] Tranche 1 received; Tranche 2 post-event.', 501),
(3, 1, 1, 'SPN-2026-016', 'Karya Print & Merchandise [SAMPLE]', 'community', 'in_kind', 'MOU-DEMO-094', 2300.00, 2300.00, 'in_kind_fulfilled', '2026-11-10', 'En. Hafizuddin [SAMPLE]', 'o***@karyaprint.example.my', NULL, NULL, '[SAMPLE] In-kind 300 lanyards & 6 buntings.', 501),
(4, 1, 2, 'SPN-2026-018', 'ByteCraft Solutions Bhd. [SAMPLE]', 'silver', 'cash', 'MOU-DEMO-102', 2200.00, 0.00, 'paid', '2026-11-21', 'Chloe Tan [SAMPLE]', 'c***@bytecraft.example.my', 'Public Bank', '**** 3341', '[SAMPLE] Hackathon prize pool sponsor.', 501),
(5, 1, 2, 'SPN-2026-019', 'Velox Broadband Campus [SAMPLE]', 'silver', 'cash', 'MOU-DEMO-109', 1500.00, 0.00, 'pledged', '2026-12-08', 'Arvind Nair [SAMPLE]', 'a***@velox.example.my', NULL, NULL, '[SAMPLE] Invoiced; awaiting corporate payment run.', 501);

-- ----------------------------------------------------------------------------
-- 5. Sample Expense Claims (Covers all 5 State Pattern statuses)
--    All reviewer_user_id values differ from claimant_user_id.
-- ----------------------------------------------------------------------------
INSERT INTO `expense_claims` (
    `id`, `claim_code`, `event_budget_id`, `budget_line_item_id`,
    `claimant_user_id`, `claimant_name_snapshot`, `claimant_student_id_snapshot`,
    `title`, `category_label`, `amount`, `status`, `category_overrun_warning`,
    `payout_bank_name`, `payout_account_masked`,
    `claimant_note`, `treasurer_remarks`, `reviewer_user_id`,
    `submitted_at`, `reviewed_at`, `reimbursed_at`
) VALUES
(1, 'CLM-2026-042', 1, 2, 502, 'Ahmad Danial [SAMPLE]', '24WMR08142', 'TechFest VIP & Committee Catering Deposit [SAMPLE]', 'Catering & Refreshments', 680.00, 'submitted', 0, 'Maybank', '**** 4821', '[SAMPLE] 50% deposit for DTAR VIP lounge catering.', NULL, NULL, '2026-11-29 14:15:00', NULL, NULL),
(2, 'CLM-2026-041', 2, 7, 503, 'Chong Wei Xuan [SAMPLE]', '23WMR11094', 'Hackathon Sound & HDMI Extension Cables [SAMPLE]', 'Venue & AV Equipment', 318.50, 'submitted', 0, 'CIMB Bank', '**** 7730', '[SAMPLE] Urgent stage projector cables.', NULL, NULL, '2026-11-27 18:40:00', NULL, NULL),
(3, 'CLM-2026-037', 1, 4, 506, 'Lim Jia Hao [SAMPLE]', '25WMR02910', 'Emergency Banner Print & Dispatch [SAMPLE]', 'Publicity & Printing', 922.00, 'amendment_requested', 0, 'Hong Leong', '**** 6612', '[SAMPLE] Rush stage backdrop tarpaulin.', '[SAMPLE] Please upload an itemized PDF tax invoice with supplier stamp.', 501, '2026-11-22 16:50:00', '2026-11-23 10:15:00', NULL),
(4, 'CLM-2026-039', 3, 9, 504, 'Priya Darshini [SAMPLE]', '24WMR05319', 'Career Night Speaker Appreciation Tokens [SAMPLE]', 'Speaker Tokens & Honorarium', 420.00, 'approved', 0, 'Public Bank', '**** 1904', '[SAMPLE] 3 engraved plaques for alumni speakers.', '[SAMPLE] Verified against speaker list; queued for bank payout.', 501, '2026-11-25 11:05:00', '2026-11-26 09:30:00', NULL),
(5, 'CLM-2026-034', 4, 15, 505, 'Siti Nurhaliza [SAMPLE]', '24WMR06411', 'Orientation First-Aid & Props [SAMPLE]', 'Welfare & Props', 185.00, 'reimbursed', 0, 'Bank Islam', '**** 3305', '[SAMPLE] First-aid bandages & ice-breaking stationery.', '[SAMPLE] Reimbursed via DuitNow sample batch.', 501, '2026-10-19 09:20:00', '2026-10-20 15:00:00', '2026-10-21 11:45:00'),
(6, 'CLM-2026-031', 4, 14, 507, 'Tan Kevin [SAMPLE]', '24WMR07710', 'Unapproved Personal Grab Ride [SAMPLE]', 'Lunch Packs & Hydration Stations', 48.00, 'rejected', 0, 'RHB Bank', '**** 9018', '[SAMPLE] Late-night transport receipt.', '[SAMPLE] Outside approved event budget transport policy.', 501, '2026-10-18 22:10:00', '2026-10-20 14:20:00', NULL);

-- ----------------------------------------------------------------------------
-- 6. Sample Receipt Metadata (Metadata-only demo placeholders; NO files on disk)
--    is_demo_placeholder = 1 and stored_filename = NULL ensure the future UI/API
--    never attempts to stream missing physical files from storage/receipts/.
-- ----------------------------------------------------------------------------
INSERT INTO `claim_receipts` (
    `id`, `expense_claim_id`, `stored_filename`, `original_filename`,
    `mime_type`, `file_size_bytes`, `sha256_checksum`,
    `merchant_name`, `invoice_number`, `invoice_date`, `is_active`, `is_demo_placeholder`, `uploaded_by_user_id`
) VALUES
(1, 1, NULL, 'inv_serimelati_catering_042.pdf', 'application/pdf', 430080, '0000000000000000000000000000000000000000000000000000000000000042', 'Seri Melati Campus Catering [SAMPLE]', 'INV-SM-2026-8841', '2026-11-28', 1, 1, 502),
(2, 2, NULL, 'receipt_plaza_lowyat_tech.jpg', 'image/jpeg', 706560, '0000000000000000000000000000000000000000000000000000000000000041', 'Lowyat Pro Audio Enterprise [SAMPLE]', 'CS-992041', '2026-11-26', 1, 1, 503),
(3, 3, NULL, 'blur_screenshot_courier_037.png', 'image/png', 189440, '0000000000000000000000000000000000000000000000000000000000000037', 'Express Print & Dispatch [SAMPLE]', 'UNVERIFIED-IMG', '2026-11-21', 1, 1, 506),
(4, 4, NULL, 'tarumt_coop_gift_receipt.pdf', 'application/pdf', 317440, '0000000000000000000000000000000000000000000000000000000000000039', 'TARUMT Souvenir & Book Centre [SAMPLE]', 'TR-2026-3109', '2026-11-24', 1, 1, 504),
(5, 5, NULL, 'watson_mrdiy_bundle_034.pdf', 'application/pdf', 522240, '0000000000000000000000000000000000000000000000000000000000000034', 'MR.DIY & Caring Setapak [SAMPLE]', 'MRD-88412', '2026-10-18', 1, 1, 505),
(6, 6, NULL, 'grab_receipt_031.jpg', 'image/jpeg', 142000, '0000000000000000000000000000000000000000000000000000000000000031', 'Grab Malaysia [SAMPLE]', 'GRB-31002', '2026-10-18', 1, 1, 507);

-- ----------------------------------------------------------------------------
-- 7. Sample Claim Status History (State Pattern Transition Trail)
-- ----------------------------------------------------------------------------
INSERT INTO `claim_status_history` (
    `expense_claim_id`, `from_status`, `to_status`, `changed_by_user_id`, `actor_role`, `remarks`, `created_at`
) VALUES
(1, NULL, 'submitted', 502, 'committee', '[SAMPLE] Claim submitted.', '2026-11-29 14:15:00'),
(2, NULL, 'submitted', 503, 'committee', '[SAMPLE] Claim submitted.', '2026-11-27 18:40:00'),
(3, NULL, 'submitted', 506, 'committee', '[SAMPLE] Claim submitted.', '2026-11-22 16:50:00'),
(3, 'submitted', 'amendment_requested', 501, 'treasurer', '[SAMPLE] Requested itemized PDF tax invoice.', '2026-11-23 10:15:00'),
(4, NULL, 'submitted', 504, 'committee', '[SAMPLE] Claim submitted.', '2026-11-25 11:05:00'),
(4, 'submitted', 'approved', 501, 'treasurer', '[SAMPLE] Approved for bank reimbursement.', '2026-11-26 09:30:00'),
(5, NULL, 'submitted', 505, 'committee', '[SAMPLE] Claim submitted.', '2026-10-19 09:20:00'),
(5, 'submitted', 'approved', 501, 'treasurer', '[SAMPLE] Receipts verified.', '2026-10-20 15:00:00'),
(5, 'approved', 'reimbursed', 501, 'treasurer', '[SAMPLE] Paid via DuitNow batch.', '2026-10-21 11:45:00'),
(6, NULL, 'submitted', 507, 'committee', '[SAMPLE] Claim submitted.', '2026-10-18 22:10:00'),
(6, 'submitted', 'rejected', 501, 'treasurer', '[SAMPLE] Transport claim not covered under event policy.', '2026-10-20 14:20:00');

-- ----------------------------------------------------------------------------
-- 8. Sample Treasury Transactions (Cash inflows & settled outflows ONLY)
--    Notice: NO ticket_revenue rows seeded (Module 4 API contract unresolved).
--            CLM-2026-039 (approved, not reimbursed yet) has NO outflow row.
-- ----------------------------------------------------------------------------
INSERT INTO `treasury_transactions` (
    `society_account_id`, `event_budget_id`, `sponsorship_id`, `expense_claim_id`,
    `direction`, `source_type`, `payment_channel`, `amount`,
    `description`, `external_reference`, `occurred_at`, `recorded_by_user_id`
) VALUES
(1, 1, 1, NULL, 'inflow', 'sponsorship_cash', 'bank', 6000.00, '[SAMPLE] NexaTech Platinum sponsorship cash receipt', 'TX-SPN-011', '2026-10-18 11:00:00', 501),
(1, 3, 2, NULL, 'inflow', 'sponsorship_cash', 'bank', 2500.00, '[SAMPLE] FinPulse Gold sponsorship Tranche 1 receipt', 'TX-SPN-015', '2026-11-02 15:20:00', 501),
(1, 2, 4, NULL, 'inflow', 'sponsorship_cash', 'bank', 2200.00, '[SAMPLE] ByteCraft Silver sponsorship cash receipt', 'TX-SPN-018', '2026-11-21 16:05:00', 501),
(1, 4, NULL, NULL, 'inflow', 'university_grant', 'bank', 1500.00, '[SAMPLE] TARUMT DSA orientation seed grant', 'DSA-GRT-005', '2026-10-01 09:00:00', 501),
(1, 1, NULL, NULL, 'outflow', 'direct_vendor_expense', 'bank', 1950.00, '[SAMPLE] DTAR stage & AV vendor direct invoice', 'VND-DTAR-011', '2026-11-10 14:00:00', 501),
(1, 2, NULL, NULL, 'outflow', 'direct_vendor_expense', 'bank', 2500.00, '[SAMPLE] Hackathon grand prize pool disbursement', 'VND-HACK-014', '2026-11-29 17:30:00', 501),
(1, 4, NULL, 5, 'outflow', 'claim_reimbursement', 'bank', 185.00, '[SAMPLE] Reimbursement for CLM-2026-034 (First-Aid & Props)', 'DN261021-8841', '2026-10-21 11:45:00', 501);

-- ----------------------------------------------------------------------------
-- 9. Sample Reconciliation Sign-Off (Endorsement status only; P&L computed live)
-- ----------------------------------------------------------------------------
INSERT INTO `reconciliation_signoffs` (
    `society_account_id`, `event_budget_id`, `report_ref`, `audit_status`,
    `treasurer_user_id`, `treasurer_name_snapshot`, `treasurer_signed_at`,
    `notes`
) VALUES (
    1, NULL, 'FIN-CSS-2026-R02', 'treasurer_signed',
    501, 'Tan Mei Ling [SAMPLE]', '2026-12-01 18:00:00',
    '[SAMPLE] Consolidated semester statement draft pending President & Staff Advisor sign-off.'
);

-- ----------------------------------------------------------------------------
-- 10. Module 4 Sample Approved Events, Registrations & Attendance
--     These event IDs represent records returned by Module 2/3 APIs.
-- ----------------------------------------------------------------------------
INSERT INTO `module4_events` (
    `id`, `external_event_id`, `request_id`, `title`, `description`,
    `venue_id`, `venue_name`, `venue_capacity`, `starts_at`, `ends_at`,
    `organizer_user_id`, `organizer_name`, `organizer_email`,
    `registration_open_at`, `registration_close_at`, `ticket_price`,
    `points_awarded`, `status`
) VALUES
(1, 2001, 'EVT-REQ-2026-011', 'TARUMT TechFest 2026 [SAMPLE]',
 'A student technology showcase featuring project demonstrations and workshops.',
 'VENUE-DTAR-01', 'Dewan Tunku Abdul Rahman (DTAR)', 800,
 '2026-11-14 09:00:00', '2026-11-14 17:00:00', 502, 'Ahmad Danial [SAMPLE]', 'ahmad@example.test',
 '2026-10-01 09:00:00', '2026-11-13 23:59:59', 5.00, 10, 'completed'),
(2, 2002, 'EVT-REQ-2026-014', 'Annual Coding Hackathon [SAMPLE]',
 'A 24-hour team coding challenge for TAR UMT students.',
 'VENUE-BLOCK-K-AUD', 'Block K Auditorium', 300,
 '2026-11-28 09:00:00', '2026-11-29 17:00:00', 503, 'Chong Wei Xuan [SAMPLE]', 'chong@example.test',
 '2026-10-15 09:00:00', '2026-11-27 23:59:59', 0.00, 15, 'completed'),
(3, 2003, 'EVT-REQ-2026-019', 'AI & FinTech Career Night [SAMPLE]',
 'An alumni panel and networking session covering careers in AI and financial technology.',
 'VENUE-TTS-THEATRE', 'Bangunan Tun Tan Siew Sin', 450,
 '2026-12-05 18:30:00', '2026-12-05 21:30:00', 504, 'Priya Darshini [SAMPLE]', 'priya@example.test',
 '2026-11-01 09:00:00', '2026-12-04 23:59:59', 8.00, 8, 'completed');

INSERT INTO `event_registrations` (
    `id`, `event_id`, `student_id`, `student_name_snapshot`, `student_email_snapshot`,
    `status`, `registered_at`, `cancelled_at`, `cancellation_reason`
) VALUES
(1, 1, '25WMR00001', 'Nur Aisyah [SAMPLE]', 'aisyah@example.test', 'checked_in', '2026-10-20 10:15:00', NULL, NULL),
(2, 1, '25WMR00002', 'Daniel Tan [SAMPLE]', 'daniel@example.test', 'confirmed', '2026-10-21 12:30:00', NULL, NULL),
(3, 2, '24WMR00003', 'Kumar Raj [SAMPLE]', 'kumar@example.test', 'checked_in', '2026-10-25 09:45:00', NULL, NULL),
(4, 2, '25WMR00004', 'Mei Ling [SAMPLE]', 'meiling@example.test', 'cancelled', '2026-10-26 14:10:00', '2026-11-10 16:20:00', 'Unable to attend [SAMPLE]'),
(5, 3, '24WMR00005', 'Sofia Lim [SAMPLE]', 'sofia@example.test', 'checked_in', '2026-11-05 11:00:00', NULL, NULL);

INSERT INTO `event_tickets` (
    `id`, `registration_id`, `ticket_code`, `qr_token_hash`, `issued_at`, `emailed_at`
) VALUES
(1, 1, 'TKT-2026-000001', 'aaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaaa', '2026-10-20 10:15:02', '2026-10-20 10:15:05'),
(2, 2, 'TKT-2026-000002', 'bbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbbb', '2026-10-21 12:30:02', '2026-10-21 12:30:05'),
(3, 3, 'TKT-2026-000003', 'cccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccccc', '2026-10-25 09:45:02', '2026-10-25 09:45:05'),
(4, 4, 'TKT-2026-000004', 'dddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddddd', '2026-10-26 14:10:02', '2026-10-26 14:10:05'),
(5, 5, 'TKT-2026-000005', 'eeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeeee', '2026-11-05 11:00:02', '2026-11-05 11:00:05');

INSERT INTO `attendance_records` (
    `registration_id`, `checked_in_by_user_id`, `check_in_method`, `checked_in_at`
) VALUES
(1, 502, 'qr_scan', '2026-11-14 08:52:11'),
(3, 503, 'qr_scan', '2026-11-28 08:47:03'),
(5, 504, 'qr_scan', '2026-12-05 18:12:45');

INSERT INTO `activity_points` (
    `student_id`, `registration_id`, `event_id`, `points`, `reason`, `awarded_at`
) VALUES
('25WMR00001', 1, 1, 10, 'Attended TARUMT TechFest 2026 [SAMPLE]', '2026-11-14 08:52:11'),
('24WMR00003', 3, 2, 15, 'Attended Annual Coding Hackathon [SAMPLE]', '2026-11-28 08:47:03'),
('24WMR00005', 5, 3, 8, 'Attended AI & FinTech Career Night [SAMPLE]', '2026-12-05 18:12:45');

INSERT INTO `module4_notifications` (
    `student_id`, `event_id`, `notification_type`, `subject`, `message`, `sent_at`
) VALUES
('25WMR00001', 1, 'ticket_issued', 'Your TechFest ticket [SAMPLE]', 'Your digital ticket is ready. Present the QR code at entry.', '2026-10-20 10:15:05'),
('24WMR00003', 2, 'ticket_issued', 'Your Hackathon ticket [SAMPLE]', 'Your digital ticket is ready. Present the QR code at entry.', '2026-10-25 09:45:05');
