<?php
/**
 * ClaimSubmissionAndPayoutService
 *
 * Orchestrates end-to-end Expense Claim submission (budget cap guard + category
 * overrun flag + AES-256-GCM payout encryption + secure receipt upload),
 * approval with live overall/category budget verification, and reimbursement
 * payout creating exactly one `treasury_transactions` outflow via ClaimWorkflowService.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\BudgetLineItem;
use App\Entities\ClaimReceipt;
use App\Entities\ClaimStatusHistory;
use App\Entities\EventBudget;
use App\Entities\ExpenseClaim;
use App\Entities\TreasuryTransaction;
use App\Mappers\BudgetLineItemMapper;
use App\Mappers\ClaimReceiptMapper;
use App\Mappers\ClaimStatusHistoryMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\TreasuryTransactionMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use Core\Database;
use Core\Money;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class ClaimSubmissionAndPayoutService
{
    private Database $db;
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private BudgetLineItemMapper $lineMapper;
    private ExpenseClaimMapper $claimMapper;
    private ClaimReceiptMapper $receiptMapper;
    private ClaimStatusHistoryMapper $historyMapper;
    private TreasuryTransactionMapper $txMapper;
    private AuthorizationService $auth;
    private ClaimWorkflowService $workflow;
    private ReceiptStorageService $receiptStorage;
    private SensitiveFinancialDataService $sensitiveData;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?ClaimWorkflowService $workflow = null,
        ?ReceiptStorageService $receiptStorage = null,
        ?SensitiveFinancialDataService $sensitiveData = null
    ) {
        $this->db = $db;
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->budgetMapper = new EventBudgetMapper($db);
        $this->lineMapper = new BudgetLineItemMapper($db);
        $this->claimMapper = new ExpenseClaimMapper($db);
        $this->receiptMapper = new ClaimReceiptMapper($db);
        $this->historyMapper = new ClaimStatusHistoryMapper($db);
        $this->txMapper = new TreasuryTransactionMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
        $resolver = new SocietyContextResolver($this->budgetMapper, $this->accountMapper);
        $this->workflow = $workflow ?? new ClaimWorkflowService($db, $this->claimMapper, $this->historyMapper, $this->auth, $resolver);
        $this->receiptStorage = $receiptStorage ?? new ReceiptStorageService($this->receiptMapper, $this->auth, null, $resolver);
        $this->sensitiveData = $sensitiveData ?? new SensitiveFinancialDataService(null, $this->auth, $resolver);
    }

    /**
     * Load queue summary, stepper totals, hydrated claims, and available event/line options.
     *
     * @return array<string, mixed>
     */
    public function getWorkspaceData(int $externalSocietyId, ?AuthenticatedUser $viewer = null): array
    {
        $viewer = $viewer ?? $this->auth->requireAuthenticated();
        $this->auth->requireSameSociety($viewer, $externalSocietyId, 'expense claims workspace');

        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null) {
            return [
                'account'        => null,
                'claims'         => [],
                'claimViews'     => [],
                'budgets'        => [],
                'stepper'        => ['submitted' => ['count' => 0, 'total' => '0.00'], 'amendment_requested' => ['count' => 0, 'total' => '0.00'], 'approved' => ['count' => 0, 'total' => '0.00'], 'reimbursed' => ['count' => 0, 'total' => '0.00']],
                'pendingCount'   => 0,
            ];
        }

        $isOversight = $viewer->isFinanceOversightOfficer();

        $accountId = (int) $account->getId();
        $this->budgetMapper->clearIdentityMap();
        $this->lineMapper->clearIdentityMap();
        $this->claimMapper->clearIdentityMap();
        $budgets = $this->budgetMapper->findBySocietyAccountId($accountId);
        $budgetById = [];
        $budgetRemainingMap = [];
        foreach ($budgets as $b) {
            $bid = (int) $b->getId();
            $this->budgetMapper->loadLineItems($b, $this->lineMapper);
            $budgetById[$bid] = $b;
            $committed = $this->budgetMapper->calculateCommittedSpend($b);
            $budgetRemainingMap[$bid] = Money::sub($b->getAllocatedAmount(), $committed);
        }

        $allClaims = $this->claimMapper->findAll('submitted_at DESC, id DESC');
        $claims = [];
        $stepper = [
            ExpenseClaim::STATUS_SUBMITTED           => ['count' => 0, 'total' => '0.00'],
            ExpenseClaim::STATUS_AMENDMENT_REQUESTED => ['count' => 0, 'total' => '0.00'],
            ExpenseClaim::STATUS_APPROVED            => ['count' => 0, 'total' => '0.00'],
            ExpenseClaim::STATUS_REIMBURSED          => ['count' => 0, 'total' => '0.00'],
        ];

        $claimViews = [];
        foreach ($allClaims as $claim) {
            if (!isset($budgetById[$claim->getEventBudgetId()])) {
                continue;
            }
            if (!$isOversight && $claim->getClaimantUserId() !== $viewer->getUserId()) {
                continue;
            }
            $this->claimMapper->loadRelationships(
                $claim,
                $this->budgetMapper,
                $this->lineMapper,
                $this->receiptMapper,
                $this->historyMapper
            );
            $claims[] = $claim;
            $st = $claim->getStatus();
            if (isset($stepper[$st])) {
                $stepper[$st]['count']++;
                $stepper[$st]['total'] = Money::add($stepper[$st]['total'], $claim->getAmount());
            }

            $receiptsPayload = [];
            foreach ($claim->getReceipts() ?? [] as $r) {
                if (!$r->isActive()) {
                    continue;
                }
                $receiptsPayload[] = [
                    'id'                  => $r->getId(),
                    'original_filename'   => $r->getOriginalFilename(),
                    'mime_type'           => $r->getMimeType(),
                    'file_size_bytes'     => $r->getFileSizeBytes(),
                    'merchant_name'       => $r->getMerchantName(),
                    'invoice_number'      => $r->getInvoiceNumber(),
                    'invoice_date'        => $r->getInvoiceDate(),
                    'is_demo_placeholder' => $r->isDemoPlaceholder(),
                    'download_url'        => '/receipts/' . (int) $r->getId(),
                ];
            }

            $historyPayload = [];
            foreach ($claim->getStatusHistory() ?? [] as $h) {
                $historyPayload[] = [
                    'from_status' => $h->getFromStatus(),
                    'to_status'   => $h->getToStatus(),
                    'actor_role'  => $h->getActorRole(),
                    'remarks'     => $h->getRemarks(),
                    'created_at'  => $h->getCreatedAt(),
                ];
            }

            $budget = $claim->getEventBudget();
            $beforeRem = $budgetRemainingMap[$claim->getEventBudgetId()] ?? '0.00';
            $isOwner = $viewer !== null && $viewer->getUserId() === $claim->getClaimantUserId();
            $isTreasurerSameSoc = $viewer !== null
                && $viewer->isTreasurer()
                && $viewer->getSocietyId() === $account->getExternalSocietyId();

            $claimViews[] = [
                'id'                       => (int) $claim->getId(),
                'claim_code'               => $claim->getClaimCode(),
                'title'                    => $claim->getTitle(),
                'status'                   => $st,
                'status_label'             => $claim->getStateLabel(),
                'amount'                   => $claim->getAmount(),
                'event_budget_id'          => $claim->getEventBudgetId(),
                'budget_line_item_id'      => $claim->getBudgetLineItemId(),
                'event_title'              => $budget?->getEventTitleSnapshot() ?? '',
                'category_label'           => $claim->getCategoryLabel(),
                'category_overrun_warning' => $claim->hasCategoryOverrunWarning(),
                'claimant_name'            => $claim->getClaimantNameSnapshot(),
                'claimant_student_id'      => $claim->getClaimantStudentIdSnapshot(),
                'payout_bank_name'         => $claim->getPayoutBankName(),
                'payout_account_masked'    => $claim->getPayoutAccountMasked(),
                'has_encrypted_payout'     => $claim->hasEncryptedPayout(),
                'claimant_note'            => $claim->getClaimantNote(),
                'treasurer_remarks'        => $claim->getTreasurerRemarks(),
                'submitted_at'             => $claim->getSubmittedAt(),
                'budget_remaining_before'  => $beforeRem,
                'allowed_transitions'      => $claim->getAllowedTransitions(),
                'can_review'               => $isTreasurerSameSoc && !$isOwner && $st === ExpenseClaim::STATUS_SUBMITTED,
                'can_reimburse'            => $isTreasurerSameSoc && !$isOwner && $st === ExpenseClaim::STATUS_APPROVED,
                'can_resubmit'             => $isOwner && $st === ExpenseClaim::STATUS_AMENDMENT_REQUESTED,
                'can_upload_receipt'       => ($isOwner || $isTreasurerSameSoc) && $claim->isPendingReview(),
                'can_decrypt_payout'       => $isTreasurerSameSoc && $claim->hasEncryptedPayout(),
                'receipts'                 => $receiptsPayload,
                'history'                  => $historyPayload,
            ];
        }

        $pendingCount = $stepper[ExpenseClaim::STATUS_SUBMITTED]['count']
            + $stepper[ExpenseClaim::STATUS_AMENDMENT_REQUESTED]['count'];

        return [
            'account'      => $account,
            'claims'       => $claims,
            'claimViews'   => $claimViews,
            'budgets'      => $budgets,
            'stepper'      => $stepper,
            'pendingCount' => $pendingCount,
        ];
    }

    /**
     * Submit a new ExpenseClaim with strict overall budget cap validation,
     * category overrun warning flag, AES-256-GCM payout encryption, optional
     * receipt upload, and initial `submitted` history entry.
     *
     * @param array<string, mixed> $input
     * @param array<string, mixed>|null $receiptFile
     * @return array{claim: ExpenseClaim, receipt: ?ClaimReceipt, category_overrun_warning: bool}
     */
    public function submitClaim(
        array $input,
        ?array $receiptFile = null,
        ?AuthenticatedUser $actor = null,
        bool $requireHttpUpload = true
    ): array {
        $user = $this->auth->requireAuthenticated();
        if ($actor !== null) {
            $user = $actor;
        }

        $eventBudgetId = isset($input['event_budget_id']) ? (int) $input['event_budget_id'] : 0;
        $lineItemId = isset($input['budget_line_item_id']) && $input['budget_line_item_id'] !== ''
            ? (int) $input['budget_line_item_id']
            : null;
        $title = trim((string) ($input['title'] ?? ''));
        $amount = Money::normalize((string) ($input['amount'] ?? '0'));

        if ($eventBudgetId <= 0 || $title === '' || Money::compare($amount, '0.00') <= 0) {
            throw new InvalidArgumentException('Valid event budget, claim title, and positive amount are required.');
        }

        $storedPhysical = null;
        try {
            return $this->db->transactional(function () use (
                $eventBudgetId,
                $lineItemId,
                $title,
                $amount,
                $input,
                $receiptFile,
                $user,
                $requireHttpUpload,
                &$storedPhysical
            ): array {
                $budget = $this->budgetMapper->findByIdForUpdate($eventBudgetId);
                if ($budget === null) {
                    throw new InvalidArgumentException('Selected event budget does not exist.');
                }

                $account = $this->accountMapper->findById($budget->getSocietyAccountId());
                if ($account === null) {
                    throw new DomainException('Parent society account not found.');
                }
                $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'expense claim');
                $budget->setSocietyAccount($account);

                if (in_array($budget->getAllocationStatus(), ['cancelled', 'completed'], true)) {
                    throw new DomainException('Claims cannot be submitted against a "' . $budget->getAllocationStatus() . '" event budget.');
                }

                // Strictly reject claims that exceed overall approved event_budgets.allocated_amount
                $currentCommitted = $this->budgetMapper->calculateCommittedSpend($budget);
                $projected = Money::add($currentCommitted, $amount);
                if (Money::compare($projected, $budget->getAllocatedAmount()) > 0) {
                    throw new DomainException(
                        sprintf(
                            'Claim amount (%s) exceeds available overall event budget (%s left of %s).',
                            Money::formatMyr($amount),
                            Money::formatMyr(Money::sub($budget->getAllocatedAmount(), $currentCommitted)),
                            Money::formatMyr($budget->getAllocatedAmount())
                        )
                    );
                }

                $categoryLabel = trim((string) ($input['category_label'] ?? 'General'));
                $categoryOverrun = false;
                if ($lineItemId !== null) {
                    $lineItem = $this->lineMapper->findByIdForUpdate($lineItemId);
                    if ($lineItem === null || $lineItem->getEventBudgetId() !== $eventBudgetId) {
                        throw new InvalidArgumentException('Selected category line item does not belong to the chosen event.');
                    }
                    $categoryLabel = $lineItem->getCategoryName();

                    $catSpend = $this->budgetMapper->calculateCategorySpendMap($eventBudgetId);
                    $lineCommitted = $catSpend[$lineItemId]['committed'] ?? '0.00';
                    if (Money::compare(Money::add($lineCommitted, $amount), $lineItem->getAllocatedAmount()) > 0) {
                        $categoryOverrun = true;
                    }
                }

                $claim = new ExpenseClaim();
                $claim->setClaimCode('CLM-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(2))));
                $claim->setEventBudget($budget);
                $claim->setBudgetLineItemId($lineItemId);
                $claim->setClaimantUserId($user->getUserId());
                $claim->setClaimantNameSnapshot($user->getDisplayName());
                $claim->setClaimantStudentIdSnapshot(!empty($input['student_id']) ? trim((string) $input['student_id']) : null);
                $claim->setTitle($title);
                $claim->setCategoryLabel($categoryLabel);
                $claim->setAmount($amount);
                $claim->setStatus(ExpenseClaim::STATUS_SUBMITTED);
                $claim->setCategoryOverrunWarning($categoryOverrun);
                $claim->setClaimantNote(!empty($input['claimant_note']) ? trim((string) $input['claimant_note']) : null);

                $bankName = trim((string) ($input['payout_bank_name'] ?? ''));
                $acctNum = trim((string) ($input['payout_account_number'] ?? ''));
                if ($bankName !== '' && $acctNum !== '') {
                    $this->sensitiveData->protectClaimPayoutAccount($claim, $bankName, $acctNum, $user);
                } elseif ($bankName !== '' || $acctNum !== '') {
                    throw new InvalidArgumentException('Both payout bank name and account number are required if providing payout details.');
                }

                $claimId = $this->claimMapper->insert($claim);

                $history = new ClaimStatusHistory();
                $history->setExpenseClaimId($claimId);
                $history->setFromStatus(null);
                $history->setToStatus(ExpenseClaim::STATUS_SUBMITTED);
                $history->setChangedByUserId($user->getUserId());
                $history->setActorRole($user->getRole());
                $history->setRemarks('Claim submitted.');
                $this->historyMapper->insert($history);

                $receipt = null;
                if ($receiptFile !== null && (int) ($receiptFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $receipt = $this->receiptStorage->storeUploadedReceipt(
                        $claim,
                        $receiptFile,
                        $user,
                        [
                            'merchant_name'  => $input['merchant_name'] ?? null,
                            'invoice_number' => $input['invoice_number'] ?? null,
                            'invoice_date'   => $input['invoice_date'] ?? null,
                        ],
                        $requireHttpUpload
                    );
                    $storedPhysical = $receipt;
                }

                return [
                    'claim'                    => $claim,
                    'receipt'                  => $receipt,
                    'category_overrun_warning' => $categoryOverrun,
                ];
            });
        } catch (Throwable $e) {
            if ($storedPhysical instanceof ClaimReceipt) {
                $this->receiptStorage->removePhysicalFileIfPresent($storedPhysical);
            }
            throw $e;
        }
    }

    /**
     * Approve a claim after verifying overall budget ceiling + updating category warning flag.
     */
    public function approveWithBudgetGuard(int $claimId, ?string $remarks = null, ?AuthenticatedUser $actor = null): ClaimStatusHistory
    {
        return $this->db->transactional(function () use ($claimId, $remarks, $actor): ClaimStatusHistory {
            $claim = $this->claimMapper->findByIdForUpdate($claimId);
            if ($claim === null) {
                throw new InvalidArgumentException('Expense claim not found.');
            }

            $societyId = (new SocietyContextResolver($this->budgetMapper, $this->accountMapper))
                ->resolveExternalSocietyIdForClaim($claim);
            $this->auth->requireCanReviewClaim($claim, $societyId, $actor);

            $budget = $this->budgetMapper->findByIdForUpdate($claim->getEventBudgetId());
            if ($budget === null) {
                throw new DomainException('Parent event budget not found.');
            }

            $otherCommitted = Money::add(
                $this->budgetMapper->calculateCommittedClaimSpend($budget, $claimId),
                $this->budgetMapper->calculateDirectVendorOutflow($budget)
            );
            $projected = Money::add($otherCommitted, $claim->getAmount());
            if (Money::compare($projected, $budget->getAllocatedAmount()) > 0) {
                throw new DomainException(
                    sprintf(
                        'Cannot approve %s (%s): committed total (%s) would exceed overall approved event budget (%s).',
                        $claim->getClaimCode(),
                        Money::formatMyr($claim->getAmount()),
                        Money::formatMyr($projected),
                        Money::formatMyr($budget->getAllocatedAmount())
                    )
                );
            }

            // Re-evaluate category overrun dynamically (supports Treasurer reallocating categories prior to approval)
            $lineId = $claim->getBudgetLineItemId();
            if ($lineId !== null) {
                $lineItem = $this->lineMapper->findByIdForUpdate($lineId);
                if ($lineItem !== null) {
                    $catSpend = $this->budgetMapper->calculateCategorySpendMap($claim->getEventBudgetId());
                    $lineCommitted = $catSpend[$lineId]['committed'] ?? '0.00';
                    $overrun = Money::compare(Money::add($lineCommitted, $claim->getAmount()), $lineItem->getAllocatedAmount()) > 0;
                    if ($overrun !== $claim->hasCategoryOverrunWarning()) {
                        $claim->setCategoryOverrunWarning($overrun);
                        $this->claimMapper->update($claim);
                    }
                }
            }

            return $this->workflow->approve($claim, $remarks, $actor);
        });
    }

    /**
     * Attach a receipt to an amendment-requested/submitted claim and optionally resubmit.
     *
     * @param array<string, mixed>|null $receiptFile
     * @return array{receipt: ?ClaimReceipt, history: ?ClaimStatusHistory}
     */
    public function attachReceiptAndOptionalResubmit(
        int $claimId,
        ?string $note = null,
        ?array $receiptFile = null,
        ?AuthenticatedUser $actor = null,
        bool $performResubmit = false,
        bool $requireHttpUpload = true
    ): array {
        $user = $actor ?? $this->auth->requireAuthenticated();
        $storedPhysical = null;

        try {
            return $this->db->transactional(function () use (
                $claimId,
                $note,
                $receiptFile,
                $user,
                $performResubmit,
                $requireHttpUpload,
                &$storedPhysical
            ): array {
                $claim = $this->claimMapper->findByIdForUpdate($claimId);
                if ($claim === null) {
                    throw new InvalidArgumentException('Expense claim not found.');
                }

                // Authorize actor & state BEFORE inspecting or writing uploaded files to disk
                $societyId = (new SocietyContextResolver($this->budgetMapper, $this->accountMapper))
                    ->resolveExternalSocietyIdForClaim($claim);
                if ($performResubmit) {
                    $this->auth->requireCanResubmitClaim($claim, $societyId, $user);
                    if ($claim->getStatus() !== ExpenseClaim::STATUS_AMENDMENT_REQUESTED) {
                        throw new DomainException('Only amendment-requested claims can be resubmitted.');
                    }
                } else {
                    $this->auth->requireCanUploadReceipt($claim, $societyId, $user);
                    if (!$claim->isPendingReview()) {
                        throw new DomainException('Receipts can only be uploaded to claims in submitted or amendment-requested state.');
                    }
                }

                $receipt = null;
                if ($receiptFile !== null && (int) ($receiptFile['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
                    $receipt = $this->receiptStorage->storeUploadedReceipt(
                        $claim,
                        $receiptFile,
                        $user,
                        [],
                        $requireHttpUpload
                    );
                    $storedPhysical = $receipt;
                }

                $history = null;
                if ($performResubmit) {
                    $history = $this->workflow->resubmit($claim, $note, $user);
                }

                return ['receipt' => $receipt, 'history' => $history];
            });
        } catch (Throwable $e) {
            if ($storedPhysical instanceof ClaimReceipt) {
                $this->receiptStorage->removePhysicalFileIfPresent($storedPhysical);
            }
            throw $e;
        }
    }

    /**
     * Transition an approved claim to reimbursed and insert one cash outflow ledger row.
     */
    public function reimburseWithLedgerOutflow(
        int $claimId,
        string $paymentChannel = 'bank',
        string $externalReference = '',
        ?string $remarks = null,
        ?AuthenticatedUser $actor = null
    ): ClaimStatusHistory {
        $user = $actor ?? $this->auth->requireAuthenticated();
        if (!in_array($paymentChannel, TreasuryTransaction::VALID_CHANNELS, true)) {
            throw new InvalidArgumentException('Invalid payment channel (use bank or petty_cash).');
        }

        return $this->db->transactional(function () use (
            $claimId,
            $paymentChannel,
            $externalReference,
            $remarks,
            $user
        ): ClaimStatusHistory {
            $claim = $this->claimMapper->findByIdForUpdate($claimId);
            if ($claim === null) {
                throw new InvalidArgumentException('Expense claim not found.');
            }

            $budget = $this->budgetMapper->findById($claim->getEventBudgetId());
            if ($budget === null) {
                throw new DomainException('Parent event budget not found.');
            }
            $account = $this->accountMapper->findByIdForUpdate($budget->getSocietyAccountId());
            if ($account === null) {
                throw new DomainException('Parent society account not found.');
            }

            $history = $this->workflow->markReimbursed($claim, $remarks, $user);

            if ($this->txMapper->findByExpenseClaimId($claimId) !== null) {
                throw new DomainException('Reimbursement ledger transaction already exists for this claim.');
            }

            $cashBalance = $this->accountMapper->calculateCurrentBalance($account);
            if (Money::compare($cashBalance, $claim->getAmount()) < 0) {
                throw new DomainException(
                    sprintf(
                        'Insufficient society cash balance (%s) to reimburse %s.',
                        Money::formatMyr($cashBalance),
                        Money::formatMyr($claim->getAmount())
                    )
                );
            }

            $tx = new TreasuryTransaction();
            $tx->setSocietyAccountId((int) $account->getId());
            $tx->setEventBudgetId((int) $budget->getId());
            $tx->setExpenseClaimId($claimId);
            $tx->setDirection(TreasuryTransaction::DIRECTION_OUTFLOW);
            $tx->setSourceType('claim_reimbursement');
            $tx->setPaymentChannel($paymentChannel);
            $tx->setAmount($claim->getAmount());
            $tx->setDescription('Reimbursement for ' . $claim->getClaimCode() . ' (' . $claim->getTitle() . ')');
            $tx->setExternalReference($externalReference !== '' ? $externalReference : null);
            $tx->setOccurredAt((new DateTimeImmutable('now'))->format('Y-m-d H:i:s'));
            $tx->setRecordedByUserId($user->getUserId());
            $this->txMapper->insert($tx);

            return $history;
        });
    }
}
