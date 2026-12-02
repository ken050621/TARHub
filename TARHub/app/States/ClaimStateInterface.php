<?php
/**
 * ClaimStateInterface
 *
 * Behavioral contract for Post-Event Expense Claim State Pattern classes.
 * Concrete states enforce allowed transitions and delegate updates cleanly
 * back to ExpenseClaim without hardcoding giant switch blocks.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\States;

use App\Entities\ExpenseClaim;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

interface ClaimStateInterface
{
    /**
     * Persisted enum value stored in `expense_claims.status`.
     */
    public function getName(): string;

    public function getLabel(): string;

    /**
     * Target status keys reachable from this state.
     *
     * @return array<int, string>
     */
    public function getAllowedTransitions(): array;

    public function canTransitionTo(string $targetStatus): bool;

    public function requestAmendment(ExpenseClaim $claim, int $actorUserId, string $remarks): void;

    public function resubmit(ExpenseClaim $claim, int $actorUserId, ?string $note = null): void;

    public function approve(ExpenseClaim $claim, int $actorUserId, ?string $remarks = null): void;

    public function reject(ExpenseClaim $claim, int $actorUserId, string $remarks): void;

    public function markReimbursed(ExpenseClaim $claim, int $actorUserId, ?string $remarks = null): void;
}
