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
        /** @var list<ExpenseClaim> $rows */
        $rows = $this->findBy(['eventBudget' => $budget]);
        $total = '0.00';
        foreach ($rows as $c) {
            if (in_array($c->getStatus(), ['approved', 'reimbursed'], true)) {
                $total = MoneyMath::add($total, $c->getAmount());
            }
        }
        return $total;
    }
}
