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

    public function sumActiveCeilings(SocietyAccount $account, ?int $excludeBudgetId = null): string
    {
        /** @var list<EventBudget> $rows */
        $rows = $this->findBy(['societyAccount' => $account, 'status' => 'active']);
        $total = '0.00';
        foreach ($rows as $b) {
            if ($excludeBudgetId !== null && $b->getId() === $excludeBudgetId) {
                continue;
            }
            $total = MoneyMath::add($total, $b->getCeilingAmount());
        }
        return $total;
    }
}
