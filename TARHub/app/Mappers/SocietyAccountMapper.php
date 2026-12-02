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
