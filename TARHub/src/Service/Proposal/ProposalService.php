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
use Doctrine\DBAL\LockMode;
use Doctrine\DBAL\TransactionIsolationLevel;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ProposalService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
    ) {
    }

    public function createAndPublish(CreateEventRequestDTO $dto, ?array $photo = null): Event
    {
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $dto->actorId);
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $dto->societyId);
        /** @var Venue|null $venue */
        $venue = $dto->mode === 'on-campus' && $dto->venueId !== null ? $this->em->find(Venue::class, $dto->venueId) : null;
        /** @var Category|null $category */
        $category = $this->em->find(Category::class, $dto->categoryId);

        if ($actor === null || $society === null || $category === null || ($dto->mode === 'on-campus' && $venue === null)) {
            throw WebException::notFound('Society, campus venue, or category not found.');
        }
        if ($society->getStatus() !== 'approved') {
            throw WebException::forbidden('Only Admin-approved societies can host events.');
        }
        (new SocietyService($this->em))->assertOrganizer($dto->actorId, $dto->societyId);

        if ($venue !== null && (!$venue->isActive() || $dto->capacity > $venue->getCapacity())) {
            throw WebException::unprocessable("Choose an active venue with room for {$dto->capacity} attendees.");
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

        $cover = \App\Security\CoverPhoto::store($photo);
        if ($cover !== null) {
            $event->setCoverUrl($cover);
        }
        $this->em->persist($event);
        $this->em->persist(new EventAuditLog($event, $actor, 'draft_created', 'Event draft saved in Society Portal.'));
        $this->em->flush();

        if ($dto->publishNow) {
            try {
                $this->publishEvent((int) $event->getId(), $dto->actorId, $dto->societyId);
            } catch (WebException $e) {
                throw WebException::conflict('Event saved as a draft. ' . $e->getMessage());
            }
        }

        return $event;
    }

    public function updateDraft(int $eventId, CreateEventRequestDTO $dto, ?array $photo = null): Event
    {
        [$event, $actor] = $this->findAuthorizedEvent($eventId, $dto->actorId, $dto->societyId);
        if ($event->getStatus() === 'cancelled') {
            throw WebException::conflict('Cancelled events cannot be edited.');
        }
        $wasPublished = $event->getStatus() === 'published';

        /** @var Venue|null $venue */
        $venue = $dto->mode === 'on-campus' && $dto->venueId !== null
            ? $this->em->find(Venue::class, $dto->venueId)
            : null;
        /** @var Category|null $category */
        $category = $this->em->find(Category::class, $dto->categoryId);
        if ($category === null || ($dto->mode === 'on-campus' && $venue === null)) {
            throw WebException::notFound('Campus venue or category not found.');
        }
        if ($venue !== null && (!$venue->isActive() || $dto->capacity > $venue->getCapacity())) {
            throw WebException::unprocessable("Choose an active venue with room for {$dto->capacity} attendees.");
        }

        $cover = \App\Security\CoverPhoto::store($photo);
        if ($cover !== null) {
            $event->setCoverUrl($cover);
        }
        $event->updateDraftDetails(
            $venue,
            $category,
            $dto->title,
            $dto->description,
            $dto->mode,
            $dto->accessPolicy,
            $dto->startTime,
            $dto->endTime,
            $dto->capacity,
            $dto->ticketPrice,
            $dto->requestedBudget,
        );
        $this->em->persist(new EventAuditLog(
            $event,
            $actor,
            $wasPublished ? 'event_updated' : 'draft_updated',
            $wasPublished ? 'Published event updated in Society Portal.' : 'Event draft updated in Society Portal.'
        ));
        $this->em->flush();

        if (!$wasPublished && $dto->publishNow) {
            try {
                $this->publishEvent($eventId, $dto->actorId, $dto->societyId);
            } catch (WebException $e) {
                throw WebException::conflict('Event changes were saved as a draft. ' . $e->getMessage());
            }
        }

        return $event;
    }

    public function publishEvent(int $eventId, int $actorId, int $societyId): Event
    {
        [$event, $actor] = $this->findAuthorizedEvent($eventId, $actorId, $societyId);
        if ($event->getStatus() === 'published') {
            return $event;
        }
        $this->assertDraft($event);

        $membership = $this->apiClient->get("/api/v1/societies/{$societyId}/membership-check", ['userId' => $actorId]);
        if (($membership['status'] ?? null) !== 'S') {
            throw WebException::conflict('Society membership verification is unavailable. Try again.');
        }
        if (empty($membership['data']['societyApproved']) || empty($membership['data']['isOrganizer'])) {
            throw WebException::forbidden('An approved society organizer must publish the event.');
        }

        $chain = new SocietyOwnershipHandler($this->em);
        $chain
            ->setNext(new VenueClashHandler($this->em))
            ->setNext(new FinancialClearanceHandler($this->apiClient));

        $ctx = new ProposalContext($event, $actorId, 'publish');
        $chain->handle($ctx);

        return $this->withCurrentReads(function () use ($event, $actor, $actorId, $societyId, $ctx): Event {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($event->getSociety());
            (new SocietyService($this->em))->assertOrganizer($actorId, $societyId);
            if ($event->getStatus() === 'published') {
                return $event;
            }
            $this->assertDraft($event);

            // Serialize bookings for the same venue, then check again under the lock.
            $venue = $event->getVenue();
            if ($event->getMode() === 'on-campus' && $venue !== null) {
                $this->em->refresh($venue, LockMode::PESSIMISTIC_WRITE);
            }
            $venueCheck = new VenueClashHandler($this->em);
            $venueCheck->setNext(new EventPublishHandler());
            $venueCheck->handle($ctx);

            if (MoneyMath::cmp($event->getRequestedBudget(), '0.00') > 0) {
                (new BudgetAllocationService($this->em))->allocateOrUpdateCeiling(
                    $societyId,
                    (int) $event->getId(),
                    $event->getRequestedBudget(),
                );
            }
            $this->em->persist(new EventAuditLog($event, $actor, 'published', "Published (Clearance: {$ctx->clearanceStatus})."));
            return $event;
        });
    }

    private function assertDraft(Event $event): void
    {
        if ($event->getStatus() !== 'draft') {
            throw WebException::conflict('Only draft events can be published.');
        }
    }

    public function cancelEvent(int $eventId, int $actorId, int $societyId, string $reason): Event
    {
        [$event, $actor] = $this->findAuthorizedEvent($eventId, $actorId, $societyId);
        $reason = trim($reason);
        $reason = $reason === '' ? 'Cancelled by society organizer.' : $reason;
        if (mb_strlen($reason, 'UTF-8') > 1000) {
            throw WebException::unprocessable('Enter a cancellation reason of 1,000 characters or fewer.');
        }

        return $this->withCurrentReads(function () use ($event, $actor, $actorId, $societyId, $eventId, $reason): Event {
            $this->em->refresh($event, LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($event->getSociety());
            (new SocietyService($this->em))->assertOrganizer($actorId, $societyId);
            if ($event->getStatus() === 'cancelled') {
                return $event;
            }
            if ($event->getStatus() !== 'published') {
                throw WebException::conflict('Only published events can be cancelled.');
            }

            $event->setStatus('cancelled');
            $this->em->persist(new EventAuditLog($event, $actor, 'cancelled', $reason));
            $release = $this->apiClient->post("/api/v1/treasury/events/{$eventId}/release-budget", ['reason' => $reason], shareTransaction: true);
            if (($release['status'] ?? null) !== 'S') {
                throw WebException::conflict('Budget release failed. The event is still published.');
            }

            $notice = $this->apiClient->post('/api/v1/notifications/dispatch', [
                'targetType' => 'EVENT_ATTENDEES',
                'eventId'    => $eventId,
                'title'      => 'Event Cancelled: ' . mb_substr($event->getTitle(), 0, 143, 'UTF-8'),
                'message'    => "This event has been cancelled. Reason: {$reason}",
            ], shareTransaction: true);
            if (($notice['status'] ?? null) !== 'S') {
                throw WebException::conflict('Attendee notification failed. The event is still published.');
            }
            return $event;
        });
    }

    /** @return array{Event, User} */
    private function findAuthorizedEvent(int $eventId, int $actorId, int $societyId): array
    {
        $event = $this->em->find(Event::class, $eventId);
        $actor = $this->em->find(User::class, $actorId);
        if ($event === null || $actor === null || $event->getSociety()->getId() !== $societyId) {
            throw WebException::notFound('Event not found.');
        }
        (new SocietyService($this->em))->assertOrganizer($actorId, $societyId);
        return [$event, $actor];
    }

    /** @param callable(): Event $operation */
    private function withCurrentReads(callable $operation): Event
    {
        $db = $this->em->getConnection();
        $previous = $db->getTransactionIsolation();
        $db->setTransactionIsolation(TransactionIsolationLevel::READ_COMMITTED);
        try {
            return $this->em->wrapInTransaction($operation);
        } finally {
            $db->setTransactionIsolation($previous);
        }
    }
}
