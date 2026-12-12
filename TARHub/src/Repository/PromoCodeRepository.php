<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Promo Code Repository) */

namespace App\Repository;

use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityRepository;

/** @extends EntityRepository<PromoCode> */
final class PromoCodeRepository extends EntityRepository
{
    public function findForUpdate(Event $event, string $code): ?PromoCode
    {
        /** @var PromoCode|null $promo */
        $promo = $this->findOneBy(['event' => $event, 'code' => $code]);
        if ($promo !== null) {
            $this->getEntityManager()->lock($promo, LockMode::PESSIMISTIC_WRITE);
        }
        return $promo;
    }

    public function hasSuccessfulUse(Event $event, User $user, string $code): bool
    {
        $count = $this->getEntityManager()->createQueryBuilder()
            ->select('COUNT(r.id)')
            ->from('App\\Entity\\Ticketing\\Registration', 'r')
            ->where('r.event = :event')
            ->andWhere('r.user = :user')
            ->andWhere('r.promoCode = :code')
            ->andWhere('r.status IN (:statuses)')
            ->setParameter('event', $event)
            ->setParameter('user', $user)
            ->setParameter('code', $code)
            ->setParameter('statuses', ['confirmed', 'forfeited'])
            ->getQuery()
            ->getSingleScalarResult();
        return (int) $count > 0;
    }

    /** @return list<PromoCode> */
    public function findByEvent(Event $event): array
    {
        /** @var list<PromoCode> $rows */
        $rows = $this->findBy(['event' => $event], ['expiresAt' => 'ASC', 'code' => 'ASC']);
        return $rows;
    }
}
