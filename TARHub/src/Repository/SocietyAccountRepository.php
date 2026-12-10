<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Treasury\SocietyAccount;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<SocietyAccount>
 */
final class SocietyAccountRepository extends EntityRepository
{
    public function findActiveForSociety(int $societyId, string $term = '2026-S2'): ?SocietyAccount
    {
        return $this->findOneBy(['society' => $societyId, 'academicTerm' => $term]);
    }

    public function findForUpdate(int $accountId): ?SocietyAccount
    {
        return $this->getEntityManager()->find(SocietyAccount::class, $accountId, LockMode::PESSIMISTIC_WRITE);
    }
}
