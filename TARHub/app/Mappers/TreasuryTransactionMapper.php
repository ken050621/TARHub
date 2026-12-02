<?php
/**
 * TreasuryTransaction Data Mapper
 *
 * Maps `treasury_transactions` rows to TreasuryTransaction entities and loads
 * linked SocietyAccount, EventBudget, Sponsorship, and ExpenseClaim objects.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\TreasuryTransaction;
use Core\BaseEntity;
use Core\BaseMapper;
use Core\Money;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class TreasuryTransactionMapper extends BaseMapper
{
    /**
     * @return array<int, TreasuryTransaction>
     */
    public function findRecentBySocietyAccount(int $societyAccountId, int $limit = 12): array
    {
        return $this->findWhere(
            '`society_account_id` = :sid',
            ['sid' => $societyAccountId],
            'occurred_at DESC, id DESC',
            $limit
        );
    }

    /**
     * Aggregate monthly inflow/outflow totals chronologically for charts.
     *
     * @return array<int, array{month_key: string, month_label: string, inflow: string, outflow: string}>
     */
    public function calculateMonthlyCashflow(int $societyAccountId): array
    {
        $sql = "
            SELECT
                DATE_FORMAT(`occurred_at`, '%Y-%m') AS month_key,
                DATE_FORMAT(`occurred_at`, '%b %Y') AS month_label,
                COALESCE(SUM(CASE WHEN `direction` = 'inflow' THEN `amount` ELSE 0.00 END), 0.00) AS inflow,
                COALESCE(SUM(CASE WHEN `direction` = 'outflow' THEN `amount` ELSE 0.00 END), 0.00) AS outflow
            FROM `treasury_transactions`
            WHERE `society_account_id` = :sid
            GROUP BY `month_key`, `month_label`
            ORDER BY `month_key` ASC
        ";
        $rows = $this->execute($sql, ['sid' => $societyAccountId])->fetchAll();
        $result = [];
        foreach ($rows as $row) {
            $result[] = [
                'month_key'   => (string) $row['month_key'],
                'month_label' => (string) $row['month_label'],
                'inflow'      => Money::normalize((string) $row['inflow']),
                'outflow'     => Money::normalize((string) $row['outflow']),
            ];
        }
        return $result;
    }

    /**
     * Aggregate cash inflows/outflows grouped by source_type, optionally scoped to one event.
     *
     * @return array<string, array{inflow: string, outflow: string}>
     */
    public function summarizeBySourceType(int $societyAccountId, ?int $eventBudgetId = null): array
    {
        $sql = "
            SELECT
                `source_type`,
                COALESCE(SUM(CASE WHEN `direction` = 'inflow' THEN `amount` ELSE 0.00 END), 0.00) AS inflow,
                COALESCE(SUM(CASE WHEN `direction` = 'outflow' THEN `amount` ELSE 0.00 END), 0.00) AS outflow
            FROM `treasury_transactions`
            WHERE `society_account_id` = :sid
        ";
        $params = ['sid' => $societyAccountId];
        if ($eventBudgetId !== null) {
            $sql .= ' AND `event_budget_id` = :ebid';
            $params['ebid'] = $eventBudgetId;
        }
        $sql .= ' GROUP BY `source_type`';

        $rows = $this->execute($sql, $params)->fetchAll();
        $map = [];
        foreach ($rows as $row) {
            $map[(string) $row['source_type']] = [
                'inflow'  => Money::normalize((string) $row['inflow']),
                'outflow' => Money::normalize((string) $row['outflow']),
            ];
        }
        return $map;
    }

    public function findByExpenseClaimId(int $expenseClaimId): ?TreasuryTransaction
    {
        /** @var ?TreasuryTransaction */
        return $this->findOneWhere('`expense_claim_id` = :cid', ['cid' => $expenseClaimId]);
    }

    protected function getTableName(): string
    {
        return 'treasury_transactions';
    }

    protected function hydrate(array $row): TreasuryTransaction
    {
        $entity = new TreasuryTransaction();
        $this->hydrateBaseFields($entity, $row);
        $entity->setSocietyAccountId((int) $row['society_account_id']);
        $entity->setEventBudgetId($row['event_budget_id'] !== null ? (int) $row['event_budget_id'] : null);
        $entity->setSponsorshipId($row['sponsorship_id'] !== null ? (int) $row['sponsorship_id'] : null);
        $entity->setExpenseClaimId($row['expense_claim_id'] !== null ? (int) $row['expense_claim_id'] : null);
        $entity->setDirection((string) $row['direction']);
        $entity->setSourceType((string) $row['source_type']);
        $entity->setPaymentChannel((string) $row['payment_channel']);
        $entity->setAmount((string) $row['amount']);
        $entity->setDescription((string) $row['description']);
        $entity->setExternalReference($row['external_reference'] !== null ? (string) $row['external_reference'] : null);
        $entity->setOccurredAt((string) $row['occurred_at']);
        $entity->setRecordedByUserId((int) $row['recorded_by_user_id']);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var TreasuryTransaction $entity */
        return [
            'society_account_id'  => $entity->getSocietyAccountId(),
            'event_budget_id'     => $entity->getEventBudgetId(),
            'sponsorship_id'      => $entity->getSponsorshipId(),
            'expense_claim_id'    => $entity->getExpenseClaimId(),
            'direction'           => $entity->getDirection(),
            'source_type'         => $entity->getSourceType(),
            'payment_channel'     => $entity->getPaymentChannel(),
            'amount'              => $entity->getAmount(),
            'description'         => $entity->getDescription(),
            'external_reference'  => $entity->getExternalReference(),
            'occurred_at'         => $entity->getOccurredAt(),
            'recorded_by_user_id' => $entity->getRecordedByUserId(),
        ];
    }

    /**
     * @return array<int, TreasuryTransaction>
     */
    public function findBySocietyAccountId(int $societyAccountId): array
    {
        return $this->findWhere(
            '`society_account_id` = :sid',
            ['sid' => $societyAccountId],
            'occurred_at DESC, id DESC'
        );
    }

    public function loadRelationships(
        TreasuryTransaction $tx,
        SocietyAccountMapper $accountMapper,
        EventBudgetMapper $budgetMapper,
        SponsorshipMapper $sponsorMapper,
        ExpenseClaimMapper $claimMapper
    ): TreasuryTransaction {
        /** @var ?\App\Entities\SocietyAccount $acc */
        $acc = $accountMapper->findById($tx->getSocietyAccountId());
        $tx->setSocietyAccount($acc);

        if ($tx->getEventBudgetId() !== null) {
            /** @var ?\App\Entities\EventBudget $budget */
            $budget = $budgetMapper->findById($tx->getEventBudgetId());
            $tx->setEventBudget($budget);
        }
        if ($tx->getSponsorshipId() !== null) {
            /** @var ?\App\Entities\Sponsorship $sp */
            $sp = $sponsorMapper->findById($tx->getSponsorshipId());
            $tx->setSponsorship($sp);
        }
        if ($tx->getExpenseClaimId() !== null) {
            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $claimMapper->findById($tx->getExpenseClaimId());
            $tx->setExpenseClaim($claim);
        }

        return $tx;
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Treasury ledger transactions cannot be deleted; record a reversing adjustment instead.');
    }
}
