<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Chain of Responsibility)
 */

namespace App\Pattern\Chain;

use App\Entity\Proposal\Event;
use App\Exception\WebException;
use App\Repository\EventRepository;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Handler 2: Detects real-time campus venue & time-slot overlaps via EventRepository.
 */
final class VenueClashHandler extends AbstractProposalHandler
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    protected function process(ProposalContext $context): void
    {
        $event = $context->event;
        if ($event->getMode() === 'online') {
            return;
        }

        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        if ($eventRepo->hasVenueClash($event->getVenue(), $event->getStartTime(), $event->getEndTime(), $event->getId())) {
            throw WebException::conflict('Venue clash detected: another published event is booked at this venue and time.');
        }
    }
}
