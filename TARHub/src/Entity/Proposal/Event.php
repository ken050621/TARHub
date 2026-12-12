<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3)
 */

namespace App\Entity\Proposal;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Repository\EventRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EventRepository::class)]
#[ORM\Table(name: 'events')]
class Event
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false)]
    private Society $society;

    #[ORM\ManyToOne(targetEntity: Venue::class)]
    #[ORM\JoinColumn(name: 'venue_id', nullable: true)]
    private ?Venue $venue;

    #[ORM\ManyToOne(targetEntity: Category::class)]
    #[ORM\JoinColumn(name: 'category_id', nullable: false)]
    private Category $category;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'created_by_user_id', nullable: false)]
    private User $createdBy;

    #[ORM\Column(type: 'string', length: 180)]
    private string $title;

    #[ORM\Column(type: 'text')]
    private string $description;

    /** on-campus | online */
    #[ORM\Column(type: 'string', length: 20)]
    private string $mode = 'on-campus';

    /** public | members_only */
    #[ORM\Column(name: 'access_policy', type: 'string', length: 20)]
    private string $accessPolicy = 'public';

    #[ORM\Column(name: 'start_time', type: 'datetime_immutable')]
    private DateTimeImmutable $startTime;

    #[ORM\Column(name: 'end_time', type: 'datetime_immutable')]
    private DateTimeImmutable $endTime;

    #[ORM\Column(type: 'integer')]
    private int $capacity;

    #[ORM\Column(name: 'ticket_price', type: 'decimal', precision: 10, scale: 2)]
    private string $ticketPrice = '0.00';

    #[ORM\Column(name: 'early_bird_price', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $earlyBirdPrice = null;

    #[ORM\Column(name: 'early_bird_until', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $earlyBirdUntil = null;

    #[ORM\Column(name: 'requested_budget', type: 'decimal', precision: 12, scale: 2)]
    private string $requestedBudget = '0.00';

    /** draft | published | cancelled */
    #[ORM\Column(type: 'string', length: 25)]
    private string $status = 'draft';

    #[ORM\Column(name: 'is_featured', type: 'boolean')]
    private bool $isFeatured = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        Society $society,
        ?Venue $venue,
        Category $category,
        User $createdBy,
        string $title,
        string $description,
        string $mode,
        string $accessPolicy,
        DateTimeImmutable $startTime,
        DateTimeImmutable $endTime,
        int $capacity,
        string $ticketPrice,
        string $requestedBudget,
    ) {
        $this->society = $society;
        $this->venue = $venue;
        $this->category = $category;
        $this->createdBy = $createdBy;
        $this->title = $title;
        $this->description = $description;
        $this->mode = $mode === 'online' ? 'online' : 'on-campus';
        $this->accessPolicy = $accessPolicy === 'members_only' ? 'members_only' : 'public';
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->capacity = $capacity;
        $this->ticketPrice = $ticketPrice;
        $this->requestedBudget = $requestedBudget;
        $this->createdAt = Clock::now();
    }

    #[ORM\Column(name: 'cover_url', length: 120, nullable: true)]
    private ?string $coverUrl = null;

    public function getCoverUrl(): ?string { return $this->coverUrl; }
    public function setCoverUrl(string $url): void { $this->coverUrl = $url; }

    public function getId(): ?int { return $this->id; }
    public function getSociety(): Society { return $this->society; }
    public function getVenue(): ?Venue { return $this->venue; }
    public function getVenueName(): string { return $this->mode === 'online' ? 'Online' : ($this->venue?->getName() ?? ''); }
    public function getCategory(): Category { return $this->category; }
    public function getCreatedBy(): User { return $this->createdBy; }
    public function getTitle(): string { return $this->title; }
    public function getDescription(): string { return $this->description; }
    public function getMode(): string { return $this->mode; }
    public function getAccessPolicy(): string { return $this->accessPolicy; }
    public function isMembersOnly(): bool { return $this->accessPolicy === 'members_only'; }
    public function getStartTime(): DateTimeImmutable { return $this->startTime; }
    public function getEndTime(): DateTimeImmutable { return $this->endTime; }
    public function getCapacity(): int { return $this->capacity; }
    public function getTicketPrice(): string { return $this->ticketPrice; }
    public function getEarlyBirdPrice(): ?string { return $this->earlyBirdPrice; }
    public function setEarlyBird(?string $price, ?DateTimeImmutable $until): void { $this->earlyBirdPrice = $price; $this->earlyBirdUntil = $until; }
    public function getEarlyBirdUntil(): ?DateTimeImmutable { return $this->earlyBirdUntil; }
    public function getRequestedBudget(): string { return $this->requestedBudget; }
    public function getStatus(): string { return $this->status; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function updateDraftDetails(
        ?Venue $venue,
        Category $category,
        string $title,
        string $description,
        string $mode,
        string $accessPolicy,
        DateTimeImmutable $startTime,
        DateTimeImmutable $endTime,
        int $capacity,
        string $ticketPrice,
        string $requestedBudget,
    ): void {
        $this->venue = $venue;
        $this->category = $category;
        $this->title = $title;
        $this->description = $description;
        $this->mode = $mode;
        $this->accessPolicy = $accessPolicy;
        $this->startTime = $startTime;
        $this->endTime = $endTime;
        $this->capacity = $capacity;
        $this->ticketPrice = $ticketPrice;
        $this->requestedBudget = $requestedBudget;
    }
    public function isFeatured(): bool { return $this->isFeatured; }
    public function setFeatured(bool $featured): void { $this->isFeatured = $featured; }
    public function isPaid(): bool { return bccomp($this->ticketPrice, '0.00', 2) > 0; }
}
