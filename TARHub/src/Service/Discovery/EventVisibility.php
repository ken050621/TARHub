<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

namespace App\Service\Discovery;

use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Exception\WebException;
use App\Repository\SocietyMembershipRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EventVisibility
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @param list<array<string, mixed>> $events @return list<array<string, mixed>> */
    public function filterSummaries(array $events, ?int $viewerId): array
    {
        if ($viewerId !== null && $this->em->find(User::class, $viewerId)?->isAdmin()) {
            return $events;
        }
        $societies = $viewerId === null ? [] : $this->memberships()->findApprovedSocietiesForUser($viewerId, false);
        $ids = array_map(static fn (Society $society): int => (int) $society->getId(), $societies);
        return array_values(array_filter($events, static fn (array $event): bool =>
            ($event['accessPolicy'] ?? '') === 'public' || in_array((int) ($event['societyId'] ?? 0), $ids, true)
        ));
    }

    public function requirePublished(int $eventId, ?int $viewerId): Event
    {
        $event = $this->em->find(Event::class, $eventId);
        if ($event === null || !$this->isVisible($event, $viewerId)) {
            throw WebException::notFound('Published event not found.');
        }
        return $event;
    }

    public function isVisible(Event $event, ?int $viewerId): bool
    {
        if ($event->getStatus() !== 'published' || $event->getSociety()->getStatus() !== 'approved') {
            return false;
        }
        if (!$event->isMembersOnly() || ($viewerId !== null && $this->em->find(User::class, $viewerId)?->isAdmin())) {
            return true;
        }
        if ($viewerId === null) {
            return false;
        }
        return $this->memberships()->findForUserAndSociety($viewerId, (int) $event->getSociety()->getId())?->getStatus() === 'active';
    }

    private function memberships(): SocietyMembershipRepository
    {
        return $this->em->getRepository(SocietyMembership::class);
    }
}
