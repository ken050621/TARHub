<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Discovery\ChatMessage;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<ChatMessage>
 */
final class ChatMessageRepository extends EntityRepository
{
    /**
     * @return list<ChatMessage>
     */
    public function findLatestForSociety(int $societyId, int $limit, ?string $searchTerm = null): array
    {
        $query = $this->createQueryBuilder('m')
            ->where('IDENTITY(m.society) = :societyId')
            ->setParameter('societyId', $societyId)
            ->orderBy('m.id', 'DESC');

        $this->applySearchTerm($query, $searchTerm);
        return $query->setMaxResults($limit)->getQuery()->getResult();
    }

    /**
     * @return list<ChatMessage>
     */
    public function findBeforeForSociety(
        int $societyId,
        int $beforeId,
        int $limit,
        ?string $searchTerm = null,
    ): array
    {
        $query = $this->createQueryBuilder('m')
            ->where('IDENTITY(m.society) = :societyId')
            ->andWhere('m.id < :beforeId')
            ->setParameter('societyId', $societyId)
            ->setParameter('beforeId', $beforeId)
            ->orderBy('m.id', 'DESC');

        $this->applySearchTerm($query, $searchTerm);
        return $query->setMaxResults($limit)->getQuery()->getResult();
    }

    /**
     * @return list<ChatMessage>
     */
    public function findAfterForSociety(int $societyId, int $afterId, int $limit): array
    {
        return $this->createQueryBuilder('m')
            ->where('IDENTITY(m.society) = :societyId')
            ->andWhere('m.id > :afterId')
            ->setParameter('societyId', $societyId)
            ->setParameter('afterId', $afterId)
            ->orderBy('m.id', 'ASC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    private function applySearchTerm(
        \Doctrine\ORM\QueryBuilder $query,
        ?string $searchTerm,
    ): void {
        if ($searchTerm === null) {
            return;
        }

        $escapedTerm = str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $searchTerm);
        $query
            ->andWhere("m.body LIKE :searchTerm ESCAPE '!'")
            ->setParameter('searchTerm', '%' . $escapedTerm . '%');
    }
}
