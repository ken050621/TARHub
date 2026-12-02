<?php
/**
 * BudgetAllocationService
 *
 * Handles Event Budget creation, ceiling adjustments, and category line-item
 * reallocation inside pessimistic-locked database transactions, strictly
 * enforcing society pool caps and category sub-allocation sums.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Services;

use App\Entities\BudgetLineItem;
use App\Entities\EventBudget;
use App\Entities\SocietyAccount;
use App\Mappers\BudgetLineItemMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\SocietyAccountMapper;
use App\Security\AuthenticatedUser;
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

final class BudgetAllocationService
{
    private Database $db;
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private BudgetLineItemMapper $lineMapper;
    private AuthorizationService $auth;

    public function __construct(
        Database $db,
        ?SocietyAccountMapper $accountMapper = null,
        ?EventBudgetMapper $budgetMapper = null,
        ?BudgetLineItemMapper $lineMapper = null,
        ?AuthorizationService $auth = null
    ) {
        $this->db = $db;
        $this->accountMapper = $accountMapper ?? new SocietyAccountMapper($db);
        $this->budgetMapper = $budgetMapper ?? new EventBudgetMapper($db);
        $this->lineMapper = $lineMapper ?? new BudgetLineItemMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
    }

    /**
     * Load Event Budget cards and summary metrics for display.
     *
     * @return array<string, mixed>
     */
    public function listBudgetsForSociety(int $externalSocietyId): array
    {
        /** @var ?SocietyAccount $account */
        $account = $this->accountMapper->findActiveByExternalSociety($externalSocietyId);
        if ($account === null) {
            return [
                'account'             => null,
                'budgets'             => [],
                'totalAllocated'      => '0.00',
                'totalCommitted'      => '0.00',
                'totalRemaining'      => '0.00',
                'unallocatedPool'     => '0.00',
                'allocatedPoolPct'    => 0.0,
                'spentOfAllocatedPct' => 0.0,
            ];
        }

        $accountId = (int) $account->getId();
        $rawBudgets = $this->budgetMapper->findBySocietyAccountId($accountId);

        $rows = [];
        $totalAllocated = '0.00';
        $totalCommitted = '0.00';

        foreach ($rawBudgets as $budget) {
            $bid = (int) $budget->getId();
            $this->budgetMapper->loadLineItems($budget, $this->lineMapper);
            $committed = $this->budgetMapper->calculateCommittedSpend($budget);
            $allocated = $budget->getAllocatedAmount();
            $remaining = Money::sub($allocated, $committed);
            $catSpendMap = $this->budgetMapper->calculateCategorySpendMap($bid);

            if ($budget->getAllocationStatus() !== 'cancelled') {
                $totalAllocated = Money::add($totalAllocated, $allocated);
                $totalCommitted = Money::add($totalCommitted, $committed);
            }

            $pct = Money::compare($allocated, '0.00') > 0
                ? min(100.0, round(((float) $committed / (float) $allocated) * 100.0, 1))
                : 0.0;

            $lineDetails = [];
            $lineAllocatedTotal = '0.00';
            foreach ($budget->getLineItems() ?? [] as $line) {
                $lid = (int) $line->getId();
                $lineSpent = $catSpendMap[$lid]['committed'] ?? '0.00';
                $linePending = $catSpendMap[$lid]['pending'] ?? '0.00';
                $lineAllocatedTotal = Money::add($lineAllocatedTotal, $line->getAllocatedAmount());
                $lineDetails[] = [
                    'id'               => $lid,
                    'category_name'    => $line->getCategoryName(),
                    'allocated_amount' => $line->getAllocatedAmount(),
                    'committed_spend'  => $lineSpent,
                    'pending_spend'    => $linePending,
                ];
            }

            $rows[] = [
                'budget'             => $budget,
                'committed'          => $committed,
                'remaining'          => $remaining,
                'utilization_pct'    => $pct,
                'line_details'       => $lineDetails,
                'line_allocated_sum' => $lineAllocatedTotal,
            ];
        }

        $poolCap = $account->getSemesterPoolCap();
        $totalRemaining = Money::sub($totalAllocated, $totalCommitted);
        $unallocatedPool = Money::sub($poolCap, $totalAllocated);
        if (Money::compare($unallocatedPool, '0.00') < 0) {
            $unallocatedPool = '0.00';
        }

        $allocatedPoolPct = Money::compare($poolCap, '0.00') > 0
            ? round(((float) $totalAllocated / (float) $poolCap) * 100.0, 1)
            : 0.0;
        $spentPct = Money::compare($totalAllocated, '0.00') > 0
            ? round(((float) $totalCommitted / (float) $totalAllocated) * 100.0, 1)
            : 0.0;

        return [
            'account'             => $account,
            'budgets'             => $rows,
            'totalAllocated'      => $totalAllocated,
            'totalCommitted'      => $totalCommitted,
            'totalRemaining'      => $totalRemaining,
            'unallocatedPool'     => $unallocatedPool,
            'allocatedPoolPct'    => $allocatedPoolPct,
            'spentOfAllocatedPct' => $spentPct,
        ];
    }

    /**
     * Create a new approved EventBudget + optional category line items transactionally.
     *
     * @param array<string, mixed> $input
     */
    public function createBudget(array $input, ?AuthenticatedUser $actor = null): EventBudget
    {
        $user = $this->auth->requireAnyRole([AuthenticatedUser::ROLE_TREASURER], 'allocate event budgets', $actor);
        $externalSocietyId = $user->getSocietyId();

        /** @var ?SocietyAccount $account */
        $account = $externalSocietyId !== null
            ? $this->accountMapper->findActiveByExternalSociety($externalSocietyId)
            : null;
        if ($account === null || $account->getId() === null) {
            throw new DomainException('Active society treasury account not found for your society context.');
        }

        $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'society budget allocation');

        $eventTitle = trim((string) ($input['event_title_snapshot'] ?? ''));
        $budgetCode = strtoupper(trim((string) ($input['budget_code'] ?? '')));
        $approvalRef = trim((string) ($input['approval_ref'] ?? ''));
        $coordinatorName = trim((string) ($input['coordinator_name_snapshot'] ?? ''));
        $coordinatorUserId = isset($input['coordinator_user_id']) && (int) $input['coordinator_user_id'] > 0
            ? (int) $input['coordinator_user_id']
            : $user->getUserId();
        $externalEventId = isset($input['external_event_id']) ? (int) $input['external_event_id'] : 0;
        $allocatedAmount = Money::normalize((string) ($input['allocated_amount'] ?? '0'));

        if ($eventTitle === '' || $budgetCode === '' || $approvalRef === '' || $coordinatorName === '') {
            throw new InvalidArgumentException('Event title, budget code, approval reference, and coordinator name are required.');
        }
        if ($externalEventId <= 0) {
            throw new InvalidArgumentException('A positive external Module 2 Event ID is required.');
        }
        if (Money::compare($allocatedAmount, '0.00') <= 0) {
            throw new InvalidArgumentException('Allocated budget ceiling must be greater than RM 0.00.');
        }

        $parsedLines = $this->parseCategoryLineInputs($input['line_items'] ?? []);

        return $this->db->transactional(function () use (
            $account,
            $user,
            $eventTitle,
            $budgetCode,
            $approvalRef,
            $coordinatorName,
            $coordinatorUserId,
            $externalEventId,
            $allocatedAmount,
            $parsedLines,
            $input
        ): EventBudget {
            $lockedAccount = $this->accountMapper->findByIdForUpdate((int) $account->getId());
            if ($lockedAccount === null) {
                throw new DomainException('Society account disappeared during transaction.');
            }

            if ($this->budgetMapper->findByBudgetCode($budgetCode) !== null) {
                throw new DomainException('Budget code already exists: ' . $budgetCode);
            }
            if ($this->budgetMapper->findBySocietyAndExternalEvent((int) $lockedAccount->getId(), $externalEventId) !== null) {
                throw new DomainException('This external event already has a budget allocation in the active term.');
            }

            $existingTotal = $this->accountMapper->calculateTotalAllocatedBudgets($lockedAccount);
            $projectedTotal = Money::add($existingTotal, $allocatedAmount);
            if (Money::compare($projectedTotal, $lockedAccount->getSemesterPoolCap()) > 0) {
                throw new DomainException(
                    sprintf(
                        'Cannot allocate %s: total allocations (%s) would exceed semester pool cap (%s).',
                        Money::formatMyr($allocatedAmount),
                        Money::formatMyr($projectedTotal),
                        Money::formatMyr($lockedAccount->getSemesterPoolCap())
                    )
                );
            }

            $this->assertLineItemsWithinBudget($parsedLines, $allocatedAmount);

            $budget = new EventBudget();
            $budget->setSocietyAccountId((int) $lockedAccount->getId());
            $budget->setExternalEventId($externalEventId);
            $budget->setBudgetCode($budgetCode);
            $budget->setApprovalRef($approvalRef);
            $budget->setEventTitleSnapshot($eventTitle);
            $budget->setEventDateSnapshot(!empty($input['event_date_snapshot']) ? trim((string) $input['event_date_snapshot']) : null);
            $budget->setVenueSnapshot(!empty($input['venue_snapshot']) ? trim((string) $input['venue_snapshot']) : null);
            $budget->setCoordinatorUserId($coordinatorUserId);
            $budget->setCoordinatorNameSnapshot($coordinatorName);
            $budget->setAllocatedAmount($allocatedAmount);
            $budget->setRationale(!empty($input['rationale']) ? trim((string) $input['rationale']) : null);
            $budget->setAllocationStatus('active');
            $budget->setApprovedByUserId($user->getUserId());
            $budget->setApprovedAt((new DateTimeImmutable('now'))->format('Y-m-d H:i:s'));

            $this->budgetMapper->insert($budget);

            $savedLines = [];
            $sort = 1;
            foreach ($parsedLines as $lineData) {
                $item = new BudgetLineItem();
                $item->setEventBudgetId((int) $budget->getId());
                $item->setCategoryName($lineData['category_name']);
                $item->setAllocatedAmount($lineData['allocated_amount']);
                $item->setSortOrder($sort++);
                $this->lineMapper->insert($item);
                $savedLines[] = $item;
            }
            $budget->setLineItems($savedLines);

            return $budget;
        });
    }

    /**
     * Update an existing EventBudget ceiling, status, and/or reallocate category line caps atomically.
     *
     * @param array<string, mixed> $input
     */
    public function updateBudgetAndCategories(int $budgetId, array $input, ?AuthenticatedUser $actor = null): EventBudget
    {
        $user = $this->auth->requireAnyRole([AuthenticatedUser::ROLE_TREASURER], 'update event budget allocations', $actor);

        return $this->db->transactional(function () use ($budgetId, $input, $user): EventBudget {
            $budget = $this->budgetMapper->findByIdForUpdate($budgetId);
            if ($budget === null) {
                throw new InvalidArgumentException('Event budget not found.');
            }

            $account = $this->accountMapper->findByIdForUpdate($budget->getSocietyAccountId());
            if ($account === null) {
                throw new DomainException('Parent society account not found.');
            }
            $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'event budget allocation');

            $newStatus = isset($input['allocation_status']) ? trim((string) $input['allocation_status']) : $budget->getAllocationStatus();
            if (!in_array($newStatus, EventBudget::VALID_STATUSES, true)) {
                throw new InvalidArgumentException('Invalid event allocation status.');
            }

            $newAmount = isset($input['allocated_amount']) && $input['allocated_amount'] !== ''
                ? Money::normalize((string) $input['allocated_amount'])
                : $budget->getAllocatedAmount();

            $committed = $this->budgetMapper->calculateCommittedSpend($budget);
            if (Money::compare($newAmount, $committed) < 0) {
                throw new DomainException(
                    sprintf(
                        'Cannot lower event budget cap to %s below already committed expenditure (%s).',
                        Money::formatMyr($newAmount),
                        Money::formatMyr($committed)
                    )
                );
            }

            if ($newStatus !== 'cancelled') {
                $otherTotal = $this->accountMapper->calculateTotalAllocatedBudgets($account, $budgetId);
                $projectedTotal = Money::add($otherTotal, $newAmount);
                if (Money::compare($projectedTotal, $account->getSemesterPoolCap()) > 0) {
                    throw new DomainException(
                        sprintf(
                            'Updated budget exceeds semester pool cap (%s). Max allowed for this event is %s.',
                            Money::formatMyr($account->getSemesterPoolCap()),
                            Money::formatMyr(Money::sub($account->getSemesterPoolCap(), $otherTotal))
                        )
                    );
                }
            }

            $budget->setAllocatedAmount($newAmount);
            $budget->setAllocationStatus($newStatus);
            if (isset($input['rationale'])) {
                $budget->setRationale(trim((string) $input['rationale']) ?: null);
            }

            // Reallocate existing categories / add new categories transactionally
            $this->lineMapper->clearIdentityMap();
            $existingLines = $this->lineMapper->findByEventBudgetId($budgetId);
            $existingById = [];
            foreach ($existingLines as $existing) {
                $existingById[(int) $existing->getId()] = $existing;
            }

            if (isset($input['line_items']) && is_array($input['line_items']) && $input['line_items'] !== []) {
                $parsedLines = $this->parseCategoryLineInputs($input['line_items']);

                $effectiveById = [];
                foreach ($existingById as $eid => $existingItem) {
                    $effectiveById[$eid] = [
                        'id'               => $eid,
                        'category_name'    => $existingItem->getCategoryName(),
                        'allocated_amount' => $existingItem->getAllocatedAmount(),
                        'sort_order'       => $existingItem->getSortOrder(),
                    ];
                }

                $newLinesToInsert = [];
                foreach ($parsedLines as $lineData) {
                    $lineId = (int) $lineData['id'];
                    if ($lineId > 0) {
                        if (!isset($existingById[$lineId])) {
                            throw new InvalidArgumentException('Category line item #' . $lineId . ' does not belong to this event budget.');
                        }
                        $effectiveById[$lineId]['category_name'] = $lineData['category_name'];
                        $effectiveById[$lineId]['allocated_amount'] = $lineData['allocated_amount'];
                    } else {
                        $newLinesToInsert[] = $lineData;
                    }
                }

                // Check duplicates across ALL retained, updated, and new categories
                $mergedAll = array_merge(array_values($effectiveById), $newLinesToInsert);
                $seenMergedNames = [];
                foreach ($mergedAll as $cat) {
                    $norm = strtolower(trim((string) $cat['category_name']));
                    if (isset($seenMergedNames[$norm])) {
                        throw new InvalidArgumentException('Duplicate category name in allocation: ' . $cat['category_name']);
                    }
                    $seenMergedNames[$norm] = true;
                }

                // Validate total across ALL retained + updated + newly added rows
                $this->assertLineItemsWithinBudget($mergedAll, $newAmount);

                $maxSort = 0;
                foreach ($existingById as $existingItem) {
                    $maxSort = max($maxSort, $existingItem->getSortOrder());
                }

                foreach ($parsedLines as $lineData) {
                    $lineId = (int) $lineData['id'];
                    if ($lineId > 0) {
                        $item = $existingById[$lineId];
                        $item->setCategoryName($lineData['category_name']);
                        $item->setAllocatedAmount($lineData['allocated_amount']);
                        $this->lineMapper->update($item);
                    }
                }
                foreach ($newLinesToInsert as $lineData) {
                    $item = new BudgetLineItem();
                    $item->setEventBudgetId($budgetId);
                    $item->setCategoryName($lineData['category_name']);
                    $item->setAllocatedAmount($lineData['allocated_amount']);
                    $item->setSortOrder(++$maxSort);
                    $this->lineMapper->insert($item);
                }
            } else {
                // Ensure existing categories still fit under reduced cap
                $existingSum = '0.00';
                foreach ($existingLines as $line) {
                    $existingSum = Money::add($existingSum, $line->getAllocatedAmount());
                }
                if (Money::compare($existingSum, $newAmount) > 0) {
                    throw new DomainException(
                        sprintf(
                            'Sum of existing category line allocations (%s) exceeds new event budget (%s). Reallocate categories too.',
                            Money::formatMyr($existingSum),
                            Money::formatMyr($newAmount)
                        )
                    );
                }
            }

            $this->budgetMapper->update($budget);
            $this->lineMapper->clearIdentityMap();
            $this->budgetMapper->loadLineItems($budget, $this->lineMapper);
            return $budget;
        });
    }

    /**
     * @param mixed $rawLines
     * @return array<int, array{id: int, category_name: string, allocated_amount: string}>
     */
    private function parseCategoryLineInputs(mixed $rawLines): array
    {
        if (!is_array($rawLines)) {
            return [];
        }

        $parsed = [];
        $seenNames = [];
        foreach ($rawLines as $entry) {
            if (!is_array($entry)) {
                continue;
            }
            $name = trim((string) ($entry['category_name'] ?? ''));
            $rawAmt = trim((string) ($entry['allocated_amount'] ?? ''));
            if ($name === '' && $rawAmt === '') {
                continue;
            }
            if ($name === '') {
                throw new InvalidArgumentException('Each budget category row must have a category name.');
            }
            $normKey = strtolower($name);
            if (isset($seenNames[$normKey])) {
                throw new InvalidArgumentException('Duplicate category name in allocation: ' . $name);
            }
            $seenNames[$normKey] = true;

            $amt = Money::normalize($rawAmt !== '' ? $rawAmt : '0');
            if (Money::compare($amt, '0.00') < 0) {
                throw new InvalidArgumentException('Category allocation cannot be negative.');
            }

            $parsed[] = [
                'id'               => isset($entry['id']) ? (int) $entry['id'] : 0,
                'category_name'    => $name,
                'allocated_amount' => $amt,
            ];
        }

        return $parsed;
    }

    /**
     * @param array<int, array{id: int, category_name: string, allocated_amount: string}> $lines
     */
    private function assertLineItemsWithinBudget(array $lines, string $eventBudgetCap): void
    {
        $sum = '0.00';
        foreach ($lines as $line) {
            $sum = Money::add($sum, $line['allocated_amount']);
        }
        if (Money::compare($sum, $eventBudgetCap) > 0) {
            throw new DomainException(
                sprintf(
                    'Total category allocations (%s) cannot exceed the overall event budget (%s).',
                    Money::formatMyr($sum),
                    Money::formatMyr($eventBudgetCap)
                )
            );
        }
    }
}
