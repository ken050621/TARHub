<?php
/**
 * EventBudget Entity
 *
 * Represents an approved budget ceiling allocated to an external Module 2 event.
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

class EventBudget extends BaseEntity
{
    public const VALID_STATUSES = ['active', 'near_limit', 'completed', 'cancelled'];

    private int $societyAccountId = 0;
    private ?SocietyAccount $societyAccount = null;

    private int $externalEventId = 0;
    private string $budgetCode = '';
    private string $approvalRef = '';
    private string $eventTitleSnapshot = '';
    private ?string $eventDateSnapshot = null;
    private ?string $venueSnapshot = null;
    private int $coordinatorUserId = 0;
    private string $coordinatorNameSnapshot = '';
    private string $allocatedAmount = '0.00';
    private ?string $rationale = null;
    private string $allocationStatus = 'active';
    private int $approvedByUserId = 0;
    private ?string $approvedAt = null;

    /** @var array<int, BudgetLineItem>|null */
    private ?array $lineItems = null;

    /** @var array<int, ExpenseClaim>|null */
    private ?array $expenseClaims = null;

    /** @var array<int, Sponsorship>|null */
    private ?array $sponsorships = null;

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

    public function getExternalEventId(): int
    {
        return $this->externalEventId;
    }

    public function setExternalEventId(int $externalEventId): void
    {
        $this->externalEventId = $externalEventId;
    }

    public function getBudgetCode(): string
    {
        return $this->budgetCode;
    }

    public function setBudgetCode(string $budgetCode): void
    {
        $this->budgetCode = trim($budgetCode);
    }

    public function getApprovalRef(): string
    {
        return $this->approvalRef;
    }

    public function setApprovalRef(string $approvalRef): void
    {
        $this->approvalRef = trim($approvalRef);
    }

    public function getEventTitleSnapshot(): string
    {
        return $this->eventTitleSnapshot;
    }

    public function setEventTitleSnapshot(string $eventTitleSnapshot): void
    {
        $this->eventTitleSnapshot = trim($eventTitleSnapshot);
    }

    public function getEventDateSnapshot(): ?string
    {
        return $this->eventDateSnapshot;
    }

    public function setEventDateSnapshot(?string $eventDateSnapshot): void
    {
        $this->eventDateSnapshot = $eventDateSnapshot;
    }

    public function getVenueSnapshot(): ?string
    {
        return $this->venueSnapshot;
    }

    public function setVenueSnapshot(?string $venueSnapshot): void
    {
        $this->venueSnapshot = $venueSnapshot;
    }

    public function getCoordinatorUserId(): int
    {
        return $this->coordinatorUserId;
    }

    public function setCoordinatorUserId(int $coordinatorUserId): void
    {
        $this->coordinatorUserId = $coordinatorUserId;
    }

    public function getCoordinatorNameSnapshot(): string
    {
        return $this->coordinatorNameSnapshot;
    }

    public function setCoordinatorNameSnapshot(string $coordinatorNameSnapshot): void
    {
        $this->coordinatorNameSnapshot = trim($coordinatorNameSnapshot);
    }

    public function getAllocatedAmount(): string
    {
        return $this->allocatedAmount;
    }

    public function setAllocatedAmount(string|int $allocatedAmount): void
    {
        $norm = Money::normalize($allocatedAmount);
        if (Money::compare($norm, '0.00') < 0) {
            throw new InvalidArgumentException('Allocated event budget cannot be negative.');
        }
        $this->allocatedAmount = $norm;
    }

    public function getRationale(): ?string
    {
        return $this->rationale;
    }

    public function setRationale(?string $rationale): void
    {
        $this->rationale = $rationale;
    }

    public function getAllocationStatus(): string
    {
        return $this->allocationStatus;
    }

    public function setAllocationStatus(string $allocationStatus): void
    {
        if (!in_array($allocationStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid event budget allocation status.');
        }
        $this->allocationStatus = $allocationStatus;
    }

    public function getApprovedByUserId(): int
    {
        return $this->approvedByUserId;
    }

    public function setApprovedByUserId(int $approvedByUserId): void
    {
        $this->approvedByUserId = $approvedByUserId;
    }

    public function getApprovedAt(): ?string
    {
        return $this->approvedAt;
    }

    public function setApprovedAt(?string $approvedAt): void
    {
        $this->approvedAt = $approvedAt;
    }

    /**
     * @return array<int, BudgetLineItem>|null
     */
    public function getLineItems(): ?array
    {
        return $this->lineItems;
    }

    /**
     * @param array<int, BudgetLineItem> $lineItems
     */
    public function setLineItems(array $lineItems): void
    {
        $this->lineItems = $lineItems;
    }

    /**
     * @return array<int, ExpenseClaim>|null
     */
    public function getExpenseClaims(): ?array
    {
        return $this->expenseClaims;
    }

    /**
     * @param array<int, ExpenseClaim> $expenseClaims
     */
    public function setExpenseClaims(array $expenseClaims): void
    {
        $this->expenseClaims = $expenseClaims;
    }

    /**
     * @return array<int, Sponsorship>|null
     */
    public function getSponsorships(): ?array
    {
        return $this->sponsorships;
    }

    /**
     * @param array<int, Sponsorship> $sponsorships
     */
    public function setSponsorships(array $sponsorships): void
    {
        $this->sponsorships = $sponsorships;
    }
}
