<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'reconciliation_signoffs')]
class ReconciliationSignoff
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SocietyAccount::class)]
    #[ORM\JoinColumn(name: 'society_account_id', nullable: false, onDelete: 'CASCADE')]
    private SocietyAccount $societyAccount;

    #[ORM\ManyToOne(targetEntity: EventBudget::class)]
    #[ORM\JoinColumn(name: 'event_budget_id', nullable: true, onDelete: 'SET NULL')]
    private ?EventBudget $eventBudget = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'owner_signer_id', nullable: true)]
    private ?User $ownerSigner = null;

    #[ORM\Column(name: 'owner_signed_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $ownerSignedAt = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'admin_signer_id', nullable: true)]
    private ?User $adminSigner = null;

    #[ORM\Column(name: 'admin_signed_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $adminSignedAt = null;

    #[ORM\Column(name: 'snapshot_hash', type: 'string', length: 64, nullable: true)]
    private ?string $snapshotHash = null;

    public function __construct(SocietyAccount $societyAccount, ?EventBudget $eventBudget = null)
    {
        $this->societyAccount = $societyAccount;
        $this->eventBudget = $eventBudget;
    }

    public function getId(): ?int { return $this->id; }
    public function getSocietyAccount(): SocietyAccount { return $this->societyAccount; }
    public function getOwnerSigner(): ?User { return $this->ownerSigner; }
    public function getOwnerSignedAt(): ?DateTimeImmutable { return $this->ownerSignedAt; }
    public function signOwner(User $owner, DateTimeImmutable $at, ?string $snapshotHash = null): void
    {
        $this->ownerSigner = $owner;
        $this->ownerSignedAt = $at;
        $this->snapshotHash = $snapshotHash;
        $this->adminSigner = null;
        $this->adminSignedAt = null;
    }
    public function getAdminSigner(): ?User { return $this->adminSigner; }
    public function getAdminSignedAt(): ?DateTimeImmutable { return $this->adminSignedAt; }
    public function signAdmin(User $admin, DateTimeImmutable $at): void { $this->adminSigner = $admin; $this->adminSignedAt = $at; }
    public function getSnapshotHash(): ?string { return $this->snapshotHash; }
}
