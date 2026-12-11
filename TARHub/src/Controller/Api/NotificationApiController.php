<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2)
 */

namespace App\Controller\Api;

use App\DTO\Response\IfaResponseDTO;
use App\Entity\Auth\SocietyMembership;
use App\Exception\WebException;
use App\Router\Route;
use App\Service\Discovery\DiscoveryService;

/**
 * Module 2 Exposed REST API: POST /api/v1/notifications/dispatch
 * Supports targetType: USERS | EVENT_ATTENDEES | SOCIETY_MEMBERS.
 */
final readonly class NotificationApiController extends ApiController
{
    #[Route('POST', '/api/v1/notifications/dispatch', apiKey: true)]
    public function dispatch(): IfaResponseDTO
    {
        $body = $this->jsonBody();
        $reqId = $this->extractRequestId($body);

        $targetType = strtoupper((string) ($body['targetType'] ?? ''));
        $title = trim((string) ($body['title'] ?? ''));
        $message = trim((string) ($body['message'] ?? ''));
        if ($title === '' || $message === '') {
            return $this->fail('Title and message are required.', [], $reqId);
        }

        try {
            $userIds = $this->resolveRecipients($targetType, $body);
        } catch (WebException $e) {
            return $this->fail($e->getMessage(), [], $reqId);
        }
        if ($userIds === null) {
            return $this->fail('targetType must be USERS, EVENT_ATTENDEES, or SOCIETY_MEMBERS.', [], $reqId);
        }

        $dispatched = (new DiscoveryService($this->em, $this->apiClient))->dispatchNotifications($userIds, $title, $message);
        return $this->ok([
            'targetType'         => $targetType,
            'recipientCount'     => count(array_unique($userIds)),
            'observerDeliveries' => $dispatched,
        ], 'Notifications dispatched via Observer pattern.', $reqId);
    }

    /**
     * @param array<string, mixed> $body
     * @return list<int>|null
     */
    private function resolveRecipients(string $targetType, array $body): ?array
    {
        if ($targetType === 'USERS') {
            return array_map('intval', (array) ($body['userIds'] ?? []));
        }
        if ($targetType === 'EVENT_ATTENDEES') {
            $eventId = (int) ($body['eventId'] ?? 0);
            $resp = $this->apiClient->get("/api/v1/events/{$eventId}/attendees");
            if (($resp['status'] ?? null) !== 'S' || !is_array($resp['data']['userIds'] ?? null)) {
                throw WebException::conflict('Event attendees could not be verified.');
            }
            return array_map('intval', (array) ($resp['data']['userIds'] ?? []));
        }
        if ($targetType === 'SOCIETY_MEMBERS') {
            $socId = (int) ($body['societyId'] ?? 0);
            /** @var list<SocietyMembership> $rows */
            $rows = $this->em->getRepository(SocietyMembership::class)->findBy(['society' => $socId, 'status' => 'active']);
            return array_map(static fn (SocietyMembership $m): int => (int) $m->getUser()->getId(), $rows);
        }
        return null;
    }
}
