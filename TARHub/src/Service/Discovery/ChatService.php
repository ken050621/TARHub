<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Society Group Chat & BOLA Guard)
 */

namespace App\Service\Discovery;

use App\Core\InternalApiClient;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\ChatMessage;
use App\Exception\WebException;
use App\Repository\ChatMessageRepository;
use App\Repository\SocietyMembershipRepository;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ChatService
{
    private const MESSAGE_PAGE_SIZE = 50;

    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
    ) {
    }

    /**
     * Returns only approved societies where user is an active member, Co-Organizer, or Owner.
     *
     * @return list<Society>
     */
    public function getAccessibleSocieties(int $userId): array
    {
        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        return $memRepo->findApprovedSocietiesForUser($userId, false);
    }

    /**
     * Module 2 Threat 2 Mitigation (BOLA Guard):
     * Verifies active membership or organizer status via Module 1 API before reading/writing chat.
     */
    public function assertRoomAccess(int $userId, int $societyId): void
    {
        $society = $this->em->find(Society::class, $societyId);
        if ($society?->getStatus() !== 'approved') {
            throw WebException::forbidden('Only approved societies have a community room.');
        }
        if ($this->em->find(User::class, $userId)?->isAdmin()) {
            return;
        }
        $resp = $this->apiClient->get("/api/v1/societies/{$societyId}/membership-check", ['userId' => $userId]);
        $allowed = ($resp['status'] ?? 'E') === 'S'
            && ($resp['data']['societyApproved'] ?? false) === true
            && ($resp['data']['isActiveMember'] ?? false) === true;

        if (!$allowed) {
            throw WebException::forbidden('Access denied: only approved society members and organizers can access this group chat.');
        }
    }

    /**
     * @return array{messages: list<ChatMessage>, hasOlder: bool, beforeId: ?int}
     */
    public function getRoomMessagePage(
        int $userId,
        int $societyId,
        ?int $beforeId = null,
        ?string $searchTerm = null,
    ): array
    {
        $this->assertRoomAccess($userId, $societyId);
        if ($beforeId !== null && $beforeId <= 0) {
            throw WebException::badRequest('Message history cursor must be a positive ID.');
        }
        if ($searchTerm !== null && (
            $searchTerm === ''
            || !mb_check_encoding($searchTerm, 'UTF-8')
            || mb_strlen($searchTerm, 'UTF-8') > 100
        )) {
            throw WebException::badRequest('Search must be 1 to 100 characters.');
        }

        /** @var ChatMessageRepository $chatRepo */
        $chatRepo = $this->em->getRepository(ChatMessage::class);
        $rows = $beforeId === null
            ? $chatRepo->findLatestForSociety($societyId, self::MESSAGE_PAGE_SIZE + 1, $searchTerm)
            : $chatRepo->findBeforeForSociety($societyId, $beforeId, self::MESSAGE_PAGE_SIZE + 1, $searchTerm);
        $hasOlder = count($rows) > self::MESSAGE_PAGE_SIZE;
        $messages = array_slice($rows, 0, self::MESSAGE_PAGE_SIZE);
        $messages = array_reverse($messages);

        return [
            'messages' => $messages,
            'hasOlder' => $hasOlder,
            'beforeId' => $messages !== [] ? (int) $messages[0]->getId() : null,
        ];
    }

    /** @return list<ChatMessage> */
    public function getNewRoomMessages(int $userId, int $societyId, int $afterId): array
    {
        $this->assertRoomAccess($userId, $societyId);
        if ($afterId < 0) {
            throw WebException::badRequest('Message polling cursor cannot be negative.');
        }

        /** @var ChatMessageRepository $chatRepo */
        $chatRepo = $this->em->getRepository(ChatMessage::class);
        return $chatRepo->findAfterForSociety($societyId, $afterId, self::MESSAGE_PAGE_SIZE);
    }

    public function postMessage(int $userId, int $societyId, string $body, bool $pin = false): ChatMessage
    {
        $this->assertRoomAccess($userId, $societyId);
        $clean = trim($body);
        if ($clean === '' || !mb_check_encoding($clean, 'UTF-8') || mb_strlen($clean, 'UTF-8') > 2000) {
            throw WebException::unprocessable('Enter a message of 1 to 2,000 characters.');
        }

        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $societyId);
        /** @var User|null $sender */
        $sender = $this->em->find(User::class, $userId);
        if ($society === null || $sender === null) {
            throw WebException::notFound('Society or user not found.');
        }

        $msg = new ChatMessage($society, $sender, $clean, $pin);
        $this->em->persist($msg);
        $this->em->flush();
        return $msg;
    }
}
