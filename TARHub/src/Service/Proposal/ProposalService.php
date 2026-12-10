<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3)
 */

namespace App\Service\Proposal;

use App\Core\InternalApiClient;
use App\DTO\Request\CreateEventRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\EventAuditLog;
use App\Entity\Proposal\Venue;
use App\Exception\WebException;
use App\Pattern\Chain\EventPublishHandler;
use App\Pattern\Chain\FinancialClearanceHandler;
use App\Pattern\Chain\ProposalContext;
use App\Pattern\Chain\SocietyOwnershipHandler;
use App\Pattern\Chain\VenueClashHandler;
use App\Service\Auth\SocietyService;
use App\Service\Treasury\BudgetAllocationService;
use App\Utils\MoneyMath;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ProposalService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
    ) {
    }

    public function createAndPublish(CreateEventRequestDTO $dto): Event
    {
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $dto->actorId);
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $dto->societyId);
        /** @var Venue|null $venue */
        $venue = $this->em->find(Venue::class, $dto->venueId);
        /** @var Category|null $category */
        $category = $this->em->find(Category::class, $dto->categoryId);

        if ($actor === null || $society === null || $venue === null || $category === null) {
            throw WebException::notFound('Society, campus venue, or category not found.');
        }
        if ($society->getStatus() !== 'approved') {
            throw WebException::forbidden('Only Admin-approved societies can host events.');
        }
        (new SocietyService($this->em))->assertOrganizer($dto->actorId, $dto->societyId);

        if ($dto->capacity > $venue->getCapacity()) {
            throw WebException::unprocessable("Capacity exceeds venue limit ({$venue->getCapacity()}).");
        }

        $event = new Event(
            $society,
            $venue,
            $category,
            $actor,
            $dto->title,
            $dto->description,
            $dto->mode,
            $dto->accessPolicy,
            $dto->startTime,
            $dto->endTime,
            $dto->capacity,
            $dto->ticketPrice,
            $dto->requestedBudget
        );

        $this->em->persist($event);
        $this->em->flush();

        if ($dto->publishNow) {
            $this->publishEvent((int) $event->getId(), $dto->actorId);
        } else {
            $this->em->persist(new EventAuditLog($event, $actor, 'draft_created', 'Event draft saved in Society Portal.'));
            $this->em->flush();
        }

        return $event;
    }

    public function publishEvent(int $eventId, int $actorId): Event
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($event === null || $actor === null) {
            throw WebException::notFound('Event not found.');
        }

        $chain = new SocietyOwnershipHandler($this->em);
        $chain
            ->setNext(new VenueClashHandler($this->em))
            ->setNext(new FinancialClearanceHandler($this->apiClient))
            ->setNext(new EventPublishHandler());

        $ctx = new ProposalContext($event, $actorId, 'publish');
        $chain->handle($ctx);

        $this->em->persist(new EventAuditLog($event, $actor, 'published', "Published (Clearance: {$ctx->clearanceStatus})."));
        $this->em->flush();

        if (MoneyMath::cmp($event->getRequestedBudget(), '0.00') > 0) {
            (new BudgetAllocationService($this->em))->allocateOrUpdateCeiling(
                (int) $event->getSociety()->getId(),
                (int) $event->getId(),
                $event->getRequestedBudget()
            );
        }

        return $event;
    }

    public function cancelEvent(int $eventId, int $actorId, string $reason): Event
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($event === null || $actor === null) {
            throw WebException::notFound('Event not found.');
        }
        if (!$actor->isAdmin()) {
            (new SocietyService($this->em))->assertOrganizer($actorId, (int) $event->getSociety()->getId());
        }

        $event->setStatus('cancelled');
        $this->em->persist(new EventAuditLog($event, $actor, 'cancelled', $reason));
        $this->em->flush();

        $this->apiClient->post('/api/v1/notifications/dispatch', [
            'targetType' => 'EVENT_ATTENDEES',
            'eventId'    => $eventId,
            'title'      => 'Event Cancelled: ' . $event->getTitle(),
            'message'    => "This event has been cancelled. Reason: {$reason}",
        ]);
        $this->apiClient->post("/api/v1/treasury/events/{$eventId}/release-budget", ['reason' => $reason]);

        return $event;
    }
}
