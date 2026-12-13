<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 - Society Bookmarks)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'society_bookmarks')]
#[ORM\UniqueConstraint(name: 'uniq_user_society_bm', columns: ['user_id', 'society_id'])]
class SocietyBookmark
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(User $user, Society $society)
    {
        $this->user = $user;
        $this->society = $society;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getSociety(): Society { return $this->society; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
