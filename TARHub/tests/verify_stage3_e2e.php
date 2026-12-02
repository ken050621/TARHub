<?php
/**
 * TARHub Stage 3 Comprehensive End-to-End Verification Suite
 *
 * Tests all five Module 5 pages (Treasury Dashboard, Event Budget Allocation,
 * Sponsorship Tracking, Expense Claims & State Workflow, Financial Reports &
 * Reconciliation) plus Module 2 Financial Clearance & Module 4 Pending APIs.
 *
 * Strictly CLI-only. Wraps all mutations in a rolled-back PDO transaction and
 * unlinks all temporary/test receipt files so zero test artifacts remain.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

define('TARHUB_ROOT', dirname(__DIR__));

require_once TARHUB_ROOT . '/core/Autoloader.php';
Core\Autoloader::register();

use App\Controllers\ApiController;
use App\Controllers\BudgetController;
use App\Controllers\ClaimController;
use App\Controllers\DashboardController;
use App\Controllers\HomeController;
use App\Controllers\ReceiptController;
use App\Controllers\ReportController;
use App\Controllers\SponsorshipController;
use App\Entities\BudgetLineItem;
use App\Entities\ClaimReceipt;
use App\Entities\ClearanceApiLog;
use App\Entities\ExpenseClaim;
use App\Entities\ReconciliationSignoff;
use App\Entities\Sponsorship;
use App\Integrations\FinancialClearanceService;
use App\Integrations\PendingActivityPointsClient;
use App\Mappers\BudgetLineItemMapper;
use App\Mappers\ClearanceApiLogMapper;
use App\Mappers\ClaimReceiptMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\ReconciliationSignoffMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\SponsorshipMapper;
use App\Mappers\TreasuryTransactionMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use App\Security\SessionIdentityProvider;
use App\Services\BudgetAllocationService;
use App\Services\ClaimSubmissionAndPayoutService;
use App\Services\ReconciliationService;
use App\Services\ReceiptStorageService;
use App\Services\SensitiveFinancialDataService;
use App\Services\SponsorshipService;
use App\Services\TreasuryDashboardService;
use Core\BaseController;
use Core\CsrfTokenManager;
use Core\Database;
use Core\Money;
use Core\SessionManager;

SessionManager::start();

$dbConfig = require TARHUB_ROOT . '/config/database.php';
$db = new Database($dbConfig);

$accountMapper = new SocietyAccountMapper($db);
$budgetMapper = new EventBudgetMapper($db);
$sponsorMapper = new SponsorshipMapper($db);
$claimMapper = new ExpenseClaimMapper($db);
$receiptMapper = new ClaimReceiptMapper($db);
$txMapper = new TreasuryTransactionMapper($db);
$logMapper = new ClearanceApiLogMapper($db);

$storageDir = TARHUB_ROOT . '/storage/receipts';
$baselineStorageFiles = is_dir($storageDir) ? (scandir($storageDir) ?: []) : [];
$tempUploadFiles = [];

function assertTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new AssertionError($message);
    }
}

function assertThrowsClass(string $expectedClass, callable $fn, string $label): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $expectedClass) {
            return;
        }
        throw new AssertionError(sprintf('%s: expected %s, got %s (%s)', $label, $expectedClass, get_class($e), $e->getMessage()));
    }
    throw new AssertionError(sprintf('%s: expected %s, nothing thrown.', $label, $expectedClass));
}

function captureJsonController(callable $fn): array
{
    http_response_code(200);
    ob_start();
    try {
        $fn();
    } finally {
        $raw = (string) ob_get_clean();
    }
    $code = (int) http_response_code();
    $decoded = json_decode($raw, true);
    return ['http' => $code, 'raw' => $raw, 'json' => is_array($decoded) ? $decoded : []];
}

function makeTempReceipt(string $bytes, string $name, string $mime, array &$tracker): array
{
    $tmp = tempnam(sys_get_temp_dir(), 'tarhub_s3_');
    assertTrue(is_string($tmp), 'Failed to create temp upload');
    file_put_contents($tmp, $bytes);
    $tracker[] = $tmp;
    return [
        'name'     => $name,
        'type'     => $mime,
        'tmp_name' => $tmp,
        'error'    => UPLOAD_ERR_OK,
        'size'     => strlen($bytes),
    ];
}

function validPdfFixture(): string
{
    return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
}

function validPngFixture(): string
{
    $chunk = static fn (string $t, string $d): string => pack('N', strlen($d)) . $t . $d . pack('N', crc32($t . $d));
    $ihdr = pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0);
    $idat = (string) gzcompress("\x00\x00\xAA\xFF");
    return "\x89PNG\r\n\x1a\n" . $chunk('IHDR', $ihdr) . $chunk('IDAT', $idat) . $chunk('IEND', '');
}

$sessionStore = [];
$authForSession = static function () use (&$sessionStore): AuthorizationService {
    return new AuthorizationService(new SessionIdentityProvider($sessionStore));
};
$setSessionUser = static function (?AuthenticatedUser $u) use (&$sessionStore): void {
    if ($u === null) {
        $sessionStore = [];
        return;
    }
    $sessionStore = [
        'tarhub_auth' => [
            'user_id'      => $u->getUserId(),
            'role'         => $u->getRole(),
            'display_name' => $u->getDisplayName(),
            'society_id'   => $u->getSocietyId(),
        ],
    ];
};

$treasurer101 = new AuthenticatedUser(501, AuthenticatedUser::ROLE_TREASURER, 'Tan Mei Ling', 101);
$president101 = new AuthenticatedUser(508, AuthenticatedUser::ROLE_PRESIDENT, 'Hui Lin President', 101);
$advisor101   = new AuthenticatedUser(509, AuthenticatedUser::ROLE_STAFF_ADVISOR, 'Dr. Chong Advisor', 101);
$member101    = new AuthenticatedUser(555, AuthenticatedUser::ROLE_COMMITTEE, 'Lim Jia Hao', 101);
$treasurer102 = new AuthenticatedUser(701, AuthenticatedUser::ROLE_TREASURER, 'Robotics Treasurer', 102);

$csrf = new CsrfTokenManager();
$passLog = [];

$db->beginTransaction();

try {
    // =========================================================================
    // 1. Page 1 — TreasuryDashboardService Live Seed Verification
    // =========================================================================
    $dashService = new TreasuryDashboardService($db);
    $dash = $dashService->getDashboardData(101);
    assertTrue($dash['account'] !== null, 'Society 101 active account must exist');
    assertTrue($dash['currentBalance'] === '19565.00', 'Expected RM 19,565.00 balance, got ' . $dash['currentBalance']);
    assertTrue($dash['totalCommitted'] === '5055.00', 'Expected RM 5,055.00 committed spend, got ' . $dash['totalCommitted']);
    assertTrue($dash['pendingClaimsCount'] === 3, 'Expected 3 pending claims');
    assertTrue($dash['pendingClaimsTotal'] === '1920.50', 'Expected RM 1,920.50 pending claims total');
    assertTrue($dash['sponsorshipSummary']['cash_collected'] === '10700.00', 'Expected RM 10,700.00 collected sponsorship cash');
    assertTrue(count($dash['budgetCards']) === 4, 'Expected 4 budget cards');
    assertTrue(count($dash['recentMovements']) >= 7, 'Expected recent ledger movements');
    $passLog[] = "1. TreasuryDashboardService live balance, breakdown, commitments & KPIs: PASS";

    // =========================================================================
    // 2. Page 2 — BudgetController & BudgetAllocationService (Caps + Categories)
    // =========================================================================
    $budgetCtrl = new BudgetController($db, $authForSession());
    $budgetCsrf = $csrf->getToken('budget_manage');

    // Fail closed unauthenticated POST
    $setSessionUser(null);
    $res401 = captureJsonController(fn () => $budgetCtrl->store([], ['_csrf_token' => $budgetCsrf], 'POST'));
    assertTrue($res401['http'] === 401, 'Unauthenticated budget store must return 401');

    // Non-treasurer role rejected (403)
    $setSessionUser($member101);
    $res403Role = captureJsonController(fn () => $budgetCtrl->store([], [
        '_csrf_token'               => $budgetCsrf,
        'event_title_snapshot'      => 'Member Attempt Event',
        'budget_code'               => 'BUD-2026-991',
        'approval_ref'              => 'DSA-2026-991',
        'coordinator_name_snapshot' => 'Lim',
        'external_event_id'         => 9991,
        'allocated_amount'          => '500.00',
    ], 'POST'));
    assertTrue($res403Role['http'] === 403, 'Committee member creating budget must return 403');

    // Invalid CSRF rejected (403)
    $setSessionUser($treasurer101);
    $res403Csrf = captureJsonController(fn () => $budgetCtrl->store([], ['_csrf_token' => 'invalid-token'], 'POST'));
    assertTrue($res403Csrf['http'] === 403, 'Bad CSRF token on budget store must return 403');

    // Pool cap exceeded rejected (409)
    $resPoolCap = captureJsonController(fn () => $budgetCtrl->store([], [
        '_csrf_token'               => $budgetCsrf,
        'event_title_snapshot'      => 'Oversized Gala',
        'budget_code'               => 'BUD-2026-992',
        'approval_ref'              => 'DSA-2026-992',
        'coordinator_name_snapshot' => 'Tan Mei Ling',
        'external_event_id'         => 9992,
        'allocated_amount'          => '15000.00',
    ], 'POST'));
    assertTrue($resPoolCap['http'] === 409, 'Exceeding semester pool cap must return 409');

    // Category sum > allocated_amount rejected (422/409 -> DomainException 409)
    $resCatSum = captureJsonController(fn () => $budgetCtrl->store([], [
        '_csrf_token'               => $budgetCsrf,
        'event_title_snapshot'      => 'Bad Category Sum',
        'budget_code'               => 'BUD-2026-993',
        'approval_ref'              => 'DSA-2026-993',
        'coordinator_name_snapshot' => 'Tan Mei Ling',
        'external_event_id'         => 9993,
        'allocated_amount'          => '1000.00',
        'line_items'                => [
            ['category_name' => 'Logistics', 'allocated_amount' => '700.00'],
            ['category_name' => 'Food', 'allocated_amount' => '500.00'],
        ],
    ], 'POST'));
    assertTrue($resCatSum['http'] === 409, 'Category sum > event budget must fail');

    // Valid budget creation with two line items
    $resBudgetOk = captureJsonController(fn () => $budgetCtrl->store([], [
        '_csrf_token'               => $budgetCsrf,
        'event_title_snapshot'      => 'Stage 3 E2E Workshop',
        'budget_code'               => 'BUD-2026-E2E',
        'approval_ref'              => 'DSA-2026-E2E',
        'coordinator_name_snapshot' => 'Lim Jia Hao',
        'external_event_id'         => 8881,
        'allocated_amount'          => '1800.00',
        'line_items'                => [
            ['category_name' => 'Venue & AV', 'allocated_amount' => '1000.00'],
            ['category_name' => 'Printing & Materials', 'allocated_amount' => '600.00'],
        ],
    ], 'POST'));
    assertTrue($resBudgetOk['http'] === 201, 'Valid budget store should return 201');
    $newBudgetId = (int) $resBudgetOk['json']['id'];
    assertTrue($newBudgetId > 0, 'Created EventBudget ID must be positive');

    // Reallocate categories & update ceiling
    $detailBefore = captureJsonController(fn () => $budgetCtrl->detail(['id' => $newBudgetId]));
    assertTrue($detailBefore['http'] === 200 && count($detailBefore['json']['line_items']) === 2, 'Detail must return 2 line items');
    $line1Id = (int) $detailBefore['json']['line_items'][0]['id'];
    $line2Id = (int) $detailBefore['json']['line_items'][1]['id'];

    $resUpd = captureJsonController(fn () => $budgetCtrl->update(['id' => $newBudgetId], [
        '_csrf_token'       => $budgetCsrf,
        'allocated_amount'  => '2000.00',
        'allocation_status' => 'active',
        'line_items'        => [
            ['id' => $line1Id, 'category_name' => 'Venue & AV', 'allocated_amount' => '900.00'],
            ['id' => $line2Id, 'category_name' => 'Printing & Materials', 'allocated_amount' => '1100.00'],
        ],
    ], 'POST'));
    assertTrue($resUpd['http'] === 200 && $resUpd['json']['allocated_amount'] === '2000.00', 'Budget & category update must succeed');

    // Wrong society cannot access or edit society 101 budget
    $setSessionUser($treasurer102);
    $resCrossBudget = captureJsonController(fn () => $budgetCtrl->detail(['id' => $newBudgetId]));
    assertTrue($resCrossBudget['http'] === 403, 'Cross-society budget detail must return 403');
    $passLog[] = "2. Event Budget Allocation cap guards, category split, RBAC & CSRF checks: PASS";

    // =========================================================================
    // 3. Page 3 — SponsorshipController & SponsorshipService (AES-256-GCM + Cash)
    // =========================================================================
    $setSessionUser($treasurer101);
    $spCtrl = new SponsorshipController($db, $authForSession());
    $spCsrf = $csrf->getToken('sponsorship_manage');
    $spDecCsrf = $csrf->getToken('sponsorship_decrypt');

    $plainBankAcct = '514011998877';
    $plainEmail = 'treasury-partner@techcorp.my';
    $resSpOk = captureJsonController(fn () => $spCtrl->store([], [
        '_csrf_token'         => $spCsrf,
        'sponsor_code'        => 'SPN-E2E-01',
        'organization_name'   => 'CloudNova Malaysia',
        'tier'                => 'gold',
        'contribution_type'   => 'cash',
        'pledged_amount'      => '3000.00',
        'event_budget_id'     => $newBudgetId,
        'mou_reference'       => 'MOU-E2E-01',
        'liaison_name'        => 'Nurul Aina',
        'liaison_email'       => $plainEmail,
        'liaison_phone'       => '012-7788990',
        'bank_name'           => 'Maybank',
        'bank_account_number' => $plainBankAcct,
    ], 'POST'));
    assertTrue($resSpOk['http'] === 201, 'Sponsorship create should return 201');
    $newSpId = (int) $resSpOk['json']['id'];

    // Verify GET detail masks sensitive strings and NEVER leaks plaintext
    $spDetail = captureJsonController(fn () => $spCtrl->detail(['id' => $newSpId]));
    assertTrue($spDetail['http'] === 200, 'Sponsorship detail should return 200');
    assertTrue(str_contains($spDetail['raw'], $plainBankAcct) === false, 'Masked GET must never contain plaintext account number');
    assertTrue(str_contains($spDetail['raw'], $plainEmail) === false, 'Masked GET must never contain plaintext email');

    // Record partial cash payment tranche -> check ledger inflow inserted & cash balance increased
    $resPay1 = captureJsonController(fn () => $spCtrl->recordPayment(['id' => $newSpId], [
        '_csrf_token'        => $spCsrf,
        'amount'             => '1200.00',
        'payment_channel'    => 'bank',
        'external_reference' => 'DN-E2E-001',
    ], 'POST'));
    assertTrue($resPay1['http'] === 200 && $resPay1['json']['payment_status'] === 'partial', 'First tranche must set status partial');

    // Overpayment blocked (remaining = 1800)
    $resOverpay = captureJsonController(fn () => $spCtrl->recordPayment(['id' => $newSpId], [
        '_csrf_token'     => $spCsrf,
        'amount'          => '2000.00',
        'payment_channel' => 'bank',
    ], 'POST'));
    assertTrue($resOverpay['http'] === 409, 'Sponsorship overpayment must fail with 409');

    // Final tranche sets paid & verifies AES-256-GCM decryption rules
    $resPay2 = captureJsonController(fn () => $spCtrl->recordPayment(['id' => $newSpId], [
        '_csrf_token'        => $spCsrf,
        'amount'             => '1800.00',
        'payment_channel'    => 'bank',
        'external_reference' => 'DN-E2E-002',
    ], 'POST'));
    assertTrue($resPay2['http'] === 200 && $resPay2['json']['payment_status'] === 'paid', 'Final tranche must set status paid');

    // Treasurer same-society decrypt works (200), non-treasurer or wrong society blocked (403)
    $decOk = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue($decOk['http'] === 200, 'Same-society Treasurer decrypt must succeed');
    assertTrue(($decOk['json']['sensitive_details']['bank_account_number'] ?? '') === $plainBankAcct, 'Decrypted bank account must match plaintext');

    $setSessionUser($member101);
    $decDenied = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue($decDenied['http'] === 403, 'Committee member must not decrypt sponsorship banking');
    $passLog[] = "3. Sponsorship pledges, tranche inflows, AES-256-GCM masking & Treasurer-only decrypt: PASS";

    // =========================================================================
    // 4. Page 4 — ClaimController & ClaimSubmissionAndPayoutService
    // =========================================================================
    $setSessionUser($member101);
    $claimCtrl = new ClaimController($db, $authForSession());
    $claimCsrf = $csrf->getToken('claim_manage');
    $claimDecCsrf = $csrf->getToken('claim_decrypt');

    // Overall budget cap rejected (event allocated 2000, claim 2500 -> 409)
    $resClaimCap = captureJsonController(fn () => $claimCtrl->store([], [
        '_csrf_token'         => $claimCsrf,
        'event_budget_id'     => $newBudgetId,
        'budget_line_item_id' => $line1Id,
        'title'               => 'Excessive Claim',
        'amount'              => '2500.00',
    ], null, 'POST'));
    assertTrue($resClaimCap['http'] === 409, 'Claim > overall event budget must be rejected with 409');

    // Submit claim within overall budget (2000) but over Venue & AV category cap (900) with real PDF receipt
    $pdfUpload = makeTempReceipt(validPdfFixture(), 'av_invoice.pdf', 'application/pdf', $tempUploadFiles);
    $payoutPlain = '105588990022';
    $resClaimSub = captureJsonController(fn () => $claimCtrl->store([], [
        '_csrf_token'           => $claimCsrf,
        'event_budget_id'       => $newBudgetId,
        'budget_line_item_id'   => $line1Id,
        'title'                 => 'Stage Audio Package',
        'amount'                => '950.00',
        'student_id'            => '24WMR10888',
        'payout_bank_name'      => 'Public Bank',
        'payout_account_number' => $payoutPlain,
        'claimant_note'         => 'Includes mic rental slightly above original AV estimate',
        'merchant_name'         => 'KL Audio Solutions',
        'invoice_number'        => 'INV-KLA-88',
    ], $pdfUpload, 'POST'));
    assertTrue($resClaimSub['http'] === 201, 'Valid claim submission with PDF receipt must return 201');
    assertTrue(($resClaimSub['json']['category_overrun_warning'] ?? false) === true, 'Category overrun warning must be flagged cleanly');
    $newClaimId = (int) $resClaimSub['json']['id'];

    // Masked detail must NEVER expose raw payout account
    $cDetail = captureJsonController(fn () => $claimCtrl->detail(['id' => $newClaimId]));
    assertTrue($cDetail['http'] === 200 && str_contains($cDetail['raw'], $payoutPlain) === false, 'Claim detail must keep payout bank account masked');

    // Self-approval / non-treasurer blocked; Treasurer can request amendment -> claimant resubmits PNG -> Treasurer approves -> Treasurer reimburses
    $resMemberApprove = captureJsonController(fn () => $claimCtrl->approve(['id' => $newClaimId], ['_csrf_token' => $claimCsrf], 'POST'));
    assertTrue($resMemberApprove['http'] === 403, 'Claimant/member cannot approve claim');

    $setSessionUser($treasurer101);
    $resAmend = captureJsonController(fn () => $claimCtrl->requestAmendment(['id' => $newClaimId], [
        '_csrf_token' => $claimCsrf,
        'remarks'     => 'Attach itemized rental breakdown slip.',
    ], 'POST'));
    assertTrue($resAmend['http'] === 200 && $resAmend['json']['to_status'] === ExpenseClaim::STATUS_AMENDMENT_REQUESTED, 'Amendment transition must succeed');

    // Wrong actor (Treasurer who isn't owner) blocked on resubmit
    $resBadResub = captureJsonController(fn () => $claimCtrl->resubmit(['id' => $newClaimId], ['_csrf_token' => $claimCsrf], null, 'POST'));
    assertTrue($resBadResub['http'] === 403, 'Non-owner cannot resubmit claimant amendment');

    // Owner resubmits with PNG receipt
    $setSessionUser($member101);
    $pngUpload = makeTempReceipt(validPngFixture(), 'itemized_slip.png', 'image/png', $tempUploadFiles);
    $resResub = captureJsonController(fn () => $claimCtrl->resubmit(['id' => $newClaimId], [
        '_csrf_token' => $claimCsrf,
        'note'        => 'Uploaded itemized breakdown slip.',
    ], $pngUpload, 'POST'));
    assertTrue($resResub['http'] === 200 && $resResub['json']['to_status'] === ExpenseClaim::STATUS_SUBMITTED, 'Claimant resubmit must return to submitted');

    // Reallocate Venue & AV category from 900 -> 1000 before approving, verify category_overrun_warning clears on approve!
    $setSessionUser($treasurer101);
    captureJsonController(fn () => $budgetCtrl->update(['id' => $newBudgetId], [
        '_csrf_token'       => $budgetCsrf,
        'allocated_amount'  => '2000.00',
        'allocation_status' => 'active',
        'line_items'        => [
            ['id' => $line1Id, 'category_name' => 'Venue & AV', 'allocated_amount' => '1000.00'],
            ['id' => $line2Id, 'category_name' => 'Printing & Materials', 'allocated_amount' => '1000.00'],
        ],
    ], 'POST'));

    $resApprove = captureJsonController(fn () => $claimCtrl->approve(['id' => $newClaimId], [
        '_csrf_token' => $claimCsrf,
        'remarks'     => 'Category reallocated and slip verified.',
    ], 'POST'));
    assertTrue($resApprove['http'] === 200 && $resApprove['json']['to_status'] === ExpenseClaim::STATUS_APPROVED, 'Treasurer approval must succeed');

    $reloadedClaim = $claimMapper->findById($newClaimId);
    assertTrue($reloadedClaim !== null && $reloadedClaim->hasCategoryOverrunWarning() === false, 'Category overrun flag should clear after cap increase + approve');

    // Treasurer decrypt payout account works (200)
    $payoutDec = captureJsonController(fn () => $claimCtrl->decryptPayout(['id' => $newClaimId], ['_csrf_token' => $claimDecCsrf], 'POST'));
    assertTrue($payoutDec['http'] === 200 && ($payoutDec['json']['account_number'] ?? '') === $payoutPlain, 'Treasurer payout decrypt must match plaintext');

    // Mark reimbursed creates 1 treasury outflow ledger entry and blocks duplicate reimbursement
    $resReimb = captureJsonController(fn () => $claimCtrl->reimburse(['id' => $newClaimId], [
        '_csrf_token'        => $claimCsrf,
        'payment_channel'    => 'bank',
        'external_reference' => 'DN-PAYOUT-E2E',
        'remarks'            => 'Settled via DuitNow.',
    ], 'POST'));
    assertTrue($resReimb['http'] === 200 && $resReimb['json']['to_status'] === ExpenseClaim::STATUS_REIMBURSED, 'Reimbursement must succeed');
    assertTrue($txMapper->findByExpenseClaimId($newClaimId) !== null, 'Reimbursement must insert linked TreasuryTransaction outflow');

    $resDupReimb = captureJsonController(fn () => $claimCtrl->reimburse(['id' => $newClaimId], [
        '_csrf_token'     => $claimCsrf,
        'payment_channel' => 'bank',
    ], 'POST'));
    assertTrue($resDupReimb['http'] === 409, 'Double reimbursement must fail with 409');
    $passLog[] = "4. Claims submission, PDF/PNG upload, category warning, amendment cycle, payout & ledger outflow: PASS";

    // =========================================================================
    // 5. Page 5 — ReportController & ReconciliationService + CSV Safety + Sign-Off
    // =========================================================================
    $reportCtrl = new ReportController($db, $authForSession());
    $reportCsrf = $csrf->getToken('report_signoff');

    // Scope JSON includes updated inflows (+3000) and reimbursed claim (-950)
    $scopeJsonRes = captureJsonController(fn () => $reportCtrl->scopeJson(['scope' => 'consolidated']));
    assertTrue($scopeJsonRes['http'] === 200, 'Consolidated scope JSON must return 200');
    $sr = $scopeJsonRes['json']['scope_report'];
    assertTrue($sr['actual_revenue'] === '15200.00', 'Expected updated revenue 12200 + 3000 = 15200.00, got ' . $sr['actual_revenue']);
    assertTrue($sr['actual_outflow'] === '5585.00', 'Expected updated outflow 4635 + 950 = 5585.00, got ' . $sr['actual_outflow']);
    assertTrue($sr['approved_unpaid_claims'] === '420.00', 'Expected approved unpaid claims = 420.00');
    assertTrue(($scopeJsonRes['json']['module4_status']['integrated'] ?? true) === false, 'Module 4 must stay pending_module4_contract');

    // Verify CSV formula neutralization and live CSV export
    $formulaCell = (new class extends BaseController {
        public function testSafe(string $v): string { return $this->formatCsvSafeCell($v); }
    })->testSafe('=CMD|" /C calc"!A0');
    assertTrue($formulaCell === "'=CMD|\" /C calc\"!A0", 'CSV formula injection must prefix single quote');

    $_GET['scope'] = 'consolidated';
    ob_start();
    $reportCtrl->exportCsv();
    $csvOutput = (string) ob_get_clean();
    unset($_GET['scope']);
    assertTrue(str_contains($csvOutput, 'Sponsorship Cash Receipts') && str_contains($csvOutput, '13700.00'), 'CSV export must reflect live DB figures');

    // Sequential 3-role DSA sign-off on new event scope
    $setSessionUser($treasurer101);
    $sigT = captureJsonController(fn () => $reportCtrl->signOff([], ['_csrf_token' => $reportCsrf, 'scope' => (string) $newBudgetId, 'notes' => 'Treasurer checked'], 'POST'));
    assertTrue($sigT['http'] === 200 && $sigT['json']['audit_status'] === 'treasurer_signed', 'Treasurer sign-off expected');

    $setSessionUser($president101);
    $sigP = captureJsonController(fn () => $reportCtrl->signOff([], ['_csrf_token' => $reportCsrf, 'scope' => (string) $newBudgetId], 'POST'));
    assertTrue($sigP['http'] === 200 && $sigP['json']['audit_status'] === 'president_verified', 'President sign-off expected');

    $setSessionUser($advisor101);
    $sigA = captureJsonController(fn () => $reportCtrl->signOff([], ['_csrf_token' => $reportCsrf, 'scope' => (string) $newBudgetId], 'POST'));
    assertTrue($sigA['http'] === 200 && $sigA['json']['audit_status'] === 'advisor_endorsed', 'Staff Advisor sign-off completes full endorsement');
    $passLog[] = "5. Reconciliation scope P&L math, Module 4 pending contract, CSV export & 3-role signoff: PASS";

    // =========================================================================
    // 6. Inter-Module APIs (Module 2 Financial Clearance + Module 4 Status)
    // =========================================================================
    $serviceToken = 'm2_e2e_secret_token_' . bin2hex(random_bytes(8));
    $apiCtrl = new ApiController($db, $authForSession(), null, [
        'app_env'                     => 'production',
        'require_clearance_api_token' => true,
        'clearance_api_token'         => $serviceToken,
    ]);

    // Live balance after +3000 sponsorship & -950 claim = 21,615.00; minus 420.00 unpaid = 21,195.00 available
    $reqId1 = 'M2-E2E-' . bin2hex(random_bytes(4));
    $clrOk = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => $reqId1,
        'request_timestamp'   => '2026-12-02 19:00:00',
        'external_society_id' => 101,
        'external_event_id'   => 9998,
        'requested_amount'    => '5000.00',
        'caller_module'       => 'module2',
    ], $serviceToken));
    assertTrue($clrOk['http'] === 200 && $clrOk['json']['decision_status'] === 'approved', 'Valid clearance request must approve (200)');
    assertTrue($clrOk['json']['available_balance_snapshot'] === '21195.00', 'Expected available balance 21195.00, got ' . $clrOk['json']['available_balance_snapshot']);

    // Idempotent replay with identical payload returns 200; mismatched amount returns 409
    $clrReplay = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => $reqId1,
        'external_society_id' => 101,
        'requested_amount'    => '5000.00',
    ], $serviceToken));
    assertTrue($clrReplay['http'] === 200 && ($clrReplay['json']['idempotent_replay'] ?? false) === true, 'Duplicate request_id with matching payload must replay idempotently');

    $clrConflict = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => $reqId1,
        'external_society_id' => 101,
        'requested_amount'    => '99999.00',
    ], $serviceToken));
    assertTrue($clrConflict['http'] === 409, 'Reusing request_id with mismatched requested_amount must return 409');

    // Insufficient funds -> 409, unknown society -> 404, invalid amount -> 422
    $clrInsuff = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => 'M2-E2E-INSUFF-' . bin2hex(random_bytes(3)),
        'external_society_id' => 101,
        'requested_amount'    => '99000.00',
    ], $serviceToken));
    assertTrue($clrInsuff['http'] === 409 && $clrInsuff['json']['decision_status'] === 'insufficient_funds', 'Over-balance clearance must return 409');

    $clrMissing = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => 'M2-E2E-404-' . bin2hex(random_bytes(3)),
        'external_society_id' => 999999,
        'requested_amount'    => '100.00',
    ], $serviceToken));
    assertTrue($clrMissing['http'] === 404 && $clrMissing['json']['decision_status'] === 'society_not_found', 'Unknown society must return 404');

    $clrInvalid = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => 'M2-E2E-422-' . bin2hex(random_bytes(3)),
        'external_society_id' => 101,
        'requested_amount'    => '-10.00',
    ], $serviceToken));
    assertTrue($clrInvalid['http'] === 422 && $clrInvalid['json']['decision_status'] === 'invalid_request', 'Negative amount must return 422');

    // Clearance logs API + Module 4 status API
    $setSessionUser($treasurer101);
    $logsRes = captureJsonController(fn () => $apiCtrl->clearanceLogs());
    assertTrue($logsRes['http'] === 200 && count($logsRes['json']['logs'] ?? []) === 2, 'Society clearanceLogs must return the 2 society-linked calls');
    assertTrue(count($logMapper->findAll()) === 4, 'All 4 clearance decisions (including 404/422) must be audited in clearance_api_logs');

    $m4Res = captureJsonController(fn () => $apiCtrl->module4Status());
    assertTrue($m4Res['http'] === 200 && ($m4Res['json']['integrated'] ?? true) === false, 'Module 4 status must report pending integration');
    $passLog[] = "6. Module 2 Financial Clearance API (200/409/404/422 + idempotency + logs) & Module 4 status: PASS";

    // =========================================================================
    // 7. Strict Access Control, Cross-Society Isolation & Fail-Closed API Token
    // =========================================================================
    $dashCtrl = new DashboardController($db, $authForSession());
    $homeCtrl = new HomeController($db, $authForSession());
    $receiptCtrl = new ReceiptController($db, $authForSession());
    $regularMember101 = new AuthenticatedUser(556, AuthenticatedUser::ROLE_MEMBER, 'Tan General Member', 101);

    // 7a. Anonymous visitors blocked on ALL financial GET HTML pages, JSON, CSV & logs
    $setSessionUser(null);
    $sensitiveStrings = ['19,565.00', 'Annual Coding Hackathon', 'NexaTech', 'CLM-2026-042', 'FIN-CSS-2026', 'Computer Science Society'];

    foreach ([
        'dashboard'    => fn () => $dashCtrl->index(),
        'budgets'      => fn () => $budgetCtrl->index(),
        'sponsorships' => fn () => $spCtrl->index(),
        'claims'       => fn () => $claimCtrl->index(),
        'reports'      => fn () => $reportCtrl->index(),
        'foundation'   => fn () => $homeCtrl->index(),
    ] as $pageName => $callable) {
        $htmlRes = captureJsonController($callable);
        assertTrue($htmlRes['http'] === 401, "Anonymous HTML GET {$pageName} must return 401, got " . $htmlRes['http']);
        assertTrue(str_contains($htmlRes['raw'], 'Module 1 Authentication Required'), "Anonymous {$pageName} must show Auth Required screen");
        foreach ($sensitiveStrings as $leak) {
            assertTrue(str_contains($htmlRes['raw'], $leak) === false, "Anonymous {$pageName} leaked sensitive string: {$leak}");
        }
    }

    foreach ([
        'budget_detail'   => fn () => $budgetCtrl->detail(['id' => 1]),
        'sponsor_detail'  => fn () => $spCtrl->detail(['id' => 1]),
        'claim_detail'    => fn () => $claimCtrl->detail(['id' => 1]),
        'report_scope'    => fn () => $reportCtrl->scopeJson(['scope' => 'consolidated']),
        'report_csv'      => fn () => $reportCtrl->exportCsv(),
        'clearance_logs'  => fn () => $apiCtrl->clearanceLogs(),
        'home_budget_api' => fn () => $homeCtrl->budgetDetail(['id' => 1]),
        'receipt_show'    => fn () => $receiptCtrl->show(['id' => 1], false),
    ] as $epName => $callable) {
        $epRes = captureJsonController($callable);
        assertTrue($epRes['http'] === 401, "Anonymous endpoint {$epName} must return 401, got " . $epRes['http']);
        assertTrue(str_contains($epRes['raw'], 'Sponsorship Cash Receipts') === false, "Anonymous {$epName} must never output CSV data");
    }

    // 7b. Cross-society user (Society 102) isolated from Society 101 records
    $setSessionUser($treasurer102);
    foreach ([
        'dashboard'    => fn () => $dashCtrl->index(),
        'budgets'      => fn () => $budgetCtrl->index(),
        'sponsorships' => fn () => $spCtrl->index(),
        'claims'       => fn () => $claimCtrl->index(),
        'reports'      => fn () => $reportCtrl->index(),
    ] as $pageName => $callable) {
        $htmlRes = captureJsonController($callable);
        assertTrue($htmlRes['http'] === 200, "Authenticated Society 102 empty workspace {$pageName} renders safely (200)");
        foreach ($sensitiveStrings as $leak) {
            assertTrue(str_contains($htmlRes['raw'], $leak) === false, "Cross-society {$pageName} exposed Society 101 record: {$leak}");
        }
    }

    foreach ([
        'budget_detail_1'  => fn () => $budgetCtrl->detail(['id' => 1]),
        'sponsor_detail_1' => fn () => $spCtrl->detail(['id' => 1]),
        'claim_detail_1'   => fn () => $claimCtrl->detail(['id' => 1]),
        'report_scope_1'   => fn () => $reportCtrl->scopeJson(['scope' => '1']),
        'receipt_show_1'   => fn () => $receiptCtrl->show(['id' => 1], false),
    ] as $epName => $callable) {
        $epRes = captureJsonController($callable);
        assertTrue($epRes['http'] === 403, "Cross-society {$epName} must return 403, got " . $epRes['http']);
    }

    $_GET['scope'] = '1';
    $crossReportHtml = captureJsonController(fn () => $reportCtrl->index());
    $crossExport = captureJsonController(fn () => $reportCtrl->exportCsv());
    unset($_GET['scope']);
    assertTrue($crossReportHtml['http'] === 403, 'Cross-society report HTML ?scope=1 must return 403');
    assertTrue($crossExport['http'] === 403, 'Cross-society report CSV ?scope=1 must return 403');

    $crossLogs = captureJsonController(fn () => $apiCtrl->clearanceLogs());
    assertTrue($crossLogs['http'] === 200 && ($crossLogs['json']['logs'] ?? null) === [], 'Cross-society clearance logs must return 0 Society 101 rows');

    // 7c. Same-society RBAC & record ownership scoping
    $setSessionUser($regularMember101);
    assertTrue(captureJsonController(fn () => $dashCtrl->index())['http'] === 403, 'ROLE_MEMBER denied Dashboard');
    assertTrue(captureJsonController(fn () => $budgetCtrl->index())['http'] === 403, 'ROLE_MEMBER denied Budgets');
    assertTrue(captureJsonController(fn () => $spCtrl->index())['http'] === 403, 'ROLE_MEMBER denied Sponsorships');
    assertTrue(captureJsonController(fn () => $claimCtrl->index())['http'] === 403, 'ROLE_MEMBER denied Claims');
    assertTrue(captureJsonController(fn () => $reportCtrl->index())['http'] === 403, 'ROLE_MEMBER denied Reports');
    assertTrue(captureJsonController(fn () => $apiCtrl->clearanceLogs())['http'] === 403, 'ROLE_MEMBER denied Clearance Logs');

    $setSessionUser($member101); // ROLE_COMMITTEE (userId 555 owns $newClaimId only)
    assertTrue(captureJsonController(fn () => $dashCtrl->index())['http'] === 403, 'ROLE_COMMITTEE denied Dashboard');
    assertTrue(captureJsonController(fn () => $spCtrl->index())['http'] === 403, 'ROLE_COMMITTEE denied Sponsorships');
    assertTrue(captureJsonController(fn () => $spCtrl->detail(['id' => 1]))['http'] === 403, 'ROLE_COMMITTEE denied Sponsor detail');
    assertTrue(captureJsonController(fn () => $reportCtrl->index())['http'] === 403, 'ROLE_COMMITTEE denied Reports');
    assertTrue(captureJsonController(fn () => $reportCtrl->scopeJson(['scope' => 'consolidated']))['http'] === 403, 'ROLE_COMMITTEE denied Scope JSON');
    assertTrue(captureJsonController(fn () => $reportCtrl->exportCsv())['http'] === 403, 'ROLE_COMMITTEE denied Export CSV');
    assertTrue(captureJsonController(fn () => $apiCtrl->clearanceLogs())['http'] === 403, 'ROLE_COMMITTEE denied Clearance Logs');

    $commBudgets = captureJsonController(fn () => $budgetCtrl->index());
    assertTrue($commBudgets['http'] === 200 && str_contains($commBudgets['raw'], '19,565.00') === false, 'ROLE_COMMITTEE can view budgets without society bank balance');
    $commClaims = captureJsonController(fn () => $claimCtrl->index());
    assertTrue($commClaims['http'] === 200, 'ROLE_COMMITTEE can view own claims workspace');
    assertTrue(str_contains($commClaims['raw'], 'CLM-2026-042') === false && str_contains($commClaims['raw'], 'CLM-2026-039') === false, 'ROLE_COMMITTEE must NOT see other students claims');
    assertTrue(str_contains($commClaims['raw'], 'Stage Audio Package'), 'ROLE_COMMITTEE must see own claim');
    assertTrue(captureJsonController(fn () => $claimCtrl->detail(['id' => 1]))['http'] === 403, 'ROLE_COMMITTEE denied another claimants claim detail');
    assertTrue(captureJsonController(fn () => $claimCtrl->detail(['id' => $newClaimId]))['http'] === 200, 'ROLE_COMMITTEE allowed own claim detail');

    $setSessionUser($president101); // Finance Oversight Officer (President)
    assertTrue(captureJsonController(fn () => $dashCtrl->index())['http'] === 200, 'President allowed Dashboard');
    assertTrue(captureJsonController(fn () => $spCtrl->index())['http'] === 200, 'President allowed Sponsorships');
    assertTrue(captureJsonController(fn () => $reportCtrl->index())['http'] === 200, 'President allowed Reports');
    assertTrue(captureJsonController(fn () => $apiCtrl->clearanceLogs())['http'] === 200, 'President allowed Clearance Logs');
    assertTrue(captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'))['http'] === 403, 'President still denied Treasurer-only sponsor decryption');
    assertTrue(captureJsonController(fn () => $claimCtrl->decryptPayout(['id' => $newClaimId], ['_csrf_token' => $claimDecCsrf], 'POST'))['http'] === 403, 'President still denied Treasurer-only claim payout decryption');

    // 7d. Financial Clearance API fail-closed token checks
    $unconfiguredApi = new ApiController($db, $authForSession()); // Uses tracked security.php (empty token, fail-closed)
    $res503 = captureJsonController(fn () => $unconfiguredApi->financialClearance([], [
        'request_id' => 'M2-NO-TOKEN-CFG', 'external_society_id' => 101, 'requested_amount' => '100.00',
    ]));
    assertTrue($res503['http'] === 503 && ($res503['json']['status'] ?? '') === 'error', 'Unconfigured clearance API must fail closed with 503');

    $prodOptOutApi = new ApiController($db, $authForSession(), null, [
        'app_env' => 'production', 'require_clearance_api_token' => false, 'clearance_api_token' => '',
    ]);
    assertTrue(captureJsonController(fn () => $prodOptOutApi->financialClearance([], [
        'request_id' => 'M2-PROD-OPTOUT', 'external_society_id' => 101, 'requested_amount' => '100.00',
    ]))['http'] === 503, 'Production env cannot disable clearance token requirement');

    $resMissingTok = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id' => 'M2-MISSING-HEADER', 'external_society_id' => 101, 'requested_amount' => '100.00',
    ], ''));
    $resBadTok = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id' => 'M2-WRONG-HEADER', 'external_society_id' => 101, 'requested_amount' => '100.00',
    ], 'invalid-service-secret'));
    assertTrue($resMissingTok['http'] === 401 && $resBadTok['http'] === 401, 'Missing or invalid service token must return 401');
    assertTrue(str_contains($resBadTok['raw'], $serviceToken) === false, 'Error response must never expose expected API token');

    $passLog[] = "7. Fail-closed GET auth, cross-society isolation, record scoping, Clearance Logs RBAC & API token security: PASS";

    // =========================================================================
    // 8. Independent Code Review Fixes Regression Checks (Issues #1 - #7)
    // =========================================================================
    $setSessionUser($treasurer101);

    // 8a. Sponsorship partial encrypted update preserves omitted encrypted fields
    $updEmailOnly = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'   => $spCsrf,
        'liaison_email' => 'updated-liaison@techcorp.my',
    ], 'POST'));
    assertTrue($updEmailOnly['http'] === 200, 'Partial email update must succeed');
    $decAfterEmail = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue(($decAfterEmail['json']['sensitive_details']['liaison_email'] ?? '') === 'updated-liaison@techcorp.my', 'Updated email must be decrypted');
    assertTrue(($decAfterEmail['json']['sensitive_details']['liaison_phone'] ?? '') === '012-7788990', 'Existing phone must survive email-only update');
    assertTrue(($decAfterEmail['json']['sensitive_details']['bank_account_number'] ?? '') === $plainBankAcct, 'Existing bank account must survive email-only update');

    $updPhoneOnly = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'   => $spCsrf,
        'liaison_phone' => '019-3344556',
    ], 'POST'));
    assertTrue($updPhoneOnly['http'] === 200, 'Partial phone update must succeed');
    $decAfterPhone = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue(($decAfterPhone['json']['sensitive_details']['liaison_email'] ?? '') === 'updated-liaison@techcorp.my', 'Email must survive phone-only update');
    assertTrue(($decAfterPhone['json']['sensitive_details']['liaison_phone'] ?? '') === '019-3344556', 'Phone must update');
    assertTrue(($decAfterPhone['json']['sensitive_details']['bank_account_number'] ?? '') === $plainBankAcct, 'Bank account must survive phone-only update');

    $updAcctOnly = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'         => $spCsrf,
        'bank_account_number' => '880011229944',
    ], 'POST'));
    assertTrue($updAcctOnly['http'] === 200, 'Partial bank account update must succeed');
    $decAfterAcct = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    $maskedAfterAcct = captureJsonController(fn () => $spCtrl->detail(['id' => $newSpId]));
    assertTrue(($decAfterAcct['json']['sensitive_details']['bank_account_number'] ?? '') === '880011229944', 'Bank account must update');
    assertTrue(($decAfterAcct['json']['sensitive_details']['liaison_email'] ?? '') === 'updated-liaison@techcorp.my', 'Email must survive bank-account update');
    assertTrue(($decAfterAcct['json']['sensitive_details']['liaison_phone'] ?? '') === '019-3344556', 'Phone must survive bank-account update');
    assertTrue(($maskedAfterAcct['json']['bank_account_masked'] ?? '') === '**** 9944', 'Masked bank account must reflect new last 4 digits');

    // Empty form strings WITHOUT clear_* flags must NOT accidentally clear existing encrypted/masked fields
    $updBlankStrings = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'         => $spCsrf,
        'liaison_email'       => '',
        'liaison_phone'       => '',
        'bank_name'           => '',
        'bank_account_number' => '',
    ], 'POST'));
    assertTrue($updBlankStrings['http'] === 200, 'Empty form submission without clear flags must succeed safely');
    $decAfterBlanks = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue(($decAfterBlanks['json']['sensitive_details']['liaison_email'] ?? '') === 'updated-liaison@techcorp.my', 'Empty string must not clear email');
    assertTrue(($decAfterBlanks['json']['sensitive_details']['liaison_phone'] ?? '') === '019-3344556', 'Empty string must not clear phone');
    assertTrue(($decAfterBlanks['json']['sensitive_details']['bank_account_number'] ?? '') === '880011229944', 'Empty string must not clear bank account');
    assertTrue(($decAfterBlanks['json']['bank_name'] ?? '') === 'Maybank', 'Empty string must not clear bank name');

    // Conflicting non-empty value + clear_* flag rejected cleanly (422)
    $updConflict = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'         => $spCsrf,
        'liaison_email'       => 'conflict@techcorp.my',
        'clear_liaison_email' => '1',
    ], 'POST'));
    assertTrue($updConflict['http'] === 422, 'Simultaneous value and clear flag must be rejected with 422');

    // Record prior IV before explicit field clears to prove fresh IV rotation on re-encryption
    $sponsorMapper->clearIdentityMap();
    $ivBeforeClearEmail = $sponsorMapper->findById($newSpId)->getSensitivePayloadIv();

    // Clear liaison_email explicitly -> preserves phone, bank_name, bank_account_number, rotates IV, clears masked email
    $clrEmailRes = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'         => $spCsrf,
        'clear_liaison_email' => '1',
    ], 'POST'));
    assertTrue($clrEmailRes['http'] === 200, 'Clearing liaison_email explicitly must succeed');
    $sponsorMapper->clearIdentityMap();
    $spAfterClrEmail = $sponsorMapper->findById($newSpId);
    assertTrue($spAfterClrEmail->getSensitivePayloadIv() !== $ivBeforeClearEmail, 'Re-encryption after clearing email must generate a fresh IV');
    assertTrue($spAfterClrEmail->getLiaisonEmailMasked() === null, 'Masked email must be cleared to null');
    assertTrue($spAfterClrEmail->getBankAccountMasked() === '**** 9944', 'Masked bank account must survive email clear');
    $decAfterClrEmail = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue(!array_key_exists('liaison_email', $decAfterClrEmail['json']['sensitive_details'] ?? []), 'liaison_email must be removed from encrypted payload');
    assertTrue(($decAfterClrEmail['json']['sensitive_details']['liaison_phone'] ?? '') === '019-3344556', 'liaison_phone must survive email clear');
    assertTrue(($decAfterClrEmail['json']['sensitive_details']['bank_account_number'] ?? '') === '880011229944', 'bank_account_number must survive email clear');

    // Clear bank_name explicitly -> clears bank_name without disturbing remaining encrypted payload
    $clrBankNameRes = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'     => $spCsrf,
        'clear_bank_name' => true,
    ], 'POST'));
    assertTrue($clrBankNameRes['http'] === 200, 'Clearing bank_name explicitly must succeed');
    $detailAfterBankClear = captureJsonController(fn () => $spCtrl->detail(['id' => $newSpId]));
    assertTrue($detailAfterBankClear['json']['bank_name'] === null, 'bank_name must be null after clear_bank_name');
    assertTrue($detailAfterBankClear['json']['bank_account_masked'] === '**** 9944', 'bank_account_masked must survive clear_bank_name');

    // Clear liaison_phone explicitly -> rotates IV and keeps bank_account_number
    $sponsorMapper->clearIdentityMap();
    $ivBeforeClearPhone = $sponsorMapper->findById($newSpId)->getSensitivePayloadIv();
    $clrPhoneRes = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'         => $spCsrf,
        'clear_liaison_phone' => 'true',
    ], 'POST'));
    assertTrue($clrPhoneRes['http'] === 200, 'Clearing liaison_phone explicitly must succeed');
    $sponsorMapper->clearIdentityMap();
    assertTrue($sponsorMapper->findById($newSpId)->getSensitivePayloadIv() !== $ivBeforeClearPhone, 'Re-encryption after clearing phone must generate a fresh IV');
    $decAfterClrPhone = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue(!array_key_exists('liaison_phone', $decAfterClrPhone['json']['sensitive_details'] ?? []), 'liaison_phone must be removed from encrypted payload');
    assertTrue(($decAfterClrPhone['json']['sensitive_details']['bank_account_number'] ?? '') === '880011229944', 'bank_account_number must survive phone clear');

    // Clear final remaining encrypted field (bank_account_number) -> clears ciphertext/iv/tag & masked account completely
    $clrAcctRes = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'               => $spCsrf,
        'clear_bank_account_number' => '1',
    ], 'POST'));
    assertTrue($clrAcctRes['http'] === 200, 'Clearing final encrypted field must succeed');
    $sponsorMapper->clearIdentityMap();
    $spAfterClrAll = $sponsorMapper->findById($newSpId);
    assertTrue($spAfterClrAll->getBankAccountMasked() === null, 'Masked bank account must be cleared to null');
    assertTrue(!$spAfterClrAll->hasEncryptedPayload(), 'Ciphertext, IV, and tag must all be null once all encrypted fields are cleared');
    assertTrue($spAfterClrAll->getSensitivePayloadCiphertext() === null && $spAfterClrAll->getSensitivePayloadIv() === null && $spAfterClrAll->getSensitivePayloadTag() === null, 'No stale GCM artifacts may remain');

    $detailAfterClrAll = captureJsonController(fn () => $spCtrl->detail(['id' => $newSpId]));
    assertTrue($detailAfterClrAll['json']['has_encrypted_data'] === false, 'Detail view must report no encrypted payload left');
    $decAfterClrAll = captureJsonController(fn () => $spCtrl->decryptSensitive(['id' => $newSpId], ['_csrf_token' => $spDecCsrf], 'POST'));
    assertTrue($decAfterClrAll['http'] === 200 && ($decAfterClrAll['json']['sensitive_details'] ?? null) === [], 'Decrypting empty sponsorship payload must safely return []');

    // Safe handling on already-empty payload: repeating clear or setting bank_name only must succeed
    $safeEmptyRepeat = captureJsonController(fn () => $spCtrl->update(['id' => $newSpId], [
        '_csrf_token'         => $spCsrf,
        'clear_liaison_email' => '1',
        'bank_name'           => 'Public Bank',
    ], 'POST'));
    assertTrue($safeEmptyRepeat['http'] === 200, 'Updating/clearing with already-empty encrypted payload must succeed cleanly');

    // 8b. Budget partial category update cap enforcement & foreign line-item ID rejection
    $resPartialOver = captureJsonController(fn () => $budgetCtrl->update(['id' => $newBudgetId], [
        '_csrf_token' => $budgetCsrf,
        'line_items'  => [
            ['id' => $line1Id, 'category_name' => 'Venue & AV', 'allocated_amount' => '1100.00'], // 1100 + retained 1000 = 2100 > 2000!
        ],
    ], 'POST'));
    assertTrue($resPartialOver['http'] === 409, 'Partial category update exceeding total cap with retained lines must return 409');

    $resAddOver = captureJsonController(fn () => $budgetCtrl->update(['id' => $newBudgetId], [
        '_csrf_token' => $budgetCsrf,
        'line_items'  => [
            ['category_name' => 'Extra Snacks', 'allocated_amount' => '100.00'], // 1000 + 1000 + 100 > 2000!
        ],
    ], 'POST'));
    assertTrue($resAddOver['http'] === 409, 'Adding new line item over retained sum must return 409');

    $foreignLineItems = (new BudgetLineItemMapper($db))->findByEventBudgetId(1);
    $foreignLineId = (int) $foreignLineItems[0]->getId();
    $resForeignLine = captureJsonController(fn () => $budgetCtrl->update(['id' => $newBudgetId], [
        '_csrf_token' => $budgetCsrf,
        'line_items'  => [
            ['id' => $foreignLineId, 'category_name' => 'Hijack Foreign Line', 'allocated_amount' => '100.00'],
        ],
    ], 'POST'));
    assertTrue($resForeignLine['http'] === 422, 'Submitting a foreign event line_item ID must return 422');

    // Valid partial update (lower line 1 to 900 leaving line 2 retained at 1000, + new 100 Contingency = 2000)
    $resPartialValid = captureJsonController(fn () => $budgetCtrl->update(['id' => $newBudgetId], [
        '_csrf_token' => $budgetCsrf,
        'line_items'  => [
            ['id' => $line1Id, 'category_name' => 'Venue & AV', 'allocated_amount' => '900.00'],
            ['category_name' => 'Contingency', 'allocated_amount' => '100.00'],
        ],
    ], 'POST'));
    assertTrue($resPartialValid['http'] === 200, 'Valid partial + new category update must succeed');
    $detailMerged = captureJsonController(fn () => $budgetCtrl->detail(['id' => $newBudgetId]));
    assertTrue(count($detailMerged['json']['line_items'] ?? []) === 3, 'Retained line 2 must be preserved alongside updated line 1 and new line 3');

    // 8c. Concurrent sign-off locking & Financial Clearance duplicate-key race recovery
    $signoffMapper = new ReconciliationSignoffMapper($db);
    $lockedSig = $signoffMapper->findLatestByScopeForUpdate(1, $newBudgetId);
    assertTrue($lockedSig !== null && $lockedSig->getAuditStatus() === 'advisor_endorsed', 'findLatestByScopeForUpdate must return locked signoff');

    // Simulate second simultaneous Treasurer click on already-signed scope
    $dupSig = captureJsonController(fn () => $reportCtrl->signOff([], [
        '_csrf_token' => $reportCsrf,
        'scope'       => (string) $newBudgetId,
    ], 'POST'));
    assertTrue($dupSig['http'] === 409, 'Duplicate Treasurer sign-off must be blocked with 409');

    // Trigger genuine MySQL unique-key race (SQLSTATE 23000) on existing $reqId1 via spy mapper bypassing pre-check
    $raceSpyLogMapper = new class($db) extends ClearanceApiLogMapper {
        private bool $firstLookup = true;
        public function findByRequestId(string $requestId): ?ClearanceApiLog
        {
            if ($this->firstLookup) {
                $this->firstLookup = false;
                return null; // Simulate two simultaneous requests both passing initial lookup before commit
            }
            return parent::findByRequestId($requestId);
        }
    };
    $raceService = new FinancialClearanceService($db, $accountMapper, $raceSpyLogMapper);
    $raceReplay = $raceService->evaluateClearance([
        'request_id'          => $reqId1,
        'external_society_id' => 101,
        'requested_amount'    => '5000.00',
    ]);
    assertTrue(($raceReplay['idempotent_replay'] ?? false) === true && $raceReplay['decision_status'] === 'approved', 'Concurrent MySQL unique-key collision on matching payload must recover cleanly as idempotent replay');

    $clrSocietyMismatch = captureJsonController(fn () => $apiCtrl->financialClearance([], [
        'request_id'          => $reqId1,
        'external_society_id' => 102,
        'requested_amount'    => '5000.00',
    ], $serviceToken));
    assertTrue($clrSocietyMismatch['http'] === 409, 'Reusing request_id with different external_society_id must fail with 409');

    // 8d. Consistent invalid report scope validation (HTTP 422 across HTML, JSON, CSV, SignOff)
    foreach (['abc', '-5', '0', '999999'] as $badScope) {
        $_GET['scope'] = $badScope;
        $badHtml = captureJsonController(fn () => $reportCtrl->index());
        $badCsv = captureJsonController(fn () => $reportCtrl->exportCsv());
        unset($_GET['scope']);
        $badJson = captureJsonController(fn () => $reportCtrl->scopeJson(['scope' => $badScope]));
        $badSign = captureJsonController(fn () => $reportCtrl->signOff([], ['_csrf_token' => $reportCsrf, 'scope' => $badScope], 'POST'));
        assertTrue($badHtml['http'] === 422, "Report HTML invalid scope '{$badScope}' must return 422, got " . $badHtml['http']);
        assertTrue($badCsv['http'] === 422, "Report CSV invalid scope '{$badScope}' must return 422, got " . $badCsv['http']);
        assertTrue($badJson['http'] === 422, "Report JSON invalid scope '{$badScope}' must return 422, got " . $badJson['http']);
        assertTrue($badSign['http'] === 422, "Report SignOff invalid scope '{$badScope}' must return 422, got " . $badSign['http']);
    }

    // 8e. Standardized invalid claim ID HTTP 400 across ALL ClaimController endpoints
    foreach (['invalid', '0', '-2'] as $badId) {
        assertTrue(captureJsonController(fn () => $claimCtrl->detail(['id' => $badId]))['http'] === 400, "Claim detail invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->uploadReceipt(['id' => $badId], ['_csrf_token' => $claimCsrf], null, 'POST'))['http'] === 400, "Claim uploadReceipt invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->approve(['id' => $badId], ['_csrf_token' => $claimCsrf], 'POST'))['http'] === 400, "Claim approve invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->requestAmendment(['id' => $badId], ['_csrf_token' => $claimCsrf], 'POST'))['http'] === 400, "Claim requestAmendment invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->reject(['id' => $badId], ['_csrf_token' => $claimCsrf], 'POST'))['http'] === 400, "Claim reject invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->resubmit(['id' => $badId], ['_csrf_token' => $claimCsrf], null, 'POST'))['http'] === 400, "Claim resubmit invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->reimburse(['id' => $badId], ['_csrf_token' => $claimCsrf], 'POST'))['http'] === 400, "Claim reimburse invalid id '{$badId}' must return 400");
        assertTrue(captureJsonController(fn () => $claimCtrl->decryptPayout(['id' => $badId], ['_csrf_token' => $claimDecCsrf], 'POST'))['http'] === 400, "Claim decryptPayout invalid id '{$badId}' must return 400");
    }

    // 8f. Upload authorization order: unauthorized resubmit/closed-claim upload must NEVER move temp file to disk
    $storageBeforeDeniedUpload = scandir($storageDir) ?: [];
    $unauthUpload1 = makeTempReceipt(validPngFixture(), 'should_not_move.png', 'image/png', $tempUploadFiles);
    $resClosedUpload = captureJsonController(fn () => $claimCtrl->uploadReceipt(['id' => $newClaimId], ['_csrf_token' => $claimCsrf], $unauthUpload1, 'POST'));
    assertTrue($resClosedUpload['http'] === 409, 'Upload to reimbursed claim must return 409');
    assertTrue(is_file($unauthUpload1['tmp_name']), 'Temp upload must NOT be moved/consumed on rejected upload');

    $unauthUpload2 = makeTempReceipt(validPngFixture(), 'non_owner_resubmit.png', 'image/png', $tempUploadFiles);
    // Treasurer trying to resubmit claim #3 (amendment_requested owned by user 502) with file must return 403 without writing to storage/
    $resNonOwnerResubmit = captureJsonController(fn () => $claimCtrl->resubmit(['id' => 3], ['_csrf_token' => $claimCsrf], $unauthUpload2, 'POST'));
    assertTrue($resNonOwnerResubmit['http'] === 403, 'Non-owner resubmit must return 403');
    assertTrue(is_file($unauthUpload2['tmp_name']), 'Temp upload must NOT be written/moved to disk when resubmit authorization fails');
    assertTrue((scandir($storageDir) ?: []) === $storageBeforeDeniedUpload, 'storage/receipts/ must stay completely untouched after failed upload auth checks');

    $passLog[] = "8. Code Review Hardening (partial encryption merge, partial budget caps, concurrent races, scope 422, claim ID 400, upload auth order, clearance payload conflict): PASS";
} finally {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    foreach ($tempUploadFiles as $tmpFile) {
        if (is_file($tmpFile)) {
            @unlink($tmpFile);
        }
    }
    // Remove any physical receipt files written during this test run
    if (is_dir($storageDir)) {
        $afterFiles = scandir($storageDir) ?: [];
        foreach ($afterFiles as $f) {
            if (!in_array($f, $baselineStorageFiles, true) && $f !== '.' && $f !== '..' && $f !== '.gitkeep' && $f !== '.htaccess') {
                $full = $storageDir . DIRECTORY_SEPARATOR . $f;
                if (is_file($full)) {
                    @unlink($full);
                }
            }
        }
    }
}

// Verify seeded baseline restored cleanly after rollback
$finalBalance = $accountMapper->calculateCurrentBalance($accountMapper->findById(1));
assertTrue($finalBalance === '19565.00', 'Rolled back database must restore RM 19,565.00, got ' . $finalBalance);

foreach ($passLog as $line) {
    echo $line . "\n";
}
echo "ALL STAGE 3 END-TO-END VERIFICATION CHECKS PASSED (0 permanent records/files retained).\n";
