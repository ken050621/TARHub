<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'event_comments')]
class EventComment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'author_user_id', nullable: false, onDelete: 'CASCADE')]
    private User $author;

    #[ORM\ManyToOne(targetEntity: self::class)]
    #[ORM\JoinColumn(name: 'parent_id', nullable: true, onDelete: 'CASCADE')]
    private ?self $parent = null;

    #[ORM\Column(type: 'text')]
    private string $body;

    #[ORM\Column(name: 'is_pinned', type: 'boolean')]
    private bool $isPinned = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Event $event, User $author, string $body, bool $isPinned = false, ?self $parent = null)
    {
        $this->event = $event;
        $this->author = $author;
        $this->body = $body;
        $this->isPinned = $isPinned;
        $this->parent = $parent;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getEvent(): Event { return $this->event; }
    public function getAuthor(): User { return $this->author; }
    public function getParent(): ?self { return $this->parent; }
    public function getBody(): string { return $this->body; }
    public function isPinned(): bool { return $this->isPinned; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
