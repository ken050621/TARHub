<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'notifications')]
class Notification
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'recipient_user_id', nullable: false, onDelete: 'CASCADE')]
    private User $recipient;

    #[ORM\Column(type: 'string', length: 30)]
    private string $channel;

    #[ORM\Column(type: 'string', length: 160)]
    private string $title;

    #[ORM\Column(type: 'text')]
    private string $message;

    #[ORM\Column(name: 'is_read', type: 'boolean')]
    private bool $isRead = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(User $recipient, string $channel, string $title, string $message)
    {
        $this->recipient = $recipient;
        $this->channel = $channel;
        $this->title = $title;
        $this->message = $message;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getRecipient(): User { return $this->recipient; }
    public function getChannel(): string { return $this->channel; }
    public function getTitle(): string { return $this->title; }
    public function getMessage(): string { return $this->message; }
    public function markRead(): void { $this->isRead = true; }
    public function isRead(): bool { return $this->isRead; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
