<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Proposal\Event;
use App\Entity\Ticketing\Registration;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<Registration>
 */
final class RegistrationRepository extends EntityRepository
{
    public function countConfirmedForEvent(Event $event): int
    {
        return $this->count(['event' => $event, 'status' => 'confirmed']);
    }

    public function countActiveForEvent(Event $event): int
    {
        return (int) $this->createQueryBuilder('r')
            ->select('COUNT(r.id)')
            ->where('r.event = :event')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('event', $event)
            ->setParameter('statuses', ['confirmed', 'pending_payment'])
            ->getQuery()
            ->getSingleScalarResult();
    }

    public function findNextWaitlisted(Event $event): ?Registration
    {
        return $this->findOneBy(['event' => $event, 'status' => 'waitlisted'], ['createdAt' => 'ASC']);
    }

    /** @return list<Registration> */
    public function findByUser(int $userId): array
    {
        /** @var list<Registration> $rows */
        $rows = $this->findBy(['user' => $userId], ['createdAt' => 'DESC']);
        return $rows;
    }

    /** @return list<Registration> */
    public function findPaidEligibleForSociety(int $societyId): array
    {
        /** @var list<Registration> $rows */
        $rows = $this->createQueryBuilder('r')
            ->join('r.event', 'e')
            ->where('e.society = :sid')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('sid', $societyId)
            ->setParameter('statuses', ['confirmed', 'forfeited'])
            ->getQuery()
            ->getResult();
        return $rows;
    }
}
