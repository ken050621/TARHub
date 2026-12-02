<?php
/**
 * AbstractClaimState
 *
 * Shared base class for all ExpenseClaim states. Rejects disallowed transitions
 * by default, guards against self-approval/self-review, and centralizes state
 * mutation + audit field updates to avoid duplicating logic across subclasses.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\States;

use App\Entities\ExpenseClaim;
use DateTimeImmutable;
use DomainException;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

abstract class AbstractClaimState implements ClaimStateInterface
{
    public function canTransitionTo(string $targetStatus): bool
    {
        return in_array($targetStatus, $this->getAllowedTransitions(), true);
    }

    public function requestAmendment(ExpenseClaim $claim, int $actorUserId, string $remarks): void
    {
        throw $this->invalidTransition('request amendment', ExpenseClaim::STATUS_AMENDMENT_REQUESTED);
    }

    public function resubmit(ExpenseClaim $claim, int $actorUserId, ?string $note = null): void
    {
        throw $this->invalidTransition('resubmit', ExpenseClaim::STATUS_SUBMITTED);
    }

    public function approve(ExpenseClaim $claim, int $actorUserId, ?string $remarks = null): void
    {
        throw $this->invalidTransition('approve', ExpenseClaim::STATUS_APPROVED);
    }

    public function reject(ExpenseClaim $claim, int $actorUserId, string $remarks): void
    {
        throw $this->invalidTransition('reject', ExpenseClaim::STATUS_REJECTED);
    }

    public function markReimbursed(ExpenseClaim $claim, int $actorUserId, ?string $remarks = null): void
    {
        throw $this->invalidTransition('mark reimbursed', ExpenseClaim::STATUS_REIMBURSED);
    }

    protected function assertValidActorId(int $actorUserId): void
    {
        if ($actorUserId <= 0) {
            throw new InvalidArgumentException('A valid acting user ID is required.');
        }
    }

    protected function assertNotSelfAction(ExpenseClaim $claim, int $actorUserId, string $action): void
    {
        $this->assertValidActorId($actorUserId);
        if ($claim->getClaimantUserId() === $actorUserId) {
            throw new DomainException(
                sprintf('Users are not permitted to %s their own expense claim.', $action)
            );
        }
    }

    protected function assertNonEmptyRemarks(string $remarks, string $action): string
    {
        $trimmed = trim($remarks);
        if ($trimmed === '') {
            throw new InvalidArgumentException(sprintf('Remarks are required when performing "%s".', $action));
        }
        return $trimmed;
    }

    protected function nowTimestamp(): string
    {
        return (new DateTimeImmutable('now'))->format('Y-m-d H:i:s');
    }

    protected function invalidTransition(string $action, string $targetStatus): DomainException
    {
        return new DomainException(
            sprintf(
                'Cannot %s claim (transition to "%s") while in "%s" state.',
                $action,
                $targetStatus,
                $this->getName()
            )
        );
    }
}
