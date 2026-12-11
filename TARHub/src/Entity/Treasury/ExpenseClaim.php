<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use App\Core\Clock;
use App\Entity\Auth\User;
use App\Pattern\State\ClaimStateInterface;
use App\Repository\ExpenseClaimRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use LogicException;

#[ORM\Entity(repositoryClass: ExpenseClaimRepository::class)]
#[ORM\Table(name: 'expense_claims')]
class ExpenseClaim
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: EventBudget::class)]
    #[ORM\JoinColumn(name: 'event_budget_id', nullable: false, onDelete: 'CASCADE')]
    private EventBudget $eventBudget;

    #[ORM\ManyToOne(targetEntity: BudgetLineItem::class)]
    #[ORM\JoinColumn(name: 'budget_line_item_id', nullable: true, onDelete: 'SET NULL')]
    private ?BudgetLineItem $budgetLineItem = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'claimant_user_id', nullable: false)]
    private User $claimant;

    #[ORM\Column(name: 'claim_code', type: 'string', length: 40, unique: true)]
    private string $claimCode;

    #[ORM\Column(name: 'category_name', type: 'string', length: 80)]
    private string $categoryName;

    #[ORM\Column(type: 'decimal', precision: 12, scale: 2)]
    private string $amount;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\Column(type: 'string', length: 30)]
    private string $status = 'submitted';

    #[ORM\Column(name: 'payout_bank_masked', type: 'string', length: 60, nullable: true)]
    private ?string $payoutBankMasked = null;

    #[ORM\Column(name: 'payout_bank_enc', type: 'text', nullable: true)]
    private ?string $payoutBankEncrypted = null;

    #[ORM\Column(name: 'reviewer_remarks', type: 'text', nullable: true)]
    private ?string $reviewerRemarks = null;

    #[ORM\Column(name: 'category_overrun_warning', type: 'boolean')]
    private bool $categoryOverrunWarning = false;

    private bool $inTransition = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        EventBudget $eventBudget,
        ?BudgetLineItem $budgetLineItem,
        User $claimant,
        string $claimCode,
        string $categoryName,
        string $amount,
        string $description,
        ?string $payoutBankMasked = null,
        ?string $payoutBankEncrypted = null,
    ) {
        $this->eventBudget = $eventBudget;
        $this->budgetLineItem = $budgetLineItem;
        $this->claimant = $claimant;
        $this->claimCode = $claimCode;
        $this->categoryName = $categoryName;
        $this->amount = $amount;
        $this->description = $description;
        $this->payoutBankMasked = $payoutBankMasked;
        $this->payoutBankEncrypted = $payoutBankEncrypted;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getEventBudget(): EventBudget { return $this->eventBudget; }
    public function getBudgetLineItem(): ?BudgetLineItem { return $this->budgetLineItem; }
    public function getClaimant(): User { return $this->claimant; }
    public function getClaimCode(): string { return $this->claimCode; }
    public function getCategoryName(): string { return $this->categoryName; }
    public function getAmount(): string { return $this->amount; }
    public function getDescription(): string { return $this->description; }
    public function getStatus(): string { return $this->status; }

    public function setStatus(string $status): void
    {
        if (!$this->inTransition) {
            throw new LogicException('Direct setStatus() bypass is forbidden; use applyStateTransition().');
        }
        $this->status = $status;
    }

    public function applyStateTransition(ClaimStateInterface $state, string $targetStatus, int $actorUserId, string $remarks = ''): void
    {
        $this->inTransition = true;
        try {
            $state->transition($this, $targetStatus, $actorUserId, $remarks);
        } finally {
            $this->inTransition = false;
        }
    }

    public function hasCategoryOverrunWarning(): bool { return $this->categoryOverrunWarning; }
    public function setCategoryOverrunWarning(bool $warn): void { $this->categoryOverrunWarning = $warn; }
    public function getPayoutBankMasked(): ?string { return $this->payoutBankMasked; }
    public function getPayoutBankEncrypted(): ?string { return $this->payoutBankEncrypted; }
    public function getReviewerRemarks(): ?string { return $this->reviewerRemarks; }
    public function setReviewerRemarks(?string $remarks): void { $this->reviewerRemarks = $remarks; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
