<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Promo Code Management Service) */

namespace App\Service\Ticketing;

use App\DTO\Request\CreatePromoCodeRequestDTO;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use App\Exception\WebException;
use App\Service\Auth\SocietyService;
use Doctrine\ORM\EntityManagerInterface;

final readonly class PromoCodeService
{
    public function __construct(private EntityManagerInterface $em) {}

    /** @return array{event: Event, promos: list<PromoCode>} */
    public function getForOrganizer(int $actorId, int $eventId): array
    {
        [$event] = $this->authorizedEvent($actorId, $eventId);
        /** @var list<PromoCode> $promos */
        $promos = $this->em->getRepository(PromoCode::class)->findByEvent($event);
        return ['event' => $event, 'promos' => $promos];
    }

    public function create(CreatePromoCodeRequestDTO $dto): PromoCode
    {
        [$event] = $this->authorizedEvent($dto->actorId, $dto->eventId);
        $existing = $this->em->getRepository(PromoCode::class)->findOneBy(['event' => $event, 'code' => $dto->code]);
        if ($existing !== null) throw WebException::conflict('That promo code already exists for this event.');
        $promo = new PromoCode($event, $dto->code, $dto->discountPercent, $dto->maxUses, $dto->expiresAt);
        $this->em->persist($promo);
        $this->em->flush();
        return $promo;
    }

    public function delete(int $actorId, int $promoId): void
    {
        /** @var PromoCode|null $promo */
        $promo = $this->em->find(PromoCode::class, $promoId);
        if ($promo === null) throw WebException::notFound('Promo code not found.');
        (new SocietyService($this->em))->assertOrganizer($actorId, (int) $promo->getEvent()->getSociety()->getId());
        if ($promo->getUsedCount() > 0 || $promo->getReservedCount() > 0) {
            throw WebException::conflict('A redeemed or active promo code cannot be deleted.');
        }
        $this->em->remove($promo);
        $this->em->flush();
    }

    /** @return array{0: Event, 1: User} */
    private function authorizedEvent(int $actorId, int $eventId): array
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($event === null || $actor === null) throw WebException::notFound('Event not found.');
        (new SocietyService($this->em))->assertOrganizer($actorId, (int) $event->getSociety()->getId());
        return [$event, $actor];
    }
}
