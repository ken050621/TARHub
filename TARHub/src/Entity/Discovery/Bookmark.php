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
#[ORM\Table(name: 'bookmarks')]
#[ORM\UniqueConstraint(name: 'uniq_user_event_bm', columns: ['user_id', 'event_id'])]
class Bookmark
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(User $user, Event $event)
    {
        $this->user = $user;
        $this->event = $event;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getEvent(): Event { return $this->event; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
