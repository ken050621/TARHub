<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\SocietyAccount;
use App\Utils\MoneyMath;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<ExpenseClaim>
 */
final class ExpenseClaimRepository extends EntityRepository
{
    public function findForUpdate(int $claimId): ?ExpenseClaim
    {
        return $this->getEntityManager()->find(ExpenseClaim::class, $claimId, LockMode::PESSIMISTIC_WRITE);
    }

    /** @return list<ExpenseClaim> */
    public function findByAccount(SocietyAccount $account, ?string $status = null, bool $excludeRejected = false): array
    {
        $qb = $this->createQueryBuilder('c')
            ->join('c.eventBudget', 'b')
            ->where('b.societyAccount = :acc')
            ->setParameter('acc', $account)
            ->orderBy('c.createdAt', 'DESC');

        if ($status !== null) {
            $qb->andWhere('c.status = :st')->setParameter('st', $status);
        } elseif ($excludeRejected) {
            $qb->andWhere('c.status != :rej')->setParameter('rej', 'rejected');
        }

        /** @var list<ExpenseClaim> $rows */
        $rows = $qb->getQuery()->getResult();
        return $rows;
    }

    /** @return list<ExpenseClaim> */
    public function findByClaimant(int $userId): array
    {
        /** @var list<ExpenseClaim> $rows */
        $rows = $this->findBy(['claimant' => $userId], ['createdAt' => 'DESC']);
        return $rows;
    }

    public function sumCommittedForBudget(EventBudget $budget): string
    {
        $total = $this->createQueryBuilder('c')
            ->select('COALESCE(SUM(c.amount), 0)')
            ->where('c.eventBudget = :budget')
            ->andWhere('c.status IN (:statuses)')
            ->setParameter('budget', $budget)
            ->setParameter('statuses', ['approved', 'reimbursed'])
            ->getQuery()->getSingleScalarResult();
        return MoneyMath::normalize($total);
    }

    public function sumNonRejectedForBudget(EventBudget $budget, ?int $excludeClaimId = null): string
    {
        $qb = $this->createQueryBuilder('c')
            ->select('COALESCE(SUM(c.amount), 0)')
            ->where('c.eventBudget = :budget')
            ->andWhere('c.status != :rejected')
            ->setParameter('budget', $budget)
            ->setParameter('rejected', 'rejected');
        if ($excludeClaimId !== null) {
            $qb->andWhere('c.id != :excluded')->setParameter('excluded', $excludeClaimId);
        }
        return MoneyMath::normalize($qb->getQuery()->getSingleScalarResult());
    }
}
