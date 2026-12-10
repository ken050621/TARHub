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
#[ORM\Table(name: 'treasury_transactions')]
class TreasuryTransaction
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

    #[ORM\ManyToOne(targetEntity: Sponsorship::class)]
    #[ORM\JoinColumn(name: 'sponsorship_id', nullable: true, onDelete: 'SET NULL')]
    private ?Sponsorship $sponsorship = null;

    #[ORM\ManyToOne(targetEntity: ExpenseClaim::class)]
    #[ORM\JoinColumn(name: 'expense_claim_id', nullable: true, onDelete: 'SET NULL')]
    private ?ExpenseClaim $expenseClaim = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'recorded_by_user_id', nullable: false)]
    private User $recordedBy;

    #[ORM\Column(type: 'string', length: 40)]
    private string $type;

    #[ORM\Column(name: 'account_type', type: 'string', length: 20)]
    private string $accountType;

    #[ORM\Column(type: 'string', length: 10)]
    private string $direction;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $amount;

    #[ORM\Column(type: 'string', length: 220)]
    private string $description;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        SocietyAccount $societyAccount,
        ?EventBudget $eventBudget,
        ?Sponsorship $sponsorship,
        ?ExpenseClaim $expenseClaim,
        User $recordedBy,
        string $type,
        string $accountType,
        string $direction,
        string $amount,
        string $description,
    ) {
        $this->societyAccount = $societyAccount;
        $this->eventBudget = $eventBudget;
        $this->sponsorship = $sponsorship;
        $this->expenseClaim = $expenseClaim;
        $this->recordedBy = $recordedBy;
        $this->type = $type;
        $this->accountType = $accountType;
        $this->direction = $direction;
        $this->amount = $amount;
        $this->description = $description;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSocietyAccount(): SocietyAccount { return $this->societyAccount; }
    public function getEventBudget(): ?EventBudget { return $this->eventBudget; }
    public function getType(): string { return $this->type; }
    public function getAccountType(): string { return $this->accountType; }
    public function getDirection(): string { return $this->direction; }
    public function getAmount(): string { return $this->amount; }
    public function getDescription(): string { return $this->description; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
