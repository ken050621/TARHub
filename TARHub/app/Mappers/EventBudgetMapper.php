<?php
/**
 * EventBudget Data Mapper
 *
 * Maps `event_budgets` rows to EventBudget entities and loads parent
 * SocietyAccount, child BudgetLineItems, and ExpenseClaims without cycles.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\EventBudget;
use Core\BaseEntity;
use Core\BaseMapper;
use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventBudgetMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'event_budgets';
    }

    protected function hydrate(array $row): EventBudget
    {
        $entity = new EventBudget();
        $this->hydrateBaseFields($entity, $row);
        $entity->setSocietyAccountId((int) $row['society_account_id']);
        $entity->setExternalEventId((int) $row['external_event_id']);
        $entity->setBudgetCode((string) $row['budget_code']);
        $entity->setApprovalRef((string) $row['approval_ref']);
        $entity->setEventTitleSnapshot((string) $row['event_title_snapshot']);
        $entity->setEventDateSnapshot($row['event_date_snapshot'] !== null ? (string) $row['event_date_snapshot'] : null);
        $entity->setVenueSnapshot($row['venue_snapshot'] !== null ? (string) $row['venue_snapshot'] : null);
        $entity->setCoordinatorUserId((int) $row['coordinator_user_id']);
        $entity->setCoordinatorNameSnapshot((string) $row['coordinator_name_snapshot']);
        $entity->setAllocatedAmount((string) $row['allocated_amount']);
        $entity->setRationale($row['rationale'] !== null ? (string) $row['rationale'] : null);
        $entity->setAllocationStatus((string) $row['allocation_status']);
        $entity->setApprovedByUserId((int) $row['approved_by_user_id']);
        $entity->setApprovedAt($row['approved_at'] !== null ? (string) $row['approved_at'] : null);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var EventBudget $entity */
        return [
            'society_account_id'        => $entity->getSocietyAccountId(),
            'external_event_id'         => $entity->getExternalEventId(),
            'budget_code'               => $entity->getBudgetCode(),
            'approval_ref'              => $entity->getApprovalRef(),
            'event_title_snapshot'      => $entity->getEventTitleSnapshot(),
            'event_date_snapshot'       => $entity->getEventDateSnapshot(),
            'venue_snapshot'            => $entity->getVenueSnapshot(),
            'coordinator_user_id'       => $entity->getCoordinatorUserId(),
            'coordinator_name_snapshot' => $entity->getCoordinatorNameSnapshot(),
            'allocated_amount'          => $entity->getAllocatedAmount(),
            'rationale'                 => $entity->getRationale(),
            'allocation_status'         => $entity->getAllocationStatus(),
            'approved_by_user_id'       => $entity->getApprovedByUserId(),
            'approved_at'               => $entity->getApprovedAt(),
        ];
    }

    /**
     * @return array<int, EventBudget>
     */
    public function findBySocietyAccountId(int $societyAccountId): array
    {
        return $this->findWhere('`society_account_id` = :sid', ['sid' => $societyAccountId], 'id ASC');
    }

    public function findByBudgetCode(string $budgetCode): ?EventBudget
    {
        /** @var ?EventBudget */
        return $this->findOneWhere('`budget_code` = :code', ['code' => $budgetCode]);
    }

    public function loadSocietyAccount(EventBudget $budget, SocietyAccountMapper $accountMapper): EventBudget
    {
        if ($budget->getSocietyAccountId() > 0) {
            /** @var ?\App\Entities\SocietyAccount $acc */
            $acc = $accountMapper->findById($budget->getSocietyAccountId());
            $budget->setSocietyAccount($acc);
        }
        return $budget;
    }

    public function loadLineItems(EventBudget $budget, BudgetLineItemMapper $lineMapper): EventBudget
    {
        $id = $budget->getId();
        if ($id === null) {
            return $budget;
        }
        $items = $lineMapper->findByEventBudgetId($id);
        foreach ($items as $item) {
            $item->setEventBudget($budget);
        }
        $budget->setLineItems($items);
        return $budget;
    }

    public function loadExpenseClaims(EventBudget $budget, ExpenseClaimMapper $claimMapper): EventBudget
    {
        $id = $budget->getId();
        if ($id === null) {
            return $budget;
        }
        $claims = $claimMapper->findByEventBudgetId($id);
        foreach ($claims as $claim) {
            $claim->setEventBudget($budget);
        }
        $budget->setExpenseClaims($claims);
        return $budget;
    }

    /**
     * Calculate committed/spent total (approved/reimbursed claims + direct vendor outflows).
     */
    public function calculateCommittedSpend(EventBudget $budget): string
    {
        $id = $budget->getId();
        if ($id === null) {
            return '0.00';
        }

        $claimSql = "
            SELECT COALESCE(SUM(`amount`), 0.00) AS total
            FROM `expense_claims`
            WHERE `event_budget_id` = :id
              AND `status` IN ('approved', 'reimbursed')
        ";
        $claimTotal = (string) ($this->execute($claimSql, ['id' => $id])->fetch()['total'] ?? '0.00');

        $vendorSql = "
            SELECT COALESCE(SUM(`amount`), 0.00) AS total
            FROM `treasury_transactions`
            WHERE `event_budget_id` = :id
              AND `direction` = 'outflow'
              AND `source_type` = 'direct_vendor_expense'
        ";
        $vendorTotal = (string) ($this->execute($vendorSql, ['id' => $id])->fetch()['total'] ?? '0.00');

        return Money::add($claimTotal, $vendorTotal);
    }
}
