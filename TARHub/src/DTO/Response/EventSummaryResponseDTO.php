<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Response DTO)
 */

namespace App\DTO\Response;

use App\Entity\Proposal\Event;

final readonly class EventSummaryResponseDTO
{
    public function __construct(
        public int $id,
        public string $title,
        public string $description,
        public string $category,
        public string $mode,
        public string $accessPolicy,
        public int $societyId,
        public string $societyName,
        public string $venueName,
        public string $venueBuilding,
        public string $venueLocation,
        public string $startTime,
        public string $endTime,
        public int $capacity,
        public string $ticketPrice,
        public string $requestedBudget,
        public string $status,
        public bool $isFeatured,
        public ?string $coverUrl = null,
    ) {
    }

    public static function fromEntity(Event $e): self
    {
        return new self(
            (int) $e->getId(),
            $e->getTitle(),
            $e->getDescription(),
            $e->getCategory()->getName(),
            $e->getMode(),
            $e->getAccessPolicy(),
            (int) $e->getSociety()->getId(),
            $e->getSociety()->getName(),
            $e->getVenueName(),
            $e->getMode() === 'online' ? '' : ($e->getVenue()?->getBuilding() ?? ''),
            $e->getMode() === 'online' ? 'Online' : ($e->getVenue()?->getLocation() ?? ''),
            $e->getStartTime()->format('Y-m-d H:i'),
            $e->getEndTime()->format('Y-m-d H:i'),
            $e->getCapacity(),
            $e->getTicketPrice(),
            $e->getRequestedBudget(),
            $e->getStatus(),
            $e->isFeatured(),
            $e->getCoverUrl(),
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
