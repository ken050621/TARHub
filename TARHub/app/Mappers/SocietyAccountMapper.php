<?php
/**
 * SocietyAccount Data Mapper
 *
 * Maps `society_accounts` rows to SocietyAccount entities, loads related
 * EventBudgets/Sponsorships/Transactions on demand, and computes exact
 * decimal cash balances via TreasuryTransactions.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\SocietyAccount;
use Core\BaseEntity;
use Core\BaseMapper;
use Core\Money;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SocietyAccountMapper extends BaseMapper
{
    public function findByIdForUpdate(int $id): ?SocietyAccount
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('SocietyAccountMapper::findByIdForUpdate() requires an active transaction.');
        }

        unset($this->identityMap[$id]);
        $sql = 'SELECT * FROM `society_accounts` WHERE `id` = :id LIMIT 1 FOR UPDATE';
        $row = $this->execute($sql, ['id' => $id])->fetch();
        if ($row === false) {
            return null;
        }

        /** @var SocietyAccount $entity */
        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity;
    }

    public function loadTransactions(SocietyAccount $account, TreasuryTransactionMapper $txMapper): SocietyAccount
    {
        $id = $account->getId();
        if ($id === null) {
            return $account;
        }
        $txs = $txMapper->findBySocietyAccountId($id);
        foreach ($txs as $tx) {
            $tx->setSocietyAccount($account);
        }
        $account->setTransactions($txs);
        return $account;
    }

    /**
     * Derive Bank and Petty Cash channel balances using BCMath.
     * Opening society reserve starts as bank capital.
     *
     * @return array{bank: string, petty_cash: string, total_inflow: string, total_outflow: string}
     */
    public function calculateCashBreakdown(SocietyAccount $account): array
    {
        $id = $account->getId();
        if ($id === null) {
            return [
                'bank'          => $account->getOpeningBalance(),
                'petty_cash'    => '0.00',
                'total_inflow'  => '0.00',
                'total_outflow' => '0.00',
            ];
        }

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN `payment_channel` = 'bank' AND `direction` = 'inflow' THEN `amount` ELSE 0.00 END), 0.00) AS bank_in,
                COALESCE(SUM(CASE WHEN `payment_channel` = 'bank' AND `direction` = 'outflow' THEN `amount` ELSE 0.00 END), 0.00) AS bank_out,
                COALESCE(SUM(CASE WHEN `payment_channel` = 'petty_cash' AND `direction` = 'inflow' THEN `amount` ELSE 0.00 END), 0.00) AS cash_in,
                COALESCE(SUM(CASE WHEN `payment_channel` = 'petty_cash' AND `direction` = 'outflow' THEN `amount` ELSE 0.00 END), 0.00) AS cash_out
            FROM `treasury_transactions`
            WHERE `society_account_id` = :id
        ";
        $row = $this->execute($sql, ['id' => $id])->fetch() ?: [];

        $bankIn = (string) ($row['bank_in'] ?? '0.00');
        $bankOut = (string) ($row['bank_out'] ?? '0.00');
        $cashIn = (string) ($row['cash_in'] ?? '0.00');
        $cashOut = (string) ($row['cash_out'] ?? '0.00');

        return [
            'bank'          => Money::sub(Money::add($account->getOpeningBalance(), $bankIn), $bankOut),
            'petty_cash'    => Money::sub($cashIn, $cashOut),
            'total_inflow'  => Money::add($bankIn, $cashIn),
            'total_outflow' => Money::add($bankOut, $cashOut),
        ];
    }

    /**
     * Sum all non-cancelled event budget ceilings for the society.
     */
    public function calculateTotalAllocatedBudgets(SocietyAccount $account, ?int $excludeEventBudgetId = null): string
    {
        $id = $account->getId();
        if ($id === null) {
            return '0.00';
        }

        $sql = "
            SELECT COALESCE(SUM(`allocated_amount`), 0.00) AS total
            FROM `event_budgets`
            WHERE `society_account_id` = :id
              AND `allocation_status` <> 'cancelled'
        ";
        $params = ['id' => $id];
        if ($excludeEventBudgetId !== null) {
            $sql .= ' AND `id` <> :exclude_id';
            $params['exclude_id'] = $excludeEventBudgetId;
        }

        return Money::normalize((string) ($this->execute($sql, $params)->fetch()['total'] ?? '0.00'));
    }

    /**
     * Sum approved (committed, not yet disbursed) claims under the society's budgets.
     */
    public function calculateApprovedUnpaidClaims(SocietyAccount $account): string
    {
        $id = $account->getId();
        if ($id === null) {
            return '0.00';
        }

        $sql = "
            SELECT COALESCE(SUM(ec.`amount`), 0.00) AS total
            FROM `expense_claims` ec
            INNER JOIN `event_budgets` eb ON eb.`id` = ec.`event_budget_id`
            WHERE eb.`society_account_id` = :id
              AND ec.`status` = 'approved'
        ";
        return Money::normalize((string) ($this->execute($sql, ['id' => $id])->fetch()['total'] ?? '0.00'));
    }

    protected function getTableName(): string
    {
        return 'society_accounts';
    }

    protected function hydrate(array $row): SocietyAccount
    {
        $entity = new SocietyAccount();
        $this->hydrateBaseFields($entity, $row);
        $entity->setExternalSocietyId((int) $row['external_society_id']);
        $entity->setSocietyCode((string) $row['society_code']);
        $entity->setSocietyName((string) $row['society_name']);
        $entity->setAcademicTerm((string) $row['academic_term']);
        $entity->setOpeningBalance((string) $row['opening_balance']);
        $entity->setSemesterPoolCap((string) $row['semester_pool_cap']);
        $entity->setStatus((string) $row['status']);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var SocietyAccount $entity */
        return [
            'external_society_id' => $entity->getExternalSocietyId(),
            'society_code'        => $entity->getSocietyCode(),
            'society_name'        => $entity->getSocietyName(),
            'academic_term'       => $entity->getAcademicTerm(),
            'opening_balance'     => $entity->getOpeningBalance(),
            'semester_pool_cap'   => $entity->getSemesterPoolCap(),
            'status'              => $entity->getStatus(),
        ];
    }

    public function findActiveByExternalSociety(int $externalSocietyId): ?SocietyAccount
    {
        /** @var ?SocietyAccount */
        return $this->findOneWhere(
            '`external_society_id` = :extId AND `status` = :status',
            ['extId' => $externalSocietyId, 'status' => SocietyAccount::STATUS_ACTIVE],
            'id DESC'
        );
    }

    public function loadEventBudgets(SocietyAccount $account, EventBudgetMapper $budgetMapper): SocietyAccount
    {
        $id = $account->getId();
        if ($id === null) {
            return $account;
        }
        $budgets = $budgetMapper->findBySocietyAccountId($id);
        foreach ($budgets as $budget) {
            $budget->setSocietyAccount($account);
        }
        $account->setEventBudgets($budgets);
        return $account;
    }

    public function loadSponsorships(SocietyAccount $account, SponsorshipMapper $sponsorshipMapper): SocietyAccount
    {
        $id = $account->getId();
        if ($id === null) {
            return $account;
        }
        $sponsors = $sponsorshipMapper->findBySocietyAccountId($id);
        foreach ($sponsors as $sp) {
            $sp->setSocietyAccount($account);
        }
        $account->setSponsorships($sponsors);
        return $account;
    }

    /**
     * Calculate live cash balance (opening_balance + inflows - outflows) using BCMath.
     */
    public function calculateCurrentBalance(SocietyAccount $account): string
    {
        $id = $account->getId();
        if ($id === null) {
            return $account->getOpeningBalance();
        }

        $sql = "
            SELECT
                COALESCE(SUM(CASE WHEN `direction` = 'inflow' THEN `amount` ELSE 0.00 END), 0.00) AS total_inflow,
                COALESCE(SUM(CASE WHEN `direction` = 'outflow' THEN `amount` ELSE 0.00 END), 0.00) AS total_outflow
            FROM `treasury_transactions`
            WHERE `society_account_id` = :id
        ";
        $row = $this->execute($sql, ['id' => $id])->fetch();
        $inflow = (string) ($row['total_inflow'] ?? '0.00');
        $outflow = (string) ($row['total_outflow'] ?? '0.00');

        return Money::sub(Money::add($account->getOpeningBalance(), $inflow), $outflow);
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Society accounts cannot be deleted when retaining financial history.');
    }
}
