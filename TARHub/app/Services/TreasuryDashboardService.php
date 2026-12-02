<?php
/**
 * TreasuryDashboardService
 *
 * Aggregates real-time society cash position, bank/petty cash split,
 * sponsorship inflows, committed/pending claim totals, monthly cashflow bars,
 * budget utilization slices, event cards, and recent ledger movements via Mappers.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventBudget;
use App\Entities\ExpenseClaim;
use App\Entities\SocietyAccount;
use App\Entities\Sponsorship;
use App\Entities\TreasuryTransaction;
use App\Mappers\BudgetLineItemMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\SponsorshipMapper;
use App\Mappers\TreasuryTransactionMapper;
use Core\Database;
use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class TreasuryDashboardService
{
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private BudgetLineItemMapper $lineMapper;
    private SponsorshipMapper $sponsorshipMapper;
    private ExpenseClaimMapper $claimMapper;
    private TreasuryTransactionMapper $txMapper;

    public function __construct(
        Database $db,
        ?SocietyAccountMapper $accountMapper = null,
        ?EventBudgetMapper $budgetMapper = null,
        ?BudgetLineItemMapper $lineMapper = null,
        ?SponsorshipMapper $sponsorshipMapper = null,
        ?ExpenseClaimMapper $claimMapper = null,
        ?TreasuryTransactionMapper $txMapper = null
    ) {
        $this->accountMapper = $accountMapper ?? new SocietyAccountMapper($db);
        $this->budgetMapper = $budgetMapper ?? new EventBudgetMapper($db);
        $this->lineMapper = $lineMapper ?? new BudgetLineItemMapper($db);
        $this->sponsorshipMapper = $sponsorshipMapper ?? new SponsorshipMapper($db);
        $this->claimMapper = $claimMapper ?? new ExpenseClaimMapper($db);
        $this->txMapper = $txMapper ?? new TreasuryTransactionMapper($db);
    }

    /**
     * Build complete Dashboard view model from live database queries.
     *
     * @return array<string, mixed>
     */
    public function getDashboardData(int $externalSocietyId): array
    {
        /** @var ?SocietyAccount $account */
        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null) {
            return [
                'account'            => null,
                'currentBalance'     => '0.00',
                'cashBreakdown'      => ['bank' => '0.00', 'petty_cash' => '0.00', 'total_inflow' => '0.00', 'total_outflow' => '0.00'],
                'totalAllocated'     => '0.00',
                'totalCommitted'     => '0.00',
                'pendingClaimsCount' => 0,
                'pendingClaimsTotal' => '0.00',
                'unspentBuffer'      => '0.00',
                'sponsorshipSummary' => ['total_pledged' => '0.00', 'cash_pledged' => '0.00', 'cash_collected' => '0.00', 'cash_due' => '0.00', 'paid_pct' => 0],
                'monthlyCashflow'    => [],
                'budgetCards'        => [],
                'recentMovements'    => [],
            ];
        }

        $accountId = (int) $account->getId();
        $currentBalance = $this->accountMapper->calculateCurrentBalance($account);
        $cashBreakdown = $this->accountMapper->calculateCashBreakdown($account);

        $budgets = $this->budgetMapper->findBySocietyAccountId($accountId);
        $budgetById = [];
        $totalAllocated = '0.00';
        $totalCommitted = '0.00';
        $budgetCards = [];

        foreach ($budgets as $budget) {
            $bid = (int) $budget->getId();
            $budgetById[$bid] = $budget;
            $this->budgetMapper->loadLineItems($budget, $this->lineMapper);
            $committed = $this->budgetMapper->calculateCommittedSpend($budget);
            $allocated = $budget->getAllocatedAmount();
            $remaining = Money::sub($allocated, $committed);

            if ($budget->getAllocationStatus() !== 'cancelled') {
                $totalAllocated = Money::add($totalAllocated, $allocated);
                $totalCommitted = Money::add($totalCommitted, $committed);
            }

            $pct = Money::compare($allocated, '0.00') > 0
                ? min(100.0, round(((float) $committed / (float) $allocated) * 100.0, 1))
                : 0.0;

            $budgetCards[] = [
                'budget'    => $budget,
                'committed' => $committed,
                'remaining' => $remaining,
                'pct'       => $pct,
            ];
        }

        // Claims belonging to this society's budgets
        $claims = $this->filterClaimsForBudgets($this->claimMapper->findAll('submitted_at DESC, id DESC'), $budgetById);
        $pendingClaimsCount = 0;
        $pendingClaimsTotal = '0.00';
        foreach ($claims as $claim) {
            if ($claim->isPendingReview()) {
                $pendingClaimsCount++;
                $pendingClaimsTotal = Money::add($pendingClaimsTotal, $claim->getAmount());
            }
        }

        $unspentBuffer = Money::sub(Money::sub($totalAllocated, $totalCommitted), $pendingClaimsTotal);
        if (Money::compare($unspentBuffer, '0.00') < 0) {
            $unspentBuffer = '0.00';
        }

        // Sponsorship cash vs pledge metrics
        $sponsorships = $this->sponsorshipMapper->findBySocietyAccountId($accountId);
        $collectedMap = $this->sponsorshipMapper->calculateCollectedCashMap($accountId);
        $totalPledged = '0.00';
        $cashPledged = '0.00';
        $cashCollected = '0.00';
        foreach ($sponsorships as $sp) {
            if ($sp->getPaymentStatus() === 'cancelled') {
                continue;
            }
            $totalPledged = Money::add($totalPledged, $sp->getPledgedAmount());
            if ($sp->getContributionType() === 'cash') {
                $cashPledged = Money::add($cashPledged, $sp->getPledgedAmount());
                $cashCollected = Money::add($cashCollected, $collectedMap[(int) $sp->getId()] ?? '0.00');
            }
        }
        $cashDue = Money::sub($cashPledged, $cashCollected);
        if (Money::compare($cashDue, '0.00') < 0) {
            $cashDue = '0.00';
        }
        $paidPct = Money::compare($cashPledged, '0.00') > 0
            ? (int) round(((float) $cashCollected / (float) $cashPledged) * 100.0)
            : 0;

        // Recent movements blend latest claims and recent treasury cash transactions chronologically
        $recentTxs = $this->txMapper->findRecentBySocietyAccount($accountId, 8);
        $spById = [];
        foreach ($sponsorships as $sp) {
            $spById[(int) $sp->getId()] = $sp;
        }
        $recentMovements = $this->buildRecentMovements($claims, $recentTxs, $budgetById, $spById);

        return [
            'account'            => $account,
            'currentBalance'     => $currentBalance,
            'cashBreakdown'      => $cashBreakdown,
            'totalAllocated'     => $totalAllocated,
            'totalCommitted'     => $totalCommitted,
            'pendingClaimsCount' => $pendingClaimsCount,
            'pendingClaimsTotal' => $pendingClaimsTotal,
            'unspentBuffer'      => $unspentBuffer,
            'sponsorshipSummary' => [
                'total_pledged'  => $totalPledged,
                'cash_pledged'   => $cashPledged,
                'cash_collected' => $cashCollected,
                'cash_due'       => $cashDue,
                'paid_pct'       => $paidPct,
            ],
            'monthlyCashflow'    => $this->txMapper->calculateMonthlyCashflow($accountId),
            'budgetCards'        => $budgetCards,
            'recentMovements'    => $recentMovements,
        ];
    }

    /**
     * @param array<int, ExpenseClaim> $claims
     * @param array<int, EventBudget> $budgetById
     * @return array<int, ExpenseClaim>
     */
    private function filterClaimsForBudgets(array $claims, array $budgetById): array
    {
        return array_values(array_filter(
            $claims,
            static fn (ExpenseClaim $c): bool => isset($budgetById[$c->getEventBudgetId()])
        ));
    }

    /**
     * @param array<int, ExpenseClaim> $claims
     * @param array<int, TreasuryTransaction> $txs
     * @param array<int, EventBudget> $budgetById
     * @param array<int, Sponsorship> $spById
     * @return array<int, array<string, mixed>>
     */
    private function buildRecentMovements(array $claims, array $txs, array $budgetById, array $spById): array
    {
        $items = [];
        foreach (array_slice($claims, 0, 5) as $claim) {
            $event = $budgetById[$claim->getEventBudgetId()] ?? null;
            $items[] = [
                'sort_ts'     => (string) ($claim->getSubmittedAt() ?? $claim->getCreatedAt() ?? ''),
                'ref_id'      => $claim->getClaimCode(),
                'title'       => $claim->getTitle(),
                'event_title' => $event?->getEventTitleSnapshot() ?? 'Event Budget',
                'party'       => $claim->getClaimantNameSnapshot(),
                'type_label'  => 'Expense Claim',
                'type_badge'  => 'neutral',
                'is_inflow'   => false,
                'amount'      => $claim->getAmount(),
                'status'      => $claim->getStatus(),
                'action_url'  => '/claims?claim=' . urlencode($claim->getClaimCode()),
                'action_text' => 'Inspect',
            ];
        }

        foreach ($txs as $tx) {
            if ($tx->getExpenseClaimId() !== null) {
                continue;
            }
            $event = $tx->getEventBudgetId() !== null ? ($budgetById[$tx->getEventBudgetId()] ?? null) : null;
            $sp = $tx->getSponsorshipId() !== null ? ($spById[$tx->getSponsorshipId()] ?? null) : null;
            $items[] = [
                'sort_ts'     => $tx->getOccurredAt(),
                'ref_id'      => $sp?->getSponsorCode() ?? ($tx->getExternalReference() ?? 'TX-' . $tx->getId()),
                'title'       => $tx->getDescription(),
                'event_title' => $event?->getEventTitleSnapshot() ?? 'Society Treasury',
                'party'       => $sp?->getOrganizationName() ?? ucwords(str_replace('_', ' ', $tx->getSourceType())),
                'type_label'  => $sp !== null ? 'Sponsorship' : ($tx->getDirection() === 'inflow' ? 'Cash Inflow' : 'Direct Vendor'),
                'type_badge'  => $tx->getDirection() === 'inflow' ? 'teal' : 'neutral',
                'is_inflow'   => $tx->getDirection() === 'inflow',
                'amount'      => $tx->getAmount(),
                'status'      => $sp?->getPaymentStatus() ?? 'settled',
                'action_url'  => $sp !== null ? '/sponsorships' : '/reports',
                'action_text' => 'Details',
            ];
        }

        usort($items, static fn (array $a, array $b): int => strcmp($b['sort_ts'], $a['sort_ts']));
        return array_slice($items, 0, 8);
    }
}
