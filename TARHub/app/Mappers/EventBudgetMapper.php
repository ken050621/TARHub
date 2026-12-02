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
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventBudgetMapper extends BaseMapper
{
    public function findByIdForUpdate(int $id): ?EventBudget
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('EventBudgetMapper::findByIdForUpdate() requires an active transaction.');
        }

        unset($this->identityMap[$id]);
        $sql = 'SELECT * FROM `event_budgets` WHERE `id` = :id LIMIT 1 FOR UPDATE';
        $row = $this->execute($sql, ['id' => $id])->fetch();
        if ($row === false) {
            return null;
        }

        /** @var EventBudget $entity */
        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity;
    }

    public function findBySocietyAndExternalEvent(int $societyAccountId, int $externalEventId): ?EventBudget
    {
        /** @var ?EventBudget */
        return $this->findOneWhere(
            '`society_account_id` = :sid AND `external_event_id` = :eid',
            ['sid' => $societyAccountId, 'eid' => $externalEventId]
        );
    }

    public function calculateDirectVendorOutflow(EventBudget $budget): string
    {
        $id = $budget->getId();
        if ($id === null) {
            return '0.00';
        }

        $sql = "
            SELECT COALESCE(SUM(`amount`), 0.00) AS total
            FROM `treasury_transactions`
            WHERE `event_budget_id` = :id
              AND `direction` = 'outflow'
              AND `source_type` = 'direct_vendor_expense'
        ";
        return Money::normalize((string) ($this->execute($sql, ['id' => $id])->fetch()['total'] ?? '0.00'));
    }

    /**
     * Sum committed (approved/reimbursed) claims for this event, optionally excluding one claim ID.
     */
    public function calculateCommittedClaimSpend(EventBudget $budget, ?int $excludeClaimId = null): string
    {
        $id = $budget->getId();
        if ($id === null) {
            return '0.00';
        }

        $sql = "
            SELECT COALESCE(SUM(`amount`), 0.00) AS total
            FROM `expense_claims`
            WHERE `event_budget_id` = :id
              AND `status` IN ('approved', 'reimbursed')
        ";
        $params = ['id' => $id];
        if ($excludeClaimId !== null) {
            $sql .= ' AND `id` <> :exclude_id';
            $params['exclude_id'] = $excludeClaimId;
        }

        return Money::normalize((string) ($this->execute($sql, $params)->fetch()['total'] ?? '0.00'));
    }

    /**
     * Calculate committed and pending claim totals per budget_line_item_id for an EventBudget.
     *
     * @return array<int, array{committed: string, pending: string}>
     */
    public function calculateCategorySpendMap(int $eventBudgetId): array
    {
        $sql = "
            SELECT
                `budget_line_item_id`,
                COALESCE(SUM(CASE WHEN `status` IN ('approved', 'reimbursed') THEN `amount` ELSE 0.00 END), 0.00) AS committed,
                COALESCE(SUM(CASE WHEN `status` IN ('submitted', 'amendment_requested') THEN `amount` ELSE 0.00 END), 0.00) AS pending
            FROM `expense_claims`
            WHERE `event_budget_id` = :ebid
              AND `budget_line_item_id` IS NOT NULL
            GROUP BY `budget_line_item_id`
        ";
        $rows = $this->execute($sql, ['ebid' => $eventBudgetId])->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $lineId = (int) $row['budget_line_item_id'];
            $map[$lineId] = [
                'committed' => Money::normalize((string) $row['committed']),
                'pending'   => Money::normalize((string) $row['pending']),
            ];
        }
        return $map;
    }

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
