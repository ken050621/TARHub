<?php
/**
 * ExpenseClaim Entity
 *
 * Represents a post-event reimbursement claim linked to an EventBudget and
 * optional BudgetLineItem, with receipt attachments and status history.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Entities;

use App\States\ClaimStateFactory;
use App\States\ClaimStateInterface;
use Core\BaseEntity;
use Core\Money;
use DomainException;
use InvalidArgumentException;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ExpenseClaim extends BaseEntity
{
    public const STATUS_SUBMITTED = 'submitted';
    public const STATUS_AMENDMENT_REQUESTED = 'amendment_requested';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';
    public const STATUS_REIMBURSED = 'reimbursed';

    public const VALID_STATUSES = [
        self::STATUS_SUBMITTED,
        self::STATUS_AMENDMENT_REQUESTED,
        self::STATUS_APPROVED,
        self::STATUS_REJECTED,
        self::STATUS_REIMBURSED,
    ];

    private string $claimCode = '';
    private int $eventBudgetId = 0;
    private ?EventBudget $eventBudget = null;

    private ?int $budgetLineItemId = null;
    private ?BudgetLineItem $budgetLineItem = null;

    private int $claimantUserId = 0;
    private string $claimantNameSnapshot = '';
    private ?string $claimantStudentIdSnapshot = null;
    private string $title = '';
    private string $categoryLabel = '';
    private string $amount = '0.00';
    private string $status = self::STATUS_SUBMITTED;
    private ?ClaimStateInterface $state = null;
    private bool $stateHydrated = false;
    private bool $inTransition = false;
    private bool $categoryOverrunWarning = false;

    private ?string $payoutBankName = null;
    private ?string $payoutAccountMasked = null;
    private ?string $payoutAccountCiphertext = null;
    private ?string $payoutAccountIv = null;
    private ?string $payoutAccountTag = null;
    private int $keyVersion = 1;

    private ?string $claimantNote = null;
    private ?string $treasurerRemarks = null;
    private ?int $reviewerUserId = null;
    private ?string $submittedAt = null;
    private ?string $reviewedAt = null;
    private ?string $reimbursedAt = null;

    /** @var array<int, ClaimReceipt>|null */
    private ?array $receipts = null;

    /** @var array<int, ClaimStatusHistory>|null */
    private ?array $statusHistory = null;

    public function getClaimCode(): string
    {
        return $this->claimCode;
    }

    public function setClaimCode(string $claimCode): void
    {
        $this->claimCode = trim($claimCode);
    }

    public function getEventBudgetId(): int
    {
        return $this->eventBudgetId;
    }

    public function setEventBudgetId(int $eventBudgetId): void
    {
        $this->eventBudgetId = $eventBudgetId;
    }

    public function getEventBudget(): ?EventBudget
    {
        return $this->eventBudget;
    }

    public function setEventBudget(?EventBudget $eventBudget): void
    {
        $this->eventBudget = $eventBudget;
        if ($eventBudget !== null && $eventBudget->getId() !== null) {
            $this->eventBudgetId = $eventBudget->getId();
        }
    }

    public function getBudgetLineItemId(): ?int
    {
        return $this->budgetLineItemId;
    }

    public function setBudgetLineItemId(?int $budgetLineItemId): void
    {
        $this->budgetLineItemId = $budgetLineItemId;
    }

    public function getBudgetLineItem(): ?BudgetLineItem
    {
        return $this->budgetLineItem;
    }

    public function setBudgetLineItem(?BudgetLineItem $budgetLineItem): void
    {
        $this->budgetLineItem = $budgetLineItem;
        $this->budgetLineItemId = $budgetLineItem?->getId();
    }

    public function getClaimantUserId(): int
    {
        return $this->claimantUserId;
    }

    public function setClaimantUserId(int $claimantUserId): void
    {
        $this->claimantUserId = $claimantUserId;
    }

    public function getClaimantNameSnapshot(): string
    {
        return $this->claimantNameSnapshot;
    }

    public function setClaimantNameSnapshot(string $claimantNameSnapshot): void
    {
        $this->claimantNameSnapshot = trim($claimantNameSnapshot);
    }

    public function getClaimantStudentIdSnapshot(): ?string
    {
        return $this->claimantStudentIdSnapshot;
    }

    public function setClaimantStudentIdSnapshot(?string $studentId): void
    {
        $this->claimantStudentIdSnapshot = $studentId;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = trim($title);
    }

    public function getCategoryLabel(): string
    {
        return $this->categoryLabel;
    }

    public function setCategoryLabel(string $categoryLabel): void
    {
        $this->categoryLabel = trim($categoryLabel);
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string|int $amount): void
    {
        $norm = Money::normalize($amount);
        if (Money::compare($norm, '0.00') <= 0) {
            throw new InvalidArgumentException('Expense claim amount must be greater than zero.');
        }
        $this->amount = $norm;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    /**
     * Initial creation status setter for brand-new unpersisted draft claims only.
     * Persisted/hydrated claims must transition exclusively via State methods.
     */
    public function setStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid expense claim status.');
        }
        if ($this->isPersisted() || $this->stateHydrated) {
            throw new LogicException('Direct status mutation is forbidden; use State Pattern transition methods.');
        }
        if ($status !== self::STATUS_SUBMITTED) {
            throw new LogicException('New expense claims must begin in submitted state.');
        }

        $this->status = $status;
        $this->state = ClaimStateFactory::fromStatus($status);
    }

    /**
     * One-time status hydration used exclusively by ExpenseClaimMapper::hydrate().
     */
    public function hydrateStatus(string $status): void
    {
        if (!in_array($status, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid expense claim status.');
        }
        if ($this->stateHydrated) {
            throw new LogicException('Claim status has already been hydrated and cannot be overwritten directly.');
        }

        $this->status = $status;
        $this->state = ClaimStateFactory::fromStatus($status);
        $this->stateHydrated = true;
    }

    public function getState(): ClaimStateInterface
    {
        if ($this->state === null) {
            $this->state = ClaimStateFactory::fromStatus($this->status);
        }
        return $this->state;
    }

    public function setState(ClaimStateInterface $state): void
    {
        if (!$this->inTransition) {
            throw new LogicException('Direct setState() bypass is forbidden; invoke claim workflow transition methods.');
        }

        $statusName = $state->getName();
        if (!in_array($statusName, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid state status name.');
        }

        $currentState = $this->getState();
        if (!$currentState->canTransitionTo($statusName)) {
            throw new DomainException(
                sprintf('Invalid claim state transition from "%s" to "%s".', $currentState->getName(), $statusName)
            );
        }

        $this->state = $state;
        $this->status = $statusName;
    }

    public function getStateLabel(): string
    {
        return $this->getState()->getLabel();
    }

    /**
     * @return array<int, string>
     */
    public function getAllowedTransitions(): array
    {
        return $this->getState()->getAllowedTransitions();
    }

    public function canTransitionTo(string $targetStatus): bool
    {
        return $this->getState()->canTransitionTo($targetStatus);
    }

    public function requestAmendment(int $actorUserId, string $remarks): void
    {
        $this->executeGuardedTransition(function () use ($actorUserId, $remarks): void {
            $this->getState()->requestAmendment($this, $actorUserId, $remarks);
        });
    }

    public function resubmit(int $actorUserId, ?string $note = null): void
    {
        $this->executeGuardedTransition(function () use ($actorUserId, $note): void {
            $this->getState()->resubmit($this, $actorUserId, $note);
        });
    }

    public function approve(int $actorUserId, ?string $remarks = null): void
    {
        $this->executeGuardedTransition(function () use ($actorUserId, $remarks): void {
            $this->getState()->approve($this, $actorUserId, $remarks);
        });
    }

    public function reject(int $actorUserId, string $remarks): void
    {
        $this->executeGuardedTransition(function () use ($actorUserId, $remarks): void {
            $this->getState()->reject($this, $actorUserId, $remarks);
        });
    }

    public function markReimbursed(int $actorUserId, ?string $remarks = null): void
    {
        $this->executeGuardedTransition(function () use ($actorUserId, $remarks): void {
            $this->getState()->markReimbursed($this, $actorUserId, $remarks);
        });
    }

    private function executeGuardedTransition(callable $callback): void
    {
        $this->inTransition = true;
        try {
            $callback();
        } finally {
            $this->inTransition = false;
        }
    }

    public function isCommitted(): bool
    {
        return in_array($this->status, [self::STATUS_APPROVED, self::STATUS_REIMBURSED], true);
    }

    public function isPendingReview(): bool
    {
        return in_array($this->status, [self::STATUS_SUBMITTED, self::STATUS_AMENDMENT_REQUESTED], true);
    }

    public function hasCategoryOverrunWarning(): bool
    {
        return $this->categoryOverrunWarning;
    }

    public function setCategoryOverrunWarning(bool $warning): void
    {
        $this->categoryOverrunWarning = $warning;
    }

    public function getPayoutBankName(): ?string
    {
        return $this->payoutBankName;
    }

    public function setPayoutBankName(?string $payoutBankName): void
    {
        $this->payoutBankName = $payoutBankName;
    }

    public function getPayoutAccountMasked(): ?string
    {
        return $this->payoutAccountMasked;
    }

    public function setPayoutAccountMasked(?string $payoutAccountMasked): void
    {
        $this->payoutAccountMasked = $payoutAccountMasked;
    }

    public function getPayoutAccountCiphertext(): ?string
    {
        return $this->payoutAccountCiphertext;
    }

    public function setPayoutAccountCiphertext(?string $ciphertext): void
    {
        $this->payoutAccountCiphertext = $ciphertext;
    }

    public function getPayoutAccountIv(): ?string
    {
        return $this->payoutAccountIv;
    }

    public function setPayoutAccountIv(?string $iv): void
    {
        $this->payoutAccountIv = $iv;
    }

    public function getPayoutAccountTag(): ?string
    {
        return $this->payoutAccountTag;
    }

    public function setPayoutAccountTag(?string $tag): void
    {
        $this->payoutAccountTag = $tag;
    }

    public function getKeyVersion(): int
    {
        return $this->keyVersion;
    }

    public function setKeyVersion(int $keyVersion): void
    {
        $this->keyVersion = max(1, $keyVersion);
    }

    public function hasEncryptedPayout(): bool
    {
        return $this->payoutAccountCiphertext !== null
            && $this->payoutAccountIv !== null
            && $this->payoutAccountTag !== null;
    }

    public function getClaimantNote(): ?string
    {
        return $this->claimantNote;
    }

    public function setClaimantNote(?string $claimantNote): void
    {
        $this->claimantNote = $claimantNote;
    }

    public function getTreasurerRemarks(): ?string
    {
        return $this->treasurerRemarks;
    }

    public function setTreasurerRemarks(?string $treasurerRemarks): void
    {
        $this->treasurerRemarks = $treasurerRemarks;
    }

    public function getReviewerUserId(): ?int
    {
        return $this->reviewerUserId;
    }

    public function setReviewerUserId(?int $reviewerUserId): void
    {
        $this->reviewerUserId = $reviewerUserId;
    }

    public function getSubmittedAt(): ?string
    {
        return $this->submittedAt;
    }

    public function setSubmittedAt(?string $submittedAt): void
    {
        $this->submittedAt = $submittedAt;
    }

    public function getReviewedAt(): ?string
    {
        return $this->reviewedAt;
    }

    public function setReviewedAt(?string $reviewedAt): void
    {
        $this->reviewedAt = $reviewedAt;
    }

    public function getReimbursedAt(): ?string
    {
        return $this->reimbursedAt;
    }

    public function setReimbursedAt(?string $reimbursedAt): void
    {
        $this->reimbursedAt = $reimbursedAt;
    }

    /**
     * @return array<int, ClaimReceipt>|null
     */
    public function getReceipts(): ?array
    {
        return $this->receipts;
    }

    /**
     * @param array<int, ClaimReceipt> $receipts
     */
    public function setReceipts(array $receipts): void
    {
        $this->receipts = $receipts;
    }

    /**
     * @return array<int, ClaimStatusHistory>|null
     */
    public function getStatusHistory(): ?array
    {
        return $this->statusHistory;
    }

    /**
     * @param array<int, ClaimStatusHistory> $statusHistory
     */
    public function setStatusHistory(array $statusHistory): void
    {
        $this->statusHistory = $statusHistory;
    }
}
