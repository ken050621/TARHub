<?php
/**
 * TreasuryTransaction Entity
 *
 * Represents a verified cash inflow or outflow ledger entry for a SocietyAccount.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;
use Core\Money;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class TreasuryTransaction extends BaseEntity
{
    public const DIRECTION_INFLOW = 'inflow';
    public const DIRECTION_OUTFLOW = 'outflow';

    public const INFLOW_SOURCES = ['sponsorship_cash', 'ticket_revenue', 'university_grant', 'adjustment'];
    public const OUTFLOW_SOURCES = ['claim_reimbursement', 'direct_vendor_expense', 'adjustment'];
    public const VALID_CHANNELS = ['bank', 'petty_cash'];

    private int $societyAccountId = 0;
    private ?SocietyAccount $societyAccount = null;

    private ?int $eventBudgetId = null;
    private ?EventBudget $eventBudget = null;

    private ?int $sponsorshipId = null;
    private ?Sponsorship $sponsorship = null;

    private ?int $expenseClaimId = null;
    private ?ExpenseClaim $expenseClaim = null;

    private string $direction = self::DIRECTION_INFLOW;
    private string $sourceType = 'sponsorship_cash';
    private string $paymentChannel = 'bank';
    private string $amount = '0.00';
    private string $description = '';
    private ?string $externalReference = null;
    private string $occurredAt = '';
    private int $recordedByUserId = 0;

    public function getSocietyAccountId(): int
    {
        return $this->societyAccountId;
    }

    public function setSocietyAccountId(int $societyAccountId): void
    {
        $this->societyAccountId = $societyAccountId;
    }

    public function getSocietyAccount(): ?SocietyAccount
    {
        return $this->societyAccount;
    }

    public function setSocietyAccount(?SocietyAccount $societyAccount): void
    {
        $this->societyAccount = $societyAccount;
        if ($societyAccount !== null && $societyAccount->getId() !== null) {
            $this->societyAccountId = $societyAccount->getId();
        }
    }

    public function getEventBudgetId(): ?int
    {
        return $this->eventBudgetId;
    }

    public function setEventBudgetId(?int $eventBudgetId): void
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
        $this->eventBudgetId = $eventBudget?->getId();
    }

    public function getSponsorshipId(): ?int
    {
        return $this->sponsorshipId;
    }

    public function setSponsorshipId(?int $sponsorshipId): void
    {
        $this->sponsorshipId = $sponsorshipId;
    }

    public function getSponsorship(): ?Sponsorship
    {
        return $this->sponsorship;
    }

    public function setSponsorship(?Sponsorship $sponsorship): void
    {
        $this->sponsorship = $sponsorship;
        $this->sponsorshipId = $sponsorship?->getId();
    }

    public function getExpenseClaimId(): ?int
    {
        return $this->expenseClaimId;
    }

    public function setExpenseClaimId(?int $expenseClaimId): void
    {
        $this->expenseClaimId = $expenseClaimId;
    }

    public function getExpenseClaim(): ?ExpenseClaim
    {
        return $this->expenseClaim;
    }

    public function setExpenseClaim(?ExpenseClaim $expenseClaim): void
    {
        $this->expenseClaim = $expenseClaim;
        $this->expenseClaimId = $expenseClaim?->getId();
    }

    public function getDirection(): string
    {
        return $this->direction;
    }

    public function setDirection(string $direction): void
    {
        if (!in_array($direction, [self::DIRECTION_INFLOW, self::DIRECTION_OUTFLOW], true)) {
            throw new InvalidArgumentException('Invalid transaction direction.');
        }
        $this->direction = $direction;
    }

    public function getSourceType(): string
    {
        return $this->sourceType;
    }

    public function setSourceType(string $sourceType): void
    {
        $all = array_unique(array_merge(self::INFLOW_SOURCES, self::OUTFLOW_SOURCES));
        if (!in_array($sourceType, $all, true)) {
            throw new InvalidArgumentException('Invalid transaction source type.');
        }
        $this->sourceType = $sourceType;
    }

    public function getPaymentChannel(): string
    {
        return $this->paymentChannel;
    }

    public function setPaymentChannel(string $paymentChannel): void
    {
        if (!in_array($paymentChannel, self::VALID_CHANNELS, true)) {
            throw new InvalidArgumentException('Invalid payment channel.');
        }
        $this->paymentChannel = $paymentChannel;
    }

    public function getAmount(): string
    {
        return $this->amount;
    }

    public function setAmount(string|int $amount): void
    {
        $norm = Money::normalize($amount);
        if (Money::compare($norm, '0.00') <= 0) {
            throw new InvalidArgumentException('Transaction amount must be greater than zero.');
        }
        $this->amount = $norm;
    }

    public function getDescription(): string
    {
        return $this->description;
    }

    public function setDescription(string $description): void
    {
        $this->description = trim($description);
    }

    public function getExternalReference(): ?string
    {
        return $this->externalReference;
    }

    public function setExternalReference(?string $externalReference): void
    {
        $this->externalReference = $externalReference;
    }

    public function getOccurredAt(): string
    {
        return $this->occurredAt;
    }

    public function setOccurredAt(string $occurredAt): void
    {
        $this->occurredAt = $occurredAt;
    }

    public function getRecordedByUserId(): int
    {
        return $this->recordedByUserId;
    }

    public function setRecordedByUserId(int $recordedByUserId): void
    {
        $this->recordedByUserId = $recordedByUserId;
    }
}
