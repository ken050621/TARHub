<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Society Group Chat)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Repository\ChatMessageRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: ChatMessageRepository::class)]
#[ORM\Table(name: 'chat_messages')]
class ChatMessage
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'sender_user_id', nullable: false, onDelete: 'CASCADE')]
    private User $sender;

    #[ORM\Column(type: 'text')]
    private string $body;

    #[ORM\Column(name: 'is_pinned', type: 'boolean')]
    private bool $isPinned = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Society $society, User $sender, string $body, bool $isPinned = false)
    {
        $this->society = $society;
        $this->sender = $sender;
        $this->body = $body;
        $this->isPinned = $isPinned;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSociety(): Society { return $this->society; }
    public function getSender(): User { return $this->sender; }
    public function getBody(): string { return $this->body; }
    public function isPinned(): bool { return $this->isPinned; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
