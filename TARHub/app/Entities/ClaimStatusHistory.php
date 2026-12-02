<?php
/**
 * ClaimStatusHistory Entity
 *
 * Immutable audit record tracking ExpenseClaim State Pattern transitions.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ClaimStatusHistory extends BaseEntity
{
    private int $expenseClaimId = 0;
    private ?ExpenseClaim $expenseClaim = null;

    private ?string $fromStatus = null;
    private string $toStatus = ExpenseClaim::STATUS_SUBMITTED;
    private int $changedByUserId = 0;
    private string $actorRole = '';
    private ?string $remarks = null;

    public function getExpenseClaimId(): int
    {
        return $this->expenseClaimId;
    }

    public function setExpenseClaimId(int $expenseClaimId): void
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
        if ($expenseClaim !== null && $expenseClaim->getId() !== null) {
            $this->expenseClaimId = $expenseClaim->getId();
        }
    }

    public function getFromStatus(): ?string
    {
        return $this->fromStatus;
    }

    public function setFromStatus(?string $fromStatus): void
    {
        if ($fromStatus !== null && !in_array($fromStatus, ExpenseClaim::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid source claim status.');
        }
        $this->fromStatus = $fromStatus;
    }

    public function getToStatus(): string
    {
        return $this->toStatus;
    }

    public function setToStatus(string $toStatus): void
    {
        if (!in_array($toStatus, ExpenseClaim::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid target claim status.');
        }
        $this->toStatus = $toStatus;
    }

    public function getChangedByUserId(): int
    {
        return $this->changedByUserId;
    }

    public function setChangedByUserId(int $changedByUserId): void
    {
        $this->changedByUserId = $changedByUserId;
    }

    public function getActorRole(): string
    {
        return $this->actorRole;
    }

    public function setActorRole(string $actorRole): void
    {
        $this->actorRole = trim($actorRole);
    }

    public function getRemarks(): ?string
    {
        return $this->remarks;
    }

    public function setRemarks(?string $remarks): void
    {
        $this->remarks = $remarks;
    }
}
