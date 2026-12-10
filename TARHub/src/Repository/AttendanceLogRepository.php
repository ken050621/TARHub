<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Proposal\Event;
use App\Entity\Ticketing\AttendanceLog;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<AttendanceLog>
 */
final class AttendanceLogRepository extends EntityRepository
{
    /** @return list<AttendanceLog> */
    public function findByEvent(Event $event, string $direction = 'DESC'): array
    {
        /** @var list<AttendanceLog> $rows */
        $rows = $this->createQueryBuilder('a')
            ->join('a.ticket', 't')
            ->join('t.registration', 'r')
            ->where('r.event = :event')
            ->setParameter('event', $event)
            ->orderBy('a.checkedInAt', $direction === 'ASC' ? 'ASC' : 'DESC')
            ->getQuery()
            ->getResult();
        return $rows;
    }

    public function findOneByUserAndEvent(int $userId, int $eventId): ?AttendanceLog
    {
        /** @var AttendanceLog|null $log */
        $log = $this->createQueryBuilder('a')
            ->join('a.ticket', 't')
            ->join('t.registration', 'r')
            ->where('r.user = :uid')
            ->andWhere('r.event = :eid')
            ->setParameter('uid', $userId)
            ->setParameter('eid', $eventId)
            ->setMaxResults(1)
            ->getQuery()
            ->getOneOrNullResult();
        return $log;
    }

    /** @return list<AttendanceLog> */
    public function findHistoryByUser(int $userId): array
    {
        /** @var list<AttendanceLog> $rows */
        $rows = $this->createQueryBuilder('a')
            ->join('a.ticket', 't')
            ->join('t.registration', 'r')
            ->where('r.user = :uid')
            ->setParameter('uid', $userId)
            ->orderBy('a.checkedInAt', 'DESC')
            ->getQuery()
            ->getResult();
        return $rows;
    }
}
