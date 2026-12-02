<?php
/**
 * TARHub CLI Verification Suite for Stage 2:
 * State Pattern, Secure Receipt Storage, AES-256-GCM Encryption,
 * CSRF Tokens, Hardened Session Policy, and RBAC Authorization.
 *
 * Strictly CLI-only. Wraps database tests in rolled-back transactions and
 * deletes all temporary test files so zero permanent records or files remain.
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

use App\Controllers\ReceiptController;
use App\Entities\ClaimReceipt;
use App\Entities\ExpenseClaim;
use App\Entities\Sponsorship;
use App\Mappers\ClaimReceiptMapper;
use App\Mappers\ClaimStatusHistoryMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\SponsorshipMapper;
use App\Security\AesGcmEncryptionService;
use App\Security\AuthenticatedUser;
use App\Security\AuthenticationException;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use App\Security\EncryptionKeyProvider;
use App\Security\SessionIdentityProvider;
use App\Security\SocietyContextResolver;
use App\Services\ClaimWorkflowService;
use App\Services\ReceiptStorageService;
use App\Services\SensitiveFinancialDataService;
use App\States\AmendmentRequestedState;
use App\States\ApprovedState;
use App\States\ReimbursedState;
use App\States\RejectedState;
use App\States\SubmittedState;
use Core\CsrfTokenManager;
use Core\CsrfValidationException;
use Core\Database;
use Core\SessionManager;

$dbConfig = require TARHUB_ROOT . '/config/database.php';
$db = new Database($dbConfig);

$claimMapper = new ExpenseClaimMapper($db);
$historyMapper = new ClaimStatusHistoryMapper($db);
$receiptMapper = new ClaimReceiptMapper($db);
$sponsorshipMapper = new SponsorshipMapper($db);

$treasurerActor = new AuthenticatedUser(501, AuthenticatedUser::ROLE_TREASURER, 'Tan Mei Ling', 101);
$presidentActor = new AuthenticatedUser(508, AuthenticatedUser::ROLE_PRESIDENT, 'Society President', 101);
$claimantActor = new AuthenticatedUser(502, AuthenticatedUser::ROLE_COMMITTEE, 'Ahmad Danial', 101);
$unrelatedMember = new AuthenticatedUser(999, AuthenticatedUser::ROLE_COMMITTEE, 'Unrelated Member', 101);
$otherSocietyTreasurer = new AuthenticatedUser(701, AuthenticatedUser::ROLE_TREASURER, 'Robotics Treasurer', 102);
$noSocietyTreasurer = new AuthenticatedUser(702, AuthenticatedUser::ROLE_TREASURER, 'Unscoped Treasurer', null);

$societyResolver = SocietyContextResolver::fromDatabase($db);
$tempFilesToCleanup = [];
$storedReceiptsToCleanup = [];
$receiptStorage = new ReceiptStorageService($receiptMapper, null, null, $societyResolver);

function assertThrows(string $expectedClass, callable $fn, string $label): void
{
    try {
        $fn();
    } catch (Throwable $e) {
        if ($e instanceof $expectedClass) {
            return;
        }
        throw new AssertionError(
            sprintf('%s: expected %s, got %s (%s)', $label, $expectedClass, get_class($e), $e->getMessage())
        );
    }
    throw new AssertionError(sprintf('%s: expected %s, no exception thrown.', $label, $expectedClass));
}

function makeTempUploadFile(string $bytes, array &$tracker): string
{
    $tmp = tempnam(sys_get_temp_dir(), 'tarhub_test_');
    if ($tmp === false) {
        throw new RuntimeException('Failed to create temp test file.');
    }
    file_put_contents($tmp, $bytes);
    $tracker[] = $tmp;
    return $tmp;
}

function buildValidPdfBytes(): string
{
    return "%PDF-1.4\n1 0 obj<</Type/Catalog/Pages 2 0 R>>endobj\n2 0 obj<</Type/Pages/Count 0>>endobj\ntrailer<</Root 1 0 R>>\n%%EOF\n";
}

function buildValidPng1x1Bytes(): string
{
    $pngChunk = static function (string $type, string $data): string {
        $len = pack('N', strlen($data));
        $crc = pack('N', crc32($type . $data));
        return $len . $type . $data . $crc;
    };

    $ihdr = pack('NNCCCCC', 1, 1, 8, 2, 0, 0, 0);
    $idat = gzcompress("\x00\xFF\x00\x00");
    return "\x89PNG\r\n\x1a\n"
        . $pngChunk('IHDR', $ihdr)
        . $pngChunk('IDAT', (string) $idat)
        . $pngChunk('IEND', '');
}

function buildValidJpeg1x1Bytes(): string
{
    // Standard minimal valid 1x1 baseline JPEG image
    $b64 = '/9j/4AAQSkZJRgABAQEASABIAAD/2wBDAP//////////////////////////////////////////////////////////////////////////////////////'
        . 'wgALCAABAAEBAREA/8QAFBABAAAAAAAAAAAAAAAAAAAAAP/aAAgBAQABPxA=';
    $raw = base64_decode($b64, true);
    assert(is_string($raw), 'Valid JPEG fixture decoding failed');
    return $raw;
}

try {
    // =========================================================================
    // 1. State Pattern Hydration & Valid/Invalid Transitions + Transaction Audit
    // =========================================================================
    $seededClaims = $claimMapper->findAll('id ASC');
    $statusToClass = [
        ExpenseClaim::STATUS_SUBMITTED           => SubmittedState::class,
        ExpenseClaim::STATUS_AMENDMENT_REQUESTED => AmendmentRequestedState::class,
        ExpenseClaim::STATUS_APPROVED            => ApprovedState::class,
        ExpenseClaim::STATUS_REJECTED            => RejectedState::class,
        ExpenseClaim::STATUS_REIMBURSED          => ReimbursedState::class,
    ];
    foreach ($seededClaims as $sc) {
        $expectedStateClass = $statusToClass[$sc->getStatus()];
        assert($sc->getState() instanceof $expectedStateClass, 'Hydrated ExpenseClaim must instantiate ' . $expectedStateClass);
    }
    echo "1. State hydration across all 5 seeded claim states: PASS\n";

    // Test real standalone transaction rollback when ClaimWorkflowService encounters failure
    $freshClaimBeforeFail = $claimMapper->findById(1);
    assert($freshClaimBeforeFail instanceof ExpenseClaim);
    $initialStatus = $freshClaimBeforeFail->getStatus();
    $initialHistoryCount = count($historyMapper->findByExpenseClaimId(1));

    // Self-approval test on standalone call (Treasurer userId === claimant_user_id)
    $selfTreasurer = new AuthenticatedUser(502, AuthenticatedUser::ROLE_TREASURER, 'Self-Approver Attempt', 101);
    $workflow = new ClaimWorkflowService($db, $claimMapper, $historyMapper);
    assertThrows(AuthorizationException::class, static fn () => $workflow->approve($freshClaimBeforeFail, 'Self approve attempt', $selfTreasurer), 'Workflow self-approval check');
    assertThrows(DomainException::class, static fn () => $freshClaimBeforeFail->approve(502, 'Direct entity self-approve'), 'Entity direct self-approval check');
    assertThrows(AuthorizationException::class, static fn () => $workflow->approve($freshClaimBeforeFail, 'Member try', $unrelatedMember), 'Non-treasurer approval check');

    $claimMapper->clearIdentityMap();
    $reloadedAfterFail = $claimMapper->findById(1);
    assert($reloadedAfterFail !== null && $reloadedAfterFail->getStatus() === $initialStatus);
    assert(count($historyMapper->findByExpenseClaimId(1)) === $initialHistoryCount);

    // Mid-transaction atomic rollback test: ClaimStatusHistory insert failure must revert ExpenseClaim update
    $failingHistoryMapper = new class ($db) extends ClaimStatusHistoryMapper {
        public function insert(\Core\BaseEntity $entity): int
        {
            throw new RuntimeException('Simulated audit history failure for transaction rollback test.');
        }
    };
    $atomicWorkflow = new ClaimWorkflowService($db, $claimMapper, $failingHistoryMapper);
    assertThrows(
        RuntimeException::class,
        static fn () => $atomicWorkflow->approve($reloadedAfterFail, 'Mid-tx rollback test', $treasurerActor),
        'Mid-transaction history failure must throw and trigger rollback'
    );
    assert(!$db->inTransaction(), 'Transaction must no longer be active after rollback');
    $claimMapper->clearIdentityMap();
    $afterAtomicFail = $claimMapper->findById(1);
    assert($afterAtomicFail !== null && $afterAtomicFail->getStatus() === $initialStatus, 'ExpenseClaim status must roll back cleanly');
    assert(count($historyMapper->findByExpenseClaimId(1)) === $initialHistoryCount);
    echo "2. Self-approval, role restriction, and standalone transaction rollback: PASS\n";

    // State Pattern bypass prevention checks
    $draftBypass = new ExpenseClaim();
    assertThrows(LogicException::class, static fn () => $draftBypass->setStatus(ExpenseClaim::STATUS_APPROVED), 'New claim cannot start in approved state');
    $hydratedRejected = $claimMapper->findById(6); // CLM-2026-031, rejected
    assert($hydratedRejected instanceof ExpenseClaim && $hydratedRejected->getState() instanceof RejectedState);
    assertThrows(LogicException::class, static fn () => $hydratedRejected->setStatus(ExpenseClaim::STATUS_APPROVED), 'Direct setStatus() blocked on hydrated claim');
    assertThrows(LogicException::class, static fn () => $hydratedRejected->setState(new ApprovedState()), 'Direct setState() bypass blocked on hydrated claim');
    assertThrows(LogicException::class, static fn () => $hydratedRejected->hydrateStatus(ExpenseClaim::STATUS_APPROVED), 'Re-hydrating status blocked');

    // Cross-society and missing-society review checks
    assertThrows(AuthorizationException::class, static fn () => $workflow->approve($freshClaimBeforeFail, 'Cross society', $otherSocietyTreasurer), 'Cross-society Treasurer denied');
    assertThrows(AuthorizationException::class, static fn () => $workflow->approve($freshClaimBeforeFail, 'No society', $noSocietyTreasurer), 'Unscoped Treasurer denied (fail closed)');

    // Fail closed when target claim lacks resolvable society context
    $noResolverWorkflow = new ClaimWorkflowService($db, $claimMapper, $historyMapper, null, new SocietyContextResolver());
    assertThrows(AuthorizationException::class, static fn () => $noResolverWorkflow->approve($freshClaimBeforeFail, 'Missing resolver', $treasurerActor), 'Missing target society context fails closed');

    // Stale-entity concurrent transition & double reimbursement prevention inside rolled-back TX
    $db->beginTransaction();
    try {
        $concClaim = new ExpenseClaim();
        $concClaim->setClaimCode('CLM-CONC-905');
        $concClaim->setEventBudgetId(1);
        $concClaim->setBudgetLineItemId(2);
        $concClaim->setClaimantUserId(502);
        $concClaim->setClaimantNameSnapshot('Concurrency Test');
        $concClaim->setTitle('Concurrent Stale Entity Race Test');
        $concClaim->setCategoryLabel('Catering & Refreshments');
        $concClaim->setAmount('75.00');
        $concId = $claimMapper->insert($concClaim);

        $claimMapper->clearIdentityMap();
        $staleSubmittedA = $claimMapper->findById($concId);
        $claimMapper->clearIdentityMap();
        $staleSubmittedB = $claimMapper->findById($concId);
        assert($staleSubmittedA instanceof ExpenseClaim && $staleSubmittedB instanceof ExpenseClaim && $staleSubmittedA !== $staleSubmittedB);

        // A approves first -> DB transitions to approved
        $workflow->approve($staleSubmittedA, 'First approval', $treasurerActor);
        $countAfterFirstApprove = count($historyMapper->findByExpenseClaimId($concId));
        assert($countAfterFirstApprove === 1);

        // Stale entity B (still thinking status=submitted) tries duplicate approve -> MUST reject!
        assertThrows(
            DomainException::class,
            static fn () => $workflow->approve($staleSubmittedB, 'Stale duplicate approval', $treasurerActor),
            'Stale entity duplicate approve rejected'
        );
        assert(count($historyMapper->findByExpenseClaimId($concId)) === 1, 'Duplicate approval must not insert history');

        // Prepare two stale approved copies to test double-reimbursement prevention
        $claimMapper->clearIdentityMap();
        $staleApprovedA = $claimMapper->findById($concId);
        $claimMapper->clearIdentityMap();
        $staleApprovedB = $claimMapper->findById($concId);
        assert($staleApprovedA instanceof ExpenseClaim && $staleApprovedB instanceof ExpenseClaim);

        $workflow->markReimbursed($staleApprovedA, 'First reimbursement', $treasurerActor);
        $countAfterReimburse = count($historyMapper->findByExpenseClaimId($concId));
        assert($countAfterReimburse === 2);

        assertThrows(
            DomainException::class,
            static fn () => $workflow->markReimbursed($staleApprovedB, 'Duplicate reimbursement', $treasurerActor),
            'Stale double reimbursement rejected'
        );
        assert(count($historyMapper->findByExpenseClaimId($concId)) === 2, 'Double reimbursement must not insert history');

        // Verify expected-status mismatch in mapper throws loudly
        assertThrows(
            RuntimeException::class,
            static fn () => $claimMapper->updateWithExpectedStatus($staleApprovedA, ExpenseClaim::STATUS_APPROVED),
            'updateWithExpectedStatus must reject when DB row does not match expected status'
        );
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $claimMapper->clearIdentityMap();
    }

    // Full valid workflow & invalid transition tests inside rolled-back DB transaction
    $db->beginTransaction();
    try {
        $testClaim = new ExpenseClaim();
        $testClaim->setClaimCode('CLM-TEST-901');
        $testClaim->setEventBudgetId(1);
        $testClaim->setBudgetLineItemId(2);
        $testClaim->setClaimantUserId(502);
        $testClaim->setClaimantNameSnapshot('Test Claimant');
        $testClaim->setTitle('Stage 2 State Lifecycle Test');
        $testClaim->setCategoryLabel('Catering & Refreshments');
        $testClaim->setAmount('150.00');
        $testClaim->setStatus(ExpenseClaim::STATUS_SUBMITTED);
        $testClaimId = $claimMapper->insert($testClaim);

        // Submitted -> cannot reimburse directly or resubmit
        assertThrows(DomainException::class, static fn () => $workflow->markReimbursed($testClaim, 'Premature reimburse', $treasurerActor), 'Submitted cannot transition to reimbursed');
        assertThrows(DomainException::class, static fn () => $workflow->resubmit($testClaim, 'Not requested', $claimantActor), 'Submitted cannot resubmit');

        // Submitted -> Amendment Requested -> Resubmit -> Submitted
        $workflow->requestAmendment($testClaim, 'Please attach legible tax invoice.', $treasurerActor);
        assert($testClaim->getStatus() === ExpenseClaim::STATUS_AMENDMENT_REQUESTED);
        assert($testClaim->getState() instanceof AmendmentRequestedState);
        assertThrows(DomainException::class, static fn () => $workflow->approve($testClaim, 'Skip resubmit', $treasurerActor), 'AmendmentRequested cannot approve directly');

        $workflow->resubmit($testClaim, 'Uploaded clear itemized PDF invoice.', $claimantActor);
        assert($testClaim->getStatus() === ExpenseClaim::STATUS_SUBMITTED);
        assert($testClaim->getState() instanceof SubmittedState);

        // Submitted -> Approved -> Reimbursed
        $workflow->approve($testClaim, 'Verified tax invoice.', $treasurerActor);
        assert($testClaim->getStatus() === ExpenseClaim::STATUS_APPROVED);
        assert($testClaim->getState() instanceof ApprovedState);
        assertThrows(DomainException::class, static fn () => $workflow->reject($testClaim, 'Too late', $treasurerActor), 'Approved cannot be rejected');

        $workflow->markReimbursed($testClaim, 'DuitNow batch payout.', $treasurerActor);
        assert($testClaim->getStatus() === ExpenseClaim::STATUS_REIMBURSED);
        assert($testClaim->getState() instanceof ReimbursedState);
        assert($testClaim->getAllowedTransitions() === [], 'Reimbursed must have zero transitions');

        // Terminal Reimbursed cannot be reopened
        assertThrows(DomainException::class, static fn () => $workflow->approve($testClaim, 'Reopen', $treasurerActor), 'Reimbursed cannot approve');
        assertThrows(DomainException::class, static fn () => $workflow->requestAmendment($testClaim, 'Reopen', $treasurerActor), 'Reimbursed cannot reopen');
        assertThrows(DomainException::class, static fn () => $workflow->markReimbursed($testClaim, 'Double pay', $treasurerActor), 'Reimbursed cannot double-pay');

        // Reload persisted entity + history
        $claimMapper->clearIdentityMap();
        $persistedClaim = $claimMapper->findById($testClaimId);
        assert($persistedClaim instanceof ExpenseClaim && $persistedClaim->getState() instanceof ReimbursedState);
        $historyRows = $historyMapper->findByExpenseClaimId($testClaimId);
        assert(count($historyRows) === 4, 'Expected 4 persisted ClaimStatusHistory entries');

        // Rejected terminal state cannot be approved or reopened
        $rejClaim = new ExpenseClaim();
        $rejClaim->setClaimCode('CLM-TEST-902');
        $rejClaim->setEventBudgetId(1);
        $rejClaim->setClaimantUserId(502);
        $rejClaim->setClaimantNameSnapshot('Test Claimant');
        $rejClaim->setTitle('Rejected Terminal Test');
        $rejClaim->setCategoryLabel('Catering & Refreshments');
        $rejClaim->setAmount('50.00');
        $claimMapper->insert($rejClaim);
        $workflow->reject($rejClaim, 'Duplicate receipt submitted.', $treasurerActor);
        assert($rejClaim->getState() instanceof RejectedState);
        assert($rejClaim->getAllowedTransitions() === []);
        assertThrows(DomainException::class, static fn () => $workflow->approve($rejClaim, 'Override reject', $treasurerActor), 'Rejected cannot be approved');
        assertThrows(DomainException::class, static fn () => $workflow->resubmit($rejClaim, 'Reopen', $claimantActor), 'Rejected cannot be reopened');
        assertThrows(DomainException::class, static fn () => $workflow->markReimbursed($rejClaim, 'Pay rejected', $treasurerActor), 'Rejected cannot be reimbursed');
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $claimMapper->clearIdentityMap();
    }
    echo "3. State Pattern lifecycle, invalid transitions, rejected/reimbursed lock, history audit: PASS\n";

    // =========================================================================
    // 2. Threat 1: Secure Receipt Uploads, Random Names, Demo Handling & Access
    // =========================================================================
    $pendingClaim = $claimMapper->findById(1); // CLM-2026-042, claimant_user_id=502, status=submitted
    assert($pendingClaim instanceof ExpenseClaim);

    // 2a. Valid PDF, JPEG, PNG uploads inside rolled-back DB transaction + cleaned disk files
    $db->beginTransaction();
    try {
        $pdfPath = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
        $jpgPath = makeTempUploadFile(buildValidJpeg1x1Bytes(), $tempFilesToCleanup);
        $pngPath = makeTempUploadFile(buildValidPng1x1Bytes(), $tempFilesToCleanup);

        $rPdf1 = $receiptStorage->storeUploadedReceipt($pendingClaim, [
            'name' => '../../malicious_path/tax_invoice_01.pdf',
            'type' => 'application/pdf',
            'tmp_name' => $pdfPath,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($pdfPath),
        ], $claimantActor, ['merchant_name' => 'Test Merchant'], false);
        $storedReceiptsToCleanup[] = $rPdf1;

        $pdfPath2 = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
        $rPdf2 = $receiptStorage->storeUploadedReceipt($pendingClaim, [
            'name' => 'tax_invoice_01.pdf',
            'type' => 'application/pdf',
            'tmp_name' => $pdfPath2,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($pdfPath2),
        ], $claimantActor, [], false);
        $storedReceiptsToCleanup[] = $rPdf2;

        $rJpg = $receiptStorage->storeUploadedReceipt($pendingClaim, [
            'name' => 'camera_scan.jpg',
            'type' => 'image/jpeg',
            'tmp_name' => $jpgPath,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($jpgPath),
        ], $claimantActor, [], false);
        $storedReceiptsToCleanup[] = $rJpg;

        $rPng = $receiptStorage->storeUploadedReceipt($pendingClaim, [
            'name' => 'ewallet_slip.png',
            'type' => 'image/png',
            'tmp_name' => $pngPath,
            'error' => UPLOAD_ERR_OK,
            'size' => filesize($pngPath),
        ], $claimantActor, [], false);
        $storedReceiptsToCleanup[] = $rPng;

        assert(preg_match('/^[a-f0-9]{32}\.pdf$/', (string) $rPdf1->getStoredFilename()) === 1);
        assert($rPdf1->getStoredFilename() !== $rPdf2->getStoredFilename(), 'Stored random filenames must be unique');
        assert($rPdf1->getOriginalFilename() === 'tax_invoice_01.pdf', 'Path traversal prefixes must be stripped from display filename');
        assert($rJpg->getMimeType() === 'image/jpeg' && preg_match('/^[a-f0-9]{32}\.jpg$/', (string) $rJpg->getStoredFilename()) === 1);
        assert($rPng->getMimeType() === 'image/png' && preg_match('/^[a-f0-9]{32}\.png$/', (string) $rPng->getStoredFilename()) === 1);
        assert(is_file(TARHUB_ROOT . '/storage/receipts/' . $rPdf1->getStoredFilename()));

        // Authorized access resolves download cleanly with non-disclosing download_name and no path leak
        $resolvedOwner = $receiptStorage->authorizeAndResolveDownload($rPdf1, $pendingClaim, $claimantActor);
        assert($resolvedOwner['available'] === true && !str_contains($resolvedOwner['download_name'], (string) $rPdf1->getStoredFilename()));
        assert(!array_key_exists('internal_path', $resolvedOwner) && !array_key_exists('physical_path', $resolvedOwner));

        // ReceiptController streams real PDF bytes cleanly for authorized owner without leaking path
        $ownerSessionLive = ['tarhub_auth' => ['user_id' => 502, 'role' => 'committee', 'display_name' => 'Ahmad Danial', 'society_id' => 101]];
        $ownerAuthLive = new AuthorizationService(new SessionIdentityProvider($ownerSessionLive));
        $ownerControllerLive = new ReceiptController($db, $ownerAuthLive, $receiptStorage, $receiptMapper, $claimMapper, $societyResolver);
        ob_start();
        $ownerControllerLive->show(['id' => (string) $rPdf1->getId()], true);
        $streamedPdf = (string) ob_get_clean();
        assert($streamedPdf === buildValidPdfBytes(), 'Authorized controller stream must match exact uploaded PDF bytes');

        // Inactive receipt must be denied cleanly
        $rPdf1->setIsActive(false);
        $receiptMapper->update($rPdf1);
        assertThrows(
            AuthorizationException::class,
            static fn () => $receiptStorage->authorizeAndResolveDownload($rPdf1, $pendingClaim, $treasurerActor),
            'Inactive receipt download denied'
        );
        ob_start();
        $ownerControllerLive->show(['id' => (string) $rPdf1->getId()], false);
        $inactiveJson = (string) ob_get_clean();
        assert(str_contains($inactiveJson, 'Inactive receipt attachments cannot be downloaded'), 'Controller denies inactive receipt');

        // Cross-society and missing-society receipt access / upload denied
        assertThrows(
            AuthorizationException::class,
            static fn () => $receiptStorage->authorizeAndResolveDownload($rPdf1, $pendingClaim, $otherSocietyTreasurer),
            'Cross-society Treasurer denied receipt download'
        );
        assertThrows(
            AuthorizationException::class,
            static fn () => $receiptStorage->authorizeAndResolveDownload($rPdf1, $pendingClaim, $noSocietyTreasurer),
            'Missing society Treasurer denied receipt download'
        );
        $crossUploadPath = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
        assertThrows(
            AuthorizationException::class,
            static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
                'name' => 'cross_society.pdf',
                'tmp_name' => $crossUploadPath,
                'error' => UPLOAD_ERR_OK,
            ], $otherSocietyTreasurer, [], false),
            'Cross-society upload denied'
        );

        // Unauthorized third-party member (same society) denied
        assertThrows(
            AuthorizationException::class,
            static fn () => $receiptStorage->authorizeAndResolveDownload($rPdf1, $pendingClaim, $unrelatedMember),
            'Unrelated member must not download another user receipt'
        );

        // Unauthenticated user denied
        assertThrows(
            AuthenticationException::class,
            static fn () => $receiptStorage->authorizeAndResolveDownload($rPdf1, $pendingClaim, null),
            'Unauthenticated user must not download receipt'
        );
    } finally {
        foreach ($storedReceiptsToCleanup as $sr) {
            $receiptStorage->removePhysicalFileIfPresent($sr);
        }
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $receiptMapper->clearIdentityMap();
    }
    echo "4. Valid PDF/JPEG/PNG upload, CSPRNG filenames, outside webroot, and auth access checks: PASS\n";

    // 2b. Reject disguised PHP payload, double extensions, spoofed MIME, oversized >5MB, upload errors, unverified HTTP tmp
    $fakePhpAsJpg = makeTempUploadFile('<?php echo "pwned"; ?>', $tempFilesToCleanup);
    assertThrows(InvalidArgumentException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'receipt.jpg',
        'type' => 'image/jpeg',
        'tmp_name' => $fakePhpAsJpg,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($fakePhpAsJpg),
    ], $claimantActor, [], false), 'Disguised PHP file rejected');

    $validPdfDoubleExt = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
    assertThrows(InvalidArgumentException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'invoice.php.pdf',
        'type' => 'application/pdf',
        'tmp_name' => $validPdfDoubleExt,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($validPdfDoubleExt),
    ], $claimantActor, [], false), 'Double .php.pdf filename rejected');

    $validPdfEvilExt = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
    assertThrows(InvalidArgumentException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'invoice.php',
        'type' => 'application/pdf',
        'tmp_name' => $validPdfEvilExt,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($validPdfEvilExt),
    ], $claimantActor, [], false), 'PHP extension rejected even with PDF content');

    $oversizedPdf = makeTempUploadFile(buildValidPdfBytes() . str_repeat('A', ClaimReceipt::MAX_SIZE_BYTES), $tempFilesToCleanup);
    assertThrows(InvalidArgumentException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'huge.pdf',
        'type' => 'application/pdf',
        'tmp_name' => $oversizedPdf,
        'error' => UPLOAD_ERR_OK,
        'size' => 1024, // spoofed small client size must be ignored
    ], $claimantActor, [], false), 'Oversized >5MB file rejected');

    assertThrows(InvalidArgumentException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'missing.pdf',
        'tmp_name' => '',
        'error' => UPLOAD_ERR_INI_SIZE,
        'size' => 0,
    ], $claimantActor, [], false), 'UPLOAD_ERR_INI_SIZE rejected');

    // Zero-byte empty file upload rejected
    $zeroByteFile = makeTempUploadFile('', $tempFilesToCleanup);
    assertThrows(InvalidArgumentException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'empty.pdf',
        'type' => 'application/pdf',
        'tmp_name' => $zeroByteFile,
        'error' => UPLOAD_ERR_OK,
        'size' => 10,
    ], $claimantActor, [], false), 'Zero-byte file upload rejected');

    // Uploads to closed claims (approved / reimbursed / rejected) rejected
    $approvedClaim = $claimMapper->findById(4); // CLM-2026-039, approved
    $reimbursedClaim = $claimMapper->findById(5); // CLM-2026-034, reimbursed
    $rejectedClaim = $claimMapper->findById(6); // CLM-2026-031, rejected
    assert($approvedClaim instanceof ExpenseClaim && $reimbursedClaim instanceof ExpenseClaim && $rejectedClaim instanceof ExpenseClaim);
    foreach ([$approvedClaim, $reimbursedClaim, $rejectedClaim] as $closedClaim) {
        $closedUploadPath = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
        assertThrows(
            DomainException::class,
            static fn () => $receiptStorage->storeUploadedReceipt($closedClaim, [
                'name' => 'late_receipt.pdf',
                'tmp_name' => $closedUploadPath,
                'error' => UPLOAD_ERR_OK,
            ], $treasurerActor, [], false),
            'Upload rejected for closed claim status ' . $closedClaim->getStatus()
        );
    }

    $fakeLocalForHttp = makeTempUploadFile(buildValidPdfBytes(), $tempFilesToCleanup);
    assertThrows(RuntimeException::class, static fn () => $receiptStorage->storeUploadedReceipt($pendingClaim, [
        'name' => 'not_http_upload.pdf',
        'tmp_name' => $fakeLocalForHttp,
        'error' => UPLOAD_ERR_OK,
        'size' => filesize($fakeLocalForHttp),
    ], $claimantActor, [], true), 'Non-HTTP uploaded tmp_name rejected when requireHttpUpload=true');

    // 2c. Demo placeholder handling + Controller auth & missing-society check
    $demoReceipt = $receiptMapper->findById(1);
    assert($demoReceipt instanceof ClaimReceipt && $demoReceipt->isDemoPlaceholder());
    $demoResolved = $receiptStorage->authorizeAndResolveDownload($demoReceipt, $pendingClaim, $claimantActor);
    assert($demoResolved['available'] === false && $demoResolved['reason'] === 'demo_placeholder' && !array_key_exists('internal_path', $demoResolved));

    // Controller action test with unauthenticated session store -> JSON 401
    $emptySession = [];
    $anonAuth = new AuthorizationService(new SessionIdentityProvider($emptySession));
    $anonController = new ReceiptController($db, $anonAuth);
    ob_start();
    $anonController->show(['id' => '1'], false);
    $anonJson = (string) ob_get_clean();
    assert(str_contains($anonJson, 'Authentication is required') && !str_contains($anonJson, 'storage'));

    // Controller action test with missing society context -> JSON 403 (fail closed)
    $noSocSession = ['tarhub_auth' => ['user_id' => 502, 'role' => 'committee', 'display_name' => 'Ahmad Danial']];
    $noSocAuth = new AuthorizationService(new SessionIdentityProvider($noSocSession));
    $noSocController = new ReceiptController($db, $noSocAuth);
    ob_start();
    $noSocController->show(['id' => '1'], false);
    $noSocJson = (string) ob_get_clean();
    assert(str_contains($noSocJson, 'Verified society context is required') && !str_contains($noSocJson, 'storage'));

    // Controller action test with authenticated unrelated member -> JSON 403
    $memberSession = ['tarhub_auth' => ['user_id' => 999, 'role' => 'committee', 'display_name' => 'Other', 'society_id' => 101]];
    $otherAuth = new AuthorizationService(new SessionIdentityProvider($memberSession));
    $otherController = new ReceiptController($db, $otherAuth);
    ob_start();
    $otherController->show(['id' => '1'], false);
    $otherJson = (string) ob_get_clean();
    assert(str_contains($otherJson, 'not authorized') && !str_contains($otherJson, 'storage'));

    // Controller action test with owner claimant on demo placeholder -> clean metadata notice
    $ownerSession = ['tarhub_auth' => ['user_id' => 502, 'role' => 'committee', 'display_name' => 'Ahmad Danial', 'society_id' => 101]];
    $ownerAuth = new AuthorizationService(new SessionIdentityProvider($ownerSession));
    $ownerController = new ReceiptController($db, $ownerAuth);
    ob_start();
    $ownerController->show(['id' => '1'], false);
    $ownerJson = (string) ob_get_clean();
    assert(str_contains($ownerJson, 'demo_placeholder') && !str_contains($ownerJson, 'storage'));
    echo "5. Malicious upload rejection, 0-byte, >5MB, closed claims, demo & controller auth: PASS\n";

    // =========================================================================
    // 3. Threat 2: AES-256-GCM Encryption, Tamper Detection, Masking & DB Tuple
    // =========================================================================
    $keyProvider = new EncryptionKeyProvider();
    $debugMeta = $keyProvider->__debugInfo();
    assert($debugMeta['keys'] === '[REDACTED]', 'Key material must be redacted in debugInfo');

    $crypto = new AesGcmEncryptionService($keyProvider);
    $enc1 = $crypto->encrypt('5140-8821-9940', 'sponsorship:SPN-TEST-1');
    $enc2 = $crypto->encrypt('5140-8821-9940', 'sponsorship:SPN-TEST-1');
    assert(strlen($enc1['iv']) === 12 && strlen($enc1['tag']) === 16 && strlen($enc1['ciphertext']) > 0);
    assert($enc1['iv'] !== $enc2['iv'], 'Each encryption must generate a fresh random 12-byte IV');
    assert($crypto->decrypt($enc1['ciphertext'], $enc1['iv'], $enc1['tag'], 'sponsorship:SPN-TEST-1') === '5140-8821-9940');

    // Wrong IV, wrong length IV, tampered tag, tampered ciphertext, wrong AAD
    $wrongIv = $enc1['iv'];
    $wrongIv[0] = chr(ord($wrongIv[0]) ^ 0xFF);
    assertThrows(RuntimeException::class, static fn () => $crypto->decrypt($enc1['ciphertext'], $wrongIv, $enc1['tag'], 'sponsorship:SPN-TEST-1'), 'Wrong IV rejected');
    assertThrows(RuntimeException::class, static fn () => $crypto->decrypt($enc1['ciphertext'], substr($enc1['iv'], 0, 11), $enc1['tag'], 'sponsorship:SPN-TEST-1'), 'Non-12-byte IV rejected');

    $tamperedTag = $enc1['tag'];
    $tamperedTag[0] = chr(ord($tamperedTag[0]) ^ 0xFF);
    assertThrows(RuntimeException::class, static fn () => $crypto->decrypt($enc1['ciphertext'], $enc1['iv'], $tamperedTag, 'sponsorship:SPN-TEST-1'), 'Tampered tag rejected');
    assertThrows(RuntimeException::class, static fn () => $crypto->decrypt($enc1['ciphertext'], $enc1['iv'], substr($enc1['tag'], 0, 15), 'sponsorship:SPN-TEST-1'), 'Non-16-byte tag rejected');

    $tamperedCipher = $enc1['ciphertext'];
    $tamperedCipher[0] = chr(ord($tamperedCipher[0]) ^ 0xFF);
    assertThrows(RuntimeException::class, static fn () => $crypto->decrypt($tamperedCipher, $enc1['iv'], $enc1['tag'], 'sponsorship:SPN-TEST-1'), 'Tampered ciphertext rejected');
    assertThrows(RuntimeException::class, static fn () => $crypto->decrypt($enc1['ciphertext'], $enc1['iv'], $enc1['tag'], 'sponsorship:SPN-OTHER'), 'Wrong AAD rejected');

    // Entity + MySQL 8.4.9 VARBINARY CHECK constraints round-trip inside rollback transaction
    $dataProtector = new SensitiveFinancialDataService($crypto, null, $societyResolver);
    assert($dataProtector->maskAccountNumber('12345') === '****', 'Short <=6 account digits must be fully masked');
    assert($dataProtector->maskAccountNumber('123456') === '****', '6-char account digits must be fully masked');
    assert($dataProtector->maskAccountNumber('5140-8821-4821') === '**** 4821');

    // Fail closed if resolver / society context is missing
    $noContextProtector = new SensitiveFinancialDataService($crypto);
    $db->beginTransaction();
    try {
        $sp = new Sponsorship();
        $sp->setSocietyAccountId(1);
        $sp->setEventBudgetId(1);
        $sp->setSponsorCode('SPN-TEST-990');
        $sp->setOrganizationName('Crypto Verify Corp');
        $sp->setTier('gold');
        $sp->setContributionType('cash');
        $sp->setPledgedAmount('5000.00');
        $sp->setLiaisonName('Ms. Ong');
        $sp->setRecordedByUserId(501);

        assertThrows(AuthorizationException::class, static fn () => $dataProtector->protectSponsorship($sp, 'a@b.my', null, 'Maybank', '5140-8821-4821', $otherSocietyTreasurer), 'Cross-society sponsorship protect denied');
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->protectSponsorship($sp, 'a@b.my', null, 'Maybank', '5140-8821-4821', $noSocietyTreasurer), 'Unscoped sponsorship protect denied');
        assertThrows(AuthorizationException::class, static fn () => $noContextProtector->protectSponsorship($sp, 'a@b.my', null, 'Maybank', '5140-8821-4821', $treasurerActor), 'Missing target society resolver fails closed');

        $dataProtector->protectSponsorship($sp, 'treasury.vip@cryptoverify.my', '+6012-3456789', 'Maybank', '5140-8821-4821', $treasurerActor);
        assert($sp->getLiaisonEmailMasked() === 't***@cryptoverify.my');
        assert($sp->getBankAccountMasked() === '**** 4821');

        $spId = $sponsorshipMapper->insert($sp);
        $sponsorshipMapper->clearIdentityMap();
        /** @var Sponsorship $loadedSp */
        $loadedSp = $sponsorshipMapper->findById($spId);

        assertThrows(AuthorizationException::class, static fn () => $dataProtector->decryptSponsorshipSensitiveData($loadedSp, $presidentActor), 'President denied plaintext banking decryption');
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->decryptSponsorshipSensitiveData($loadedSp, $claimantActor), 'Committee denied plaintext banking decryption');
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->decryptSponsorshipSensitiveData($loadedSp, $otherSocietyTreasurer), 'Cross-society Treasurer denied sponsorship decryption');
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->decryptSponsorshipSensitiveData($loadedSp, $noSocietyTreasurer), 'Missing society Treasurer denied sponsorship decryption');
        assertThrows(AuthorizationException::class, static fn () => $noContextProtector->decryptSponsorshipSensitiveData($loadedSp, $treasurerActor), 'Missing target society context denied sponsorship decryption');

        $decryptedSp = $dataProtector->decryptSponsorshipSensitiveData($loadedSp, $treasurerActor);
        assert($decryptedSp['bank_account_number'] === '5140-8821-4821');
        assert($decryptedSp['liaison_email'] === 'treasury.vip@cryptoverify.my');

        $clm = new ExpenseClaim();
        $clm->setClaimCode('CLM-TEST-990');
        $clm->setEventBudgetId(1);
        $clm->setClaimantUserId(502);
        $clm->setClaimantNameSnapshot('Claimant Payout Test');
        $clm->setTitle('Encrypted Payout Test');
        $clm->setCategoryLabel('Catering & Refreshments');
        $clm->setAmount('220.00');
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->protectClaimPayoutAccount($clm, 'CIMB Bank', '7012-9930-7730', $otherSocietyTreasurer), 'Cross-society payout protect denied');
        $dataProtector->protectClaimPayoutAccount($clm, 'CIMB Bank', '7012-9930-7730', $claimantActor);
        assert($clm->getPayoutAccountMasked() === '**** 7730');
        $clmId = $claimMapper->insert($clm);
        $claimMapper->clearIdentityMap();
        /** @var ExpenseClaim $loadedClm */
        $loadedClm = $claimMapper->findById($clmId);
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->decryptClaimPayoutAccount($loadedClm, $otherSocietyTreasurer), 'Cross-society Treasurer denied payout decryption');
        assertThrows(AuthorizationException::class, static fn () => $dataProtector->decryptClaimPayoutAccount($loadedClm, $noSocietyTreasurer), 'Unscoped Treasurer denied payout decryption');
        assert($dataProtector->decryptClaimPayoutAccount($loadedClm, $treasurerActor) === '7012-9930-7730');
    } finally {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        $sponsorshipMapper->clearIdentityMap();
        $claimMapper->clearIdentityMap();
    }
    echo "6. AES-256-GCM encryption, IV/tag/AAD tamper checks, masking & DB persistence: PASS\n";

    // =========================================================================
    // 4. CSRF Token Validation & Hardened Session Cookie Policy
    // =========================================================================
    $cookieHttp = SessionManager::getCookiePolicy(false);
    $cookieHttps = SessionManager::getCookiePolicy(true);
    assert($cookieHttp['httponly'] === true && $cookieHttp['samesite'] === 'Lax' && $cookieHttp['use_strict_mode'] === '1');
    assert($cookieHttp['secure'] === false && $cookieHttps['secure'] === true);

    $mockSession = [];
    $csrf = new CsrfTokenManager($mockSession);
    $tokenA = $csrf->getToken('claim_action');
    $tokenB = $csrf->getToken('sponsor_action');
    assert(preg_match('/^[a-f0-9]{64}$/', $tokenA) === 1 && $tokenA !== $tokenB);

    // Valid POST succeeds
    $csrf->assertValidPostRequest('POST', ['_csrf_token' => $tokenA], 'claim_action');

    // Missing, wrong, empty, tampered tokens & GET method rejected
    assertThrows(CsrfValidationException::class, static fn () => $csrf->assertValidPostRequest('POST', [], 'claim_action'), 'Missing CSRF token rejected');
    assertThrows(CsrfValidationException::class, static fn () => $csrf->assertValidPostRequest('POST', ['_csrf_token' => ''], 'claim_action'), 'Empty CSRF token rejected');
    assertThrows(CsrfValidationException::class, static fn () => $csrf->assertValidPostRequest('POST', ['_csrf_token' => str_repeat('0', 64)], 'claim_action'), 'Invalid CSRF token rejected');
    assertThrows(CsrfValidationException::class, static fn () => $csrf->assertValidPostRequest('POST', ['_csrf_token' => $tokenB], 'claim_action'), 'Cross-scope CSRF token rejected');
    assertThrows(CsrfValidationException::class, static fn () => $csrf->assertValidPostRequest('GET', ['_csrf_token' => $tokenA], 'claim_action'), 'Non-POST rejected');
    echo "7. Hardened session policy and CSRF generation/validation: PASS\n";

    echo "ALL STAGE 2 SECURITY & STATE PATTERN CHECKS PASSED (0 permanent records/files retained).\n";
} finally {
    foreach ($tempFilesToCleanup as $tmp) {
        if (is_file($tmp)) {
            @unlink($tmp);
        }
    }
    foreach ($storedReceiptsToCleanup as $sr) {
        $receiptStorage->removePhysicalFileIfPresent($sr);
    }
}
