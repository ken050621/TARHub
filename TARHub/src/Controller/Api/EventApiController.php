<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3)
 */

namespace App\Controller\Api;

use App\DTO\Response\EventSummaryResponseDTO;
use App\DTO\Response\IfaResponseDTO;
use App\Entity\Proposal\Event;
use App\Repository\EventRepository;
use App\Router\Route;

/**
 * Module 3 Exposed REST APIs (IFA Compliant):
 * - GET /api/v1/events/published
 * - GET /api/v1/events/{eventId}/policy
 */
final readonly class EventApiController extends ApiController
{
    #[Route('GET', '/api/v1/events/published', apiKey: true)]
    public function published(): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $events = $eventRepo->findPublishedOrdered();

        $payload = array_map(
            static fn (Event $e): array => EventSummaryResponseDTO::fromEntity($e)->toArray(),
            $events
        );

        return $this->ok(['events' => $payload], 'Published events retrieved.', $reqId);
    }

    #[Route('GET', '/api/v1/events/{eventId}/policy', apiKey: true)]
    public function policy(string $eventId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        /** @var Event|null $e */
        $e = $this->em->find(Event::class, (int) $eventId);
        if ($e === null) {
            return $this->fail('Event not found.', [], $reqId);
        }

        return $this->ok(EventSummaryResponseDTO::fromEntity($e)->toArray(), 'Event policy retrieved.', $reqId);
    }
}
