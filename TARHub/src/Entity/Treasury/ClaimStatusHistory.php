<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use App\Core\Clock;
use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'claim_status_history')]
class ClaimStatusHistory
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ExpenseClaim::class)]
    #[ORM\JoinColumn(name: 'expense_claim_id', nullable: false, onDelete: 'CASCADE')]
    private ExpenseClaim $expenseClaim;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'actor_user_id', nullable: false)]
    private User $actor;

    #[ORM\Column(name: 'from_status', type: 'string', length: 30)]
    private string $fromStatus;

    #[ORM\Column(name: 'to_status', type: 'string', length: 30)]
    private string $toStatus;

    #[ORM\Column(type: 'text')]
    private string $remarks;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(ExpenseClaim $expenseClaim, User $actor, string $fromStatus, string $toStatus, string $remarks)
    {
        $this->expenseClaim = $expenseClaim;
        $this->actor = $actor;
        $this->fromStatus = $fromStatus;
        $this->toStatus = $toStatus;
        $this->remarks = $remarks;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getExpenseClaim(): ExpenseClaim { return $this->expenseClaim; }
    public function getActor(): User { return $this->actor; }
    public function getFromStatus(): string { return $this->fromStatus; }
    public function getToStatus(): string { return $this->toStatus; }
    public function getRemarks(): string { return $this->remarks; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
