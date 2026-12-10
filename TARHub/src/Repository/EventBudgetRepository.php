<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\SocietyAccount;
use App\Utils\MoneyMath;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<EventBudget>
 */
final class EventBudgetRepository extends EntityRepository
{
    public function findForUpdate(int $budgetId): ?EventBudget
    {
        return $this->getEntityManager()->find(EventBudget::class, $budgetId, LockMode::PESSIMISTIC_WRITE);
    }

    /** @return list<EventBudget> */
    public function findByAccount(SocietyAccount $account): array
    {
        /** @var list<EventBudget> $rows */
        $rows = $this->findBy(['societyAccount' => $account], ['createdAt' => 'DESC']);
        return $rows;
    }

    /**
     * @param list<int> $societyIds
     * @return list<EventBudget>
     */
    public function findActiveForSocieties(array $societyIds): array
    {
        if ($societyIds === []) {
            return [];
        }
        /** @var list<EventBudget> $rows */
        $rows = $this->createQueryBuilder('b')
            ->join('b.societyAccount', 'a')
            ->where('a.society IN (:sids)')
            ->andWhere('b.status = :active')
            ->setParameter('sids', $societyIds)
            ->setParameter('active', 'active')
            ->getQuery()
            ->getResult();
        return $rows;
    }

    public function sumReservedCeilings(SocietyAccount $account, ?int $excludeBudgetId = null): string
    {
        $qb = $this->createQueryBuilder('b')
            ->select('COALESCE(SUM(b.ceilingAmount), 0)')
            ->where('b.societyAccount = :account')
            ->andWhere('b.status IN (:statuses)')
            ->setParameter('account', $account)
            ->setParameter('statuses', ['active', 'released']);
        if ($excludeBudgetId !== null) {
            $qb->andWhere('b.id != :excluded')->setParameter('excluded', $excludeBudgetId);
        }
        return MoneyMath::normalize($qb->getQuery()->getSingleScalarResult());
    }
}
