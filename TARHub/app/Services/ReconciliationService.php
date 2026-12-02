<?php
/**
 * ReconciliationService
 *
 * Calculates verified P&L and cash reconciliation statements from MySQL
 * ledger tables, strictly separating approved unpaid claim commitments from
 * actual reimbursed cash outflows, honoring pending Module 4 status, and
 * managing Treasurer / President / Staff Advisor reconciliation sign-offs.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventBudget;
use App\Entities\ExpenseClaim;
use App\Entities\ReconciliationSignoff;
use App\Entities\SocietyAccount;
use App\Integrations\ActivityPointsClientInterface;
use App\Integrations\PendingActivityPointsClient;
use App\Mappers\ClaimReceiptMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\ReconciliationSignoffMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\TreasuryTransactionMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use Core\Database;
use Core\Money;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class ReconciliationService
{
    private Database $db;
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private ExpenseClaimMapper $claimMapper;
    private ClaimReceiptMapper $receiptMapper;
    private TreasuryTransactionMapper $txMapper;
    private ReconciliationSignoffMapper $signoffMapper;
    private AuthorizationService $auth;
    private ActivityPointsClientInterface $module4Client;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?ActivityPointsClientInterface $module4Client = null
    ) {
        $this->db = $db;
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->budgetMapper = new EventBudgetMapper($db);
        $this->claimMapper = new ExpenseClaimMapper($db);
        $this->receiptMapper = new ClaimReceiptMapper($db);
        $this->txMapper = new TreasuryTransactionMapper($db);
        $this->signoffMapper = new ReconciliationSignoffMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
        $this->module4Client = $module4Client ?? new PendingActivityPointsClient();
    }

    /**
     * Compute live P&L breakdown, event ledger comparison, receipt verification ratio,
     * Module 4 integration banner, and digital sign-off record for the requested scope.
     *
     * @return array<string, mixed>
     */
    public function getReconciliationReport(int $externalSocietyId, ?int $eventBudgetId = null): array
    {
        /** @var ?SocietyAccount $account */
        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null) {
            if ($eventBudgetId !== null && $this->budgetMapper->findById($eventBudgetId) !== null) {
                throw new AuthorizationException('Cross-society access denied for event reconciliation report.');
            }
            return [
                'account'        => null,
                'budgets'        => [],
                'selectedBudget' => null,
                'scopeReport'    => null,
                'eventSummaries' => [],
                'signoff'        => null,
                'module4Status'  => $this->module4Client->getIntegrationStatus(),
            ];
        }

        $accountId = (int) $account->getId();
        $budgets = $this->budgetMapper->findBySocietyAccountId($accountId);
        $budgetById = [];
        foreach ($budgets as $b) {
            $budgetById[(int) $b->getId()] = $b;
        }

        if ($eventBudgetId !== null && !isset($budgetById[$eventBudgetId])) {
            $foreignBudget = $this->budgetMapper->findById($eventBudgetId);
            if ($foreignBudget !== null) {
                throw new AuthorizationException('Cross-society access denied for event reconciliation report.');
            }
            throw new InvalidArgumentException('Requested event budget scope does not belong to this society.');
        }

        $allClaims = $this->claimMapper->findAll('id ASC');
        foreach ($allClaims as $c) {
            if (isset($budgetById[$c->getEventBudgetId()])) {
                $c->setReceipts($this->receiptMapper->findByExpenseClaimId((int) $c->getId()));
            }
        }

        $scopeReport = $this->buildScopeBreakdown($account, $budgets, $allClaims, $eventBudgetId);

        $eventSummaries = [];
        foreach ($budgets as $b) {
            $bid = (int) $b->getId();
            $eventSummaries[] = $this->buildEventRowSummary($account, $b, $allClaims, $bid);
        }

        $signoff = $this->signoffMapper->findLatestByScope($accountId, $eventBudgetId);
        $selectedBudget = $eventBudgetId !== null ? $budgetById[$eventBudgetId] : null;
        $module4Status = $selectedBudget !== null
            ? $this->module4Client->getEventSummary($selectedBudget->getExternalEventId())
            : $this->module4Client->getIntegrationStatus();

        return [
            'account'        => $account,
            'budgets'        => $budgets,
            'selectedBudget' => $selectedBudget,
            'scopeReport'    => $scopeReport,
            'eventSummaries' => $eventSummaries,
            'signoff'        => $signoff,
            'module4Status'  => $module4Status,
        ];
    }

    /**
     * Record Treasurer, President, or Staff Advisor sequential sign-off cleanly.
     */
    public function signOffReport(
        int $externalSocietyId,
        ?int $eventBudgetId,
        ?string $notes,
        ?AuthenticatedUser $actor = null
    ): ReconciliationSignoff {
        $user = $actor ?? $this->auth->requireAuthenticated();
        $this->auth->requireAnyRole([
            AuthenticatedUser::ROLE_TREASURER,
            AuthenticatedUser::ROLE_PRESIDENT,
            AuthenticatedUser::ROLE_STAFF_ADVISOR,
        ], 'endorse reconciliation reports', $user);

        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null || $account->getId() === null) {
            throw new DomainException('Active society account not found.');
        }
        $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'reconciliation sign-off');

        return $this->db->transactional(function () use ($account, $eventBudgetId, $notes, $user): ReconciliationSignoff {
            // Lock the society account row first to serialize concurrent first-time sign-off creation
            $lockedAccount = $this->accountMapper->findByIdForUpdate((int) $account->getId());
            if ($lockedAccount === null) {
                throw new DomainException('Active society account not found.');
            }
            $accountId = (int) $lockedAccount->getId();

            if ($eventBudgetId !== null) {
                $budget = $this->budgetMapper->findByIdForUpdate($eventBudgetId);
                if ($budget === null || $budget->getSocietyAccountId() !== $accountId) {
                    throw new InvalidArgumentException('Event scope does not belong to this society.');
                }
            }

            $existing = $this->signoffMapper->findLatestByScopeForUpdate($accountId, $eventBudgetId);
            $now = (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');

            if ($existing === null) {
                if (!$user->hasRole(AuthenticatedUser::ROLE_TREASURER)) {
                    throw new AuthorizationException('Treasurer must prepare and sign the reconciliation report first.');
                }
                $signoff = new ReconciliationSignoff();
                $signoff->setSocietyAccountId($accountId);
                $signoff->setEventBudgetId($eventBudgetId);
                $scopeCode = $eventBudgetId !== null ? 'E' . $eventBudgetId : 'ALL';
                $signoff->setReportRef('FIN-' . $lockedAccount->getSocietyCode() . '-' . date('Y') . '-' . $scopeCode);
                $signoff->setAuditStatus('treasurer_signed');
                $signoff->setTreasurerUserId($user->getUserId());
                $signoff->setTreasurerNameSnapshot($user->getDisplayName());
                $signoff->setTreasurerSignedAt($now);
                $signoff->setNotes($notes !== null && trim($notes) !== '' ? trim($notes) : null);
                $this->signoffMapper->insert($signoff);
                return $signoff;
            }

            $locked = $this->signoffMapper->findByIdForUpdate((int) $existing->getId()) ?? $existing;
            $status = $locked->getAuditStatus();

            if ($user->hasRole(AuthenticatedUser::ROLE_TREASURER)) {
                if ($status !== 'draft') {
                    throw new DomainException('Treasurer signature has already been recorded for this reconciliation.');
                }
                $locked->setAuditStatus('treasurer_signed');
                $locked->setTreasurerUserId($user->getUserId());
                $locked->setTreasurerNameSnapshot($user->getDisplayName());
                $locked->setTreasurerSignedAt($now);
            } elseif ($user->hasRole(AuthenticatedUser::ROLE_PRESIDENT)) {
                if ($status !== 'treasurer_signed') {
                    throw new DomainException('President verification requires prior Treasurer signature.');
                }
                $locked->setAuditStatus('president_verified');
                $locked->setPresidentUserId($user->getUserId());
                $locked->setPresidentNameSnapshot($user->getDisplayName());
                $locked->setPresidentSignedAt($now);
            } else {
                if ($status !== 'president_verified') {
                    throw new DomainException('Staff Advisor endorsement requires prior President verification.');
                }
                $locked->setAuditStatus('advisor_endorsed');
                $locked->setAdvisorUserId($user->getUserId());
                $locked->setAdvisorNameSnapshot($user->getDisplayName());
                $locked->setAdvisorSignedAt($now);
            }

            if ($notes !== null && trim($notes) !== '') {
                $locked->setNotes(trim($notes));
            }
            $this->signoffMapper->update($locked);

            return $locked;
        });
    }

    /**
     * @param array<int, EventBudget> $budgets
     * @param array<int, ExpenseClaim> $claims
     * @return array<string, mixed>
     */
    private function buildScopeBreakdown(
        SocietyAccount $account,
        array $budgets,
        array $claims,
        ?int $eventBudgetId
    ): array {
        $accountId = (int) $account->getId();
        $sourceMap = $this->txMapper->summarizeBySourceType($accountId, $eventBudgetId);

        $sponsorshipCashIn = $sourceMap['sponsorship_cash']['inflow'] ?? '0.00';
        $grantIn = $sourceMap['university_grant']['inflow'] ?? '0.00';
        $ticketIn = $sourceMap['ticket_revenue']['inflow'] ?? '0.00';
        $adjIn = $sourceMap['adjustment']['inflow'] ?? '0.00';
        $totalActualRevenue = Money::add(Money::add($sponsorshipCashIn, $grantIn), Money::add($ticketIn, $adjIn));

        $directVendorOut = $sourceMap['direct_vendor_expense']['outflow'] ?? '0.00';
        $reimbursedOut = $sourceMap['claim_reimbursement']['outflow'] ?? '0.00';
        $adjOut = $sourceMap['adjustment']['outflow'] ?? '0.00';
        $totalActualOutflow = Money::add(Money::add($directVendorOut, $reimbursedOut), $adjOut);

        $approvedUnpaid = '0.00';
        $pendingClaims = '0.00';
        $verifiedReceiptClaims = 0;
        $physicalReceiptClaims = 0;
        $demoReceiptClaims = 0;
        $nonRejectedClaims = 0;

        foreach ($claims as $claim) {
            if ($eventBudgetId !== null && $claim->getEventBudgetId() !== $eventBudgetId) {
                continue;
            }
            if ($claim->getStatus() === ExpenseClaim::STATUS_APPROVED) {
                $approvedUnpaid = Money::add($approvedUnpaid, $claim->getAmount());
            } elseif ($claim->isPendingReview()) {
                $pendingClaims = Money::add($pendingClaims, $claim->getAmount());
            }

            if ($claim->getStatus() !== ExpenseClaim::STATUS_REJECTED) {
                $nonRejectedClaims++;
                $activeReceipts = array_filter($claim->getReceipts() ?? [], static fn ($r): bool => $r->isActive());
                if ($activeReceipts !== []) {
                    $verifiedReceiptClaims++;
                    $hasPhysical = false;
                    foreach ($activeReceipts as $r) {
                        if ($r->isPhysicalFileAvailable()) {
                            $hasPhysical = true;
                            break;
                        }
                    }
                    if ($hasPhysical) {
                        $physicalReceiptClaims++;
                    } else {
                        $demoReceiptClaims++;
                    }
                }
            }
        }

        $totalCommittedExpense = Money::add($totalActualOutflow, $approvedUnpaid);
        $netCashSurplus = Money::sub($totalActualRevenue, $totalActualOutflow);
        $netCommittedSurplus = Money::sub($totalActualRevenue, $totalCommittedExpense);

        $allocatedBudget = '0.00';
        foreach ($budgets as $b) {
            if ($eventBudgetId !== null && (int) $b->getId() !== $eventBudgetId) {
                continue;
            }
            if ($b->getAllocationStatus() !== 'cancelled') {
                $allocatedBudget = Money::add($allocatedBudget, $b->getAllocatedAmount());
            }
        }

        $receiptPct = $nonRejectedClaims > 0
            ? (int) round(($verifiedReceiptClaims / $nonRejectedClaims) * 100.0)
            : 100;

        $lines = [
            [
                'section' => 'Revenue (Cash)',
                'label'   => 'Sponsorship Cash Receipts',
                'budget'  => '-',
                'actual'  => $sponsorshipCashIn,
                'note'    => 'Verified ledger inflows (`sponsorship_cash`)',
            ],
            [
                'section' => 'Revenue (Cash)',
                'label'   => 'University / DSA Seed Grants',
                'budget'  => '-',
                'actual'  => $grantIn,
                'note'    => 'Verified ledger inflows (`university_grant`)',
            ],
            [
                'section' => 'Revenue (Pending)',
                'label'   => 'Ticket Sales & Participant Fees (Module 4)',
                'budget'  => 'Pending',
                'actual'  => $ticketIn,
                'note'    => Money::compare($ticketIn, '0.00') === 0 ? 'Pending Module 4 API contract' : 'Module 4 verified inflow',
            ],
            [
                'section' => 'Outflow (Cash)',
                'label'   => 'Direct Vendor Payments (Bank Outflows)',
                'budget'  => $allocatedBudget,
                'actual'  => $directVendorOut,
                'note'    => 'Actual cash disbursed directly to vendors',
            ],
            [
                'section' => 'Outflow (Cash)',
                'label'   => 'Reimbursed Expense Claims (Settled Cash)',
                'budget'  => '-',
                'actual'  => $reimbursedOut,
                'note'    => 'Claims in `reimbursed` state with ledger payout',
            ],
            [
                'section' => 'Committed (Unpaid)',
                'label'   => 'Approved Claims Awaiting Payout',
                'budget'  => '-',
                'actual'  => $approvedUnpaid,
                'note'    => 'Committed against event budget; not yet cash outflow',
            ],
        ];

        return [
            'actual_revenue'          => $totalActualRevenue,
            'sponsorship_cash'        => $sponsorshipCashIn,
            'grant_inflow'            => $grantIn,
            'ticket_revenue'          => $ticketIn,
            'actual_outflow'          => $totalActualOutflow,
            'direct_vendor_outflow'   => $directVendorOut,
            'reimbursed_outflow'      => $reimbursedOut,
            'approved_unpaid_claims'  => $approvedUnpaid,
            'total_committed_expense' => $totalCommittedExpense,
            'pending_review_claims'   => $pendingClaims,
            'allocated_budget'        => $allocatedBudget,
            'net_cash_surplus'        => $netCashSurplus,
            'net_committed_surplus'   => $netCommittedSurplus,
            'receipt_pct'             => $receiptPct,
            'verified_receipt_claims' => $verifiedReceiptClaims,
            'physical_receipt_claims' => $physicalReceiptClaims,
            'demo_receipt_claims'     => $demoReceiptClaims,
            'non_rejected_claims'     => $nonRejectedClaims,
            'statement_lines'         => $lines,
        ];
    }

    /**
     * @param array<int, ExpenseClaim> $claims
     * @return array<string, mixed>
     */
    private function buildEventRowSummary(SocietyAccount $account, EventBudget $b, array $claims, int $bid): array
    {
        $bd = $this->buildScopeBreakdown($account, [$b], $claims, $bid);
        return [
            'event_budget_id'    => $bid,
            'budget_code'        => $b->getBudgetCode(),
            'event_title'        => $b->getEventTitleSnapshot(),
            'allocated'          => $b->getAllocatedAmount(),
            'actual_revenue'     => $bd['actual_revenue'],
            'actual_outflow'     => $bd['actual_outflow'],
            'approved_unpaid'    => $bd['approved_unpaid_claims'],
            'committed_total'    => $bd['total_committed_expense'],
            'net_cash_pl'        => $bd['net_cash_surplus'],
            'receipt_pct'        => $bd['receipt_pct'],
            'physical_receipts'  => $bd['physical_receipt_claims'],
            'demo_placeholders'  => $bd['demo_receipt_claims'],
            'allocation_status'  => $b->getAllocationStatus(),
        ];
    }
}
