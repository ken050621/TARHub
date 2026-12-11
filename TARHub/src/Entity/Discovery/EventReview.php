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
#[ORM\Table(name: 'event_reviews')]
#[ORM\UniqueConstraint(name: 'uniq_user_event_rev', columns: ['reviewer_user_id', 'event_id'])]
class EventReview
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'reviewer_user_id', nullable: false, onDelete: 'CASCADE')]
    private User $reviewer;

    #[ORM\Column(type: 'smallint')]
    private int $rating;

    #[ORM\Column(type: 'text')]
    private string $comment;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Event $event, User $reviewer, int $rating, string $comment)
    {
        $this->event = $event;
        $this->reviewer = $reviewer;
        $this->rating = max(1, min(5, $rating));
        $this->comment = $comment;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getEvent(): Event { return $this->event; }
    public function getReviewer(): User { return $this->reviewer; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
