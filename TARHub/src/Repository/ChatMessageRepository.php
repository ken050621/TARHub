<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Discovery\ChatMessage;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<ChatMessage>
 */
final class ChatMessageRepository extends EntityRepository
{
    /** @return list<ChatMessage> */
    public function findBySocietyRoom(int $societyId): array
    {
        /** @var list<ChatMessage> $rows */
        $rows = $this->findBy(
            ['society' => $societyId],
            ['isPinned' => 'DESC', 'createdAt' => 'ASC']
        );
        return $rows;
    }
}
