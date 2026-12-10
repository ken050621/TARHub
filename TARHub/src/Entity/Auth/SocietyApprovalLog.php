<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Entity\Auth;

use App\Core\Clock;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'society_approval_logs')]
class SocietyApprovalLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'actor_user_id', nullable: false)]
    private User $actor;

    #[ORM\Column(type: 'string', length: 30)]
    private string $decision;

    #[ORM\Column(type: 'text')]
    private string $remarks;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Society $society, User $actor, string $decision, string $remarks)
    {
        $this->society = $society;
        $this->actor = $actor;
        $this->decision = $decision;
        $this->remarks = $remarks;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSociety(): Society { return $this->society; }
    public function getActor(): User { return $this->actor; }
    public function getDecision(): string { return $this->decision; }
    public function getRemarks(): string { return $this->remarks; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
