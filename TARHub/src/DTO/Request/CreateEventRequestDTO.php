<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;
use App\Utils\MoneyMath;
use DateTimeImmutable;

final readonly class CreateEventRequestDTO
{
    public function __construct(
        public int $actorId,
        public int $societyId,
        public int $venueId,
        public int $categoryId,
        public string $title,
        public string $description,
        public string $mode,
        public string $accessPolicy,
        public DateTimeImmutable $startTime,
        public DateTimeImmutable $endTime,
        public int $capacity,
        public string $ticketPrice,
        public string $requestedBudget,
        public bool $publishNow,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $actorId, int $societyId): self
    {
        $title = trim((string) ($post['title'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        if ($title === '' || $description === '') {
            throw WebException::unprocessable('Event title and description are required.');
        }

        $start = new DateTimeImmutable((string) ($post['start_time'] ?? ''));
        $end = new DateTimeImmutable((string) ($post['end_time'] ?? ''));
        if ($end <= $start) {
            throw WebException::unprocessable('End time must be after start time.');
        }

        return new self(
            $actorId,
            $societyId,
            (int) ($post['venue_id'] ?? 0),
            (int) ($post['category_id'] ?? 0),
            $title,
            $description,
            trim((string) ($post['mode'] ?? 'on-campus')),
            trim((string) ($post['access_policy'] ?? 'public')),
            $start,
            $end,
            max(1, (int) ($post['capacity'] ?? 50)),
            MoneyMath::normalize($post['ticket_price'] ?? '0.00'),
            MoneyMath::normalize($post['requested_budget'] ?? '0.00'),
            ((string) ($post['submit_mode'] ?? 'publish')) === 'publish',
        );
    }
}
