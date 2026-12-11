<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<SocietyMembership>
 */
final class SocietyMembershipRepository extends EntityRepository
{
    public function findForUserAndSociety(int $userId, int $societyId): ?SocietyMembership
    {
        return $this->findOneBy(['user' => $userId, 'society' => $societyId]);
    }

    public function findActiveForUserAndSociety(int $userId, int $societyId): ?SocietyMembership
    {
        return $this->findOneBy(['user' => $userId, 'society' => $societyId, 'status' => 'active']);
    }

    /** @return list<SocietyMembership> */
    public function findByUser(int $userId): array
    {
        /** @var list<SocietyMembership> $rows */
        $rows = $this->findBy(['user' => $userId], ['joinedAt' => 'DESC']);
        return $rows;
    }

    /** @return list<SocietyMembership> */
    public function findActiveBySociety(Society $society): array
    {
        /** @var list<SocietyMembership> $rows */
        $rows = $this->findBy(['society' => $society, 'status' => 'active'], ['joinedAt' => 'ASC']);
        return $rows;
    }

    /** @return list<Society> */
    public function findApprovedSocietiesForUser(int $userId, bool $organizersOnly = false): array
    {
        /** @var list<SocietyMembership> $rows */
        $rows = $this->findBy(['user' => $userId, 'status' => 'active'], ['joinedAt' => 'ASC']);
        $out = [];
        foreach ($rows as $m) {
            if ($m->getSociety()->getStatus() !== 'approved') {
                continue;
            }
            if ($organizersOnly && !$m->isOrganizer()) {
                continue;
            }
            $out[] = $m->getSociety();
        }
        return $out;
    }
}
