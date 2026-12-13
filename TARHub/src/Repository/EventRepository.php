<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Auth\Society;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use DateTimeImmutable;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<Event>
 */
final class EventRepository extends EntityRepository
{
    /** @return list<Event> */
    public function findPublishedOrdered(): array
    {
        return $this->createQueryBuilder('event')
            ->join('event.society', 'society')
            ->where('event.status = :published')
            ->andWhere('society.status = :approved')
            ->setParameter('published', 'published')
            ->setParameter('approved', 'approved')
            ->orderBy('event.startTime', 'ASC')
            ->getQuery()->getResult();
    }

    /** @return list<Event> */
    public function findBySociety(Society $society, ?string $status = null): array
    {
        $criteria = ['society' => $society];
        if ($status !== null) {
            $criteria['status'] = $status;
        }
        /** @var list<Event> $rows */
        $rows = $this->findBy($criteria, ['startTime' => 'DESC']);
        return $rows;
    }

    /** @return list<Event> */
    public function findUpcomingVisibleBySociety(Society $society, DateTimeImmutable $now, bool $includeMembersOnly, bool $past = false): array
    {
        $query = $this->createQueryBuilder('e')
            ->where('e.society = :society')
            ->andWhere('e.status = :published')
            ->andWhere($past ? 'e.startTime < :now' : 'e.startTime >= :now')
            ->setParameter('society', $society)
            ->setParameter('published', 'published')
            ->setParameter('now', $now)
            ->orderBy('e.startTime', $past ? 'DESC' : 'ASC');
        if (!$includeMembersOnly) {
            $query->andWhere('e.accessPolicy = :access')->setParameter('access', 'public');
        }
        return $query->getQuery()->getResult();
    }

    public function hasVenueClash(Venue $venue, DateTimeImmutable $start, DateTimeImmutable $end, ?int $excludeEventId = null): bool
    {
        $qb = $this->createQueryBuilder('e')
            ->select('COUNT(e.id)')
            ->where('e.venue = :venue')
            ->andWhere('e.status = :published')
            ->andWhere("e.mode = 'on-campus'")
            ->andWhere('e.startTime < :endTime')
            ->andWhere('e.endTime > :startTime')
            ->setParameter('venue', $venue)
            ->setParameter('published', 'published')
            ->setParameter('startTime', $start)
            ->setParameter('endTime', $end);

        if ($excludeEventId !== null) {
            $qb->andWhere('e.id != :selfId')->setParameter('selfId', $excludeEventId);
        }

        return (int) $qb->getQuery()->getSingleScalarResult() > 0;
    }
}
