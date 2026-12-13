<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 - Direct Society Ratings & Comments)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'society_reviews')]
#[ORM\UniqueConstraint(name: 'uniq_user_society_rev', columns: ['reviewer_user_id', 'society_id'])]
class SocietyReview
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'reviewer_user_id', nullable: false, onDelete: 'CASCADE')]
    private User $reviewer;

    #[ORM\Column(type: 'smallint')]
    private int $rating;

    #[ORM\Column(type: 'text')]
    private string $comment;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'updated_at', type: 'datetime_immutable')]
    private DateTimeImmutable $updatedAt;

    public function __construct(Society $society, User $reviewer, int $rating, string $comment)
    {
        $this->society = $society;
        $this->reviewer = $reviewer;
        $this->rating = max(1, min(5, $rating));
        $this->comment = trim($comment);
        $now = Clock::now();
        $this->createdAt = $now;
        $this->updatedAt = $now;
    }

    public function update(int $rating, string $comment): void
    {
        $this->rating = max(1, min(5, $rating));
        $this->comment = trim($comment);
        $this->updatedAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSociety(): Society { return $this->society; }
    public function getReviewer(): User { return $this->reviewer; }
    public function getRating(): int { return $this->rating; }
    public function getComment(): string { return $this->comment; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
    public function getUpdatedAt(): DateTimeImmutable { return $this->updatedAt; }
}
