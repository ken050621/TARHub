<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Auth\Society;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<Society>
 */
final class SocietyRepository extends EntityRepository
{
    public function findBySlug(string $slug): ?Society
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    /** @return list<Society> */
    public function findApprovedOrdered(): array
    {
        /** @var list<Society> $rows */
        $rows = $this->findBy(['status' => 'approved'], ['name' => 'ASC']);
        return $rows;
    }

    /** @return list<Society> */
    public function findByOwner(int $ownerId): array
    {
        /** @var list<Society> $rows */
        $rows = $this->findBy(['owner' => $ownerId], ['createdAt' => 'DESC']);
        return $rows;
    }

    /** @return list<Society> */
    public function findPendingDraftsByOwner(int $ownerId): array
    {
        /** @var list<Society> $rows */
        $rows = $this->createQueryBuilder('s')
            ->where('s.owner = :owner')
            ->andWhere('s.status IN (:statuses)')
            ->setParameter('owner', $ownerId)
            ->setParameter('statuses', ['draft', 'pending_approval'])
            ->orderBy('s.createdAt', 'DESC')
            ->getQuery()
            ->getResult();
        return $rows;
    }
}
