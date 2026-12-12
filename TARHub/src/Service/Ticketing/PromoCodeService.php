<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 - Promo Code Management Service)
 */

namespace App\Service\Ticketing;

use App\Core\Clock;
use App\DTO\Request\CreatePromoCodeRequestDTO;
use App\DTO\Response\PromoCodeResponseDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use App\Exception\WebException;
use App\Pattern\Strategy\PromoCodePricingStrategy;
use App\Pattern\Strategy\TicketPricingResolver;
use App\Repository\EventRepository;
use App\Repository\PromoCodeRepository;
use App\Service\Auth\SocietyService;
use Doctrine\ORM\EntityManagerInterface;

final readonly class PromoCodeService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /**
     * @return array{
     *   event: Event,
     *   society: Society,
     *   publishedEvents: list<Event>,
     *   promos: list<PromoCode>,
     *   promoItems: list<PromoCodeResponseDTO>,
     *   summary: array<string, mixed>
     * }
     */
    public function getForOrganizer(int $actorId, int $eventId): array
    {
        [$event] = $this->authorizedEvent($actorId, $eventId);
        $society = $event->getSociety();

        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $publishedEvents = array_values(array_filter(
            $eventRepo->findBySociety($society),
            static fn (Event $ev): bool => $ev->getStatus() === 'published'
        ));

        $built = $this->buildEventPromoView($event);

        return [
            'event'           => $event,
            'society'         => $society,
            'publishedEvents' => $publishedEvents,
            'promos'          => $built['promos'],
            'promoItems'      => $built['promoItems'],
            'summary'         => $built['summary'],
        ];
    }

    /**
     * @return array{eventId: int, eventTitle: string, summary: array<string, mixed>, promos: list<array<string, mixed>>}|null
     */
    public function getApiSummaryForEvent(int $eventId): ?array
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        if ($event === null) {
            return null;
        }

        $built = $this->buildEventPromoView($event);
        return [
            'eventId'    => (int) $event->getId(),
            'eventTitle' => $event->getTitle(),
            'summary'    => $built['summary'],
            'promos'     => array_map(
                static fn (PromoCodeResponseDTO $dto): array => $dto->toArray(),
                $built['promoItems']
            ),
        ];
    }

    public function create(CreatePromoCodeRequestDTO $dto): PromoCode
    {
        [$event] = $this->authorizedEvent($dto->actorId, $dto->eventId);
        $existing = $this->em->getRepository(PromoCode::class)->findOneBy([
            'event' => $event,
            'code'  => $dto->code,
        ]);
        if ($existing !== null) {
            throw WebException::conflict('That promo code already exists for this event.');
        }

        $promo = new PromoCode($event, $dto->code, $dto->discountPercent, $dto->maxUses, $dto->expiresAt);
        $this->em->persist($promo);
        $this->em->flush();
        return $promo;
    }

    public function delete(int $actorId, int $promoId, ?int $expectedEventId = null): void
    {
        /** @var PromoCode|null $promo */
        $promo = $this->em->find(PromoCode::class, $promoId);
        if ($promo === null) {
            throw WebException::notFound('Promo code not found.');
        }
        if ($expectedEventId !== null && (int) $promo->getEvent()->getId() !== $expectedEventId) {
            throw WebException::notFound('Promo code not found.');
        }

        (new SocietyService($this->em))->assertOrganizer($actorId, (int) $promo->getEvent()->getSociety()->getId());
        if (!$promo->isDeletable()) {
            throw WebException::conflict('A redeemed or active promo code cannot be deleted.');
        }

        $this->em->remove($promo);
        $this->em->flush();
    }

    /**
     * @return array{promos: list<PromoCode>, promoItems: list<PromoCodeResponseDTO>, summary: array<string, mixed>}
     */
    private function buildEventPromoView(Event $event): array
    {
        $now = Clock::now();
        /** @var PromoCodeRepository $repo */
        $repo = $this->em->getRepository(PromoCode::class);
        $promos = $repo->findByEvent($event);

        $baseStrategy = TicketPricingResolver::resolve($event, null);
        $effectiveBase = $baseStrategy->calculate($event, null);
        $promoStrategy = new PromoCodePricingStrategy();
        $earlyBirdActive = $baseStrategy->getName() === 'early_bird';

        $promoItems = [];
        $counts = ['active' => 0, 'exhausted' => 0, 'expired' => 0];
        $totalUsed = 0;
        $totalReserved = 0;
        $totalMaxUses = 0;

        foreach ($promos as $promo) {
            $dto = PromoCodeResponseDTO::fromEntity($promo, $event, $promoStrategy, $now, $effectiveBase);
            $promoItems[] = $dto;
            $counts[$dto->status] = ($counts[$dto->status] ?? 0) + 1;
            $totalUsed += $dto->usedCount;
            $totalReserved += $dto->reservedCount;
            $totalMaxUses += $dto->maxUses;
        }

        $defaultExpiryDt = $now->modify('+7 days');
        if ($event->getStartTime() > $now->modify('+1 hour') && $event->getStartTime() < $defaultExpiryDt) {
            $defaultExpiryDt = $event->getStartTime();
        }
        $samplePromo = new PromoCode($event, 'PREVIEW20', 20, 1, $defaultExpiryDt);
        $sampleDto = PromoCodeResponseDTO::fromEntity($samplePromo, $event, $promoStrategy, $now, $effectiveBase);

        $summary = [
            'isPaidEvent'        => $event->isPaid(),
            'regularPrice'       => $event->getTicketPrice(),
            'effectiveBasePrice' => $effectiveBase,
            'earlyBirdActive'    => $earlyBirdActive,
            'earlyBirdPrice'     => $event->getEarlyBirdPrice(),
            'earlyBirdUntil'     => $event->getEarlyBirdUntil()?->format('d M Y · H:i'),
            'nowIso'             => $now->format('Y-m-d\TH:i'),
            'minExpiryIso'       => $now->modify('+5 minutes')->format('Y-m-d\TH:i'),
            'defaultExpiryIso'   => $defaultExpiryDt->format('Y-m-d\TH:i'),
            'eventStartIso'      => $event->getStartTime() > $now->modify('+5 minutes')
                ? $event->getStartTime()->format('Y-m-d\TH:i')
                : '',
            'previewDiscounted'  => $sampleDto->discountedPrice,
            'previewSavings'     => $sampleDto->savingsAmount,
            'totalCount'         => count($promoItems),
            'activeCount'        => $counts['active'],
            'exhaustedCount'     => $counts['exhausted'],
            'expiredCount'       => $counts['expired'],
            'totalUsed'          => $totalUsed,
            'totalReserved'      => $totalReserved,
            'totalMaxUses'       => $totalMaxUses,
        ];

        return [
            'promos'     => $promos,
            'promoItems' => $promoItems,
            'summary'    => $summary,
        ];
    }

    /** @return array{0: Event, 1: User} */
    private function authorizedEvent(int $actorId, int $eventId): array
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($event === null || $actor === null) {
            throw WebException::notFound('Event not found.');
        }
        (new SocietyService($this->em))->assertOrganizer($actorId, (int) $event->getSociety()->getId());
        return [$event, $actor];
    }
}
