<?php
/**
 * AmendmentRequestedState
 *
 * Claim returned to the claimant for missing receipts or invoice corrections.
 * Only transitions back to Submitted once amended by the claimant.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\States;

use App\Entities\ExpenseClaim;
use DomainException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class AmendmentRequestedState extends AbstractClaimState
{
    public function getName(): string
    {
        return ExpenseClaim::STATUS_AMENDMENT_REQUESTED;
    }

    public function getLabel(): string
    {
        return 'Amendment Requested';
    }

    public function getAllowedTransitions(): array
    {
        return [
            ExpenseClaim::STATUS_SUBMITTED,
        ];
    }

    public function resubmit(ExpenseClaim $claim, int $actorUserId, ?string $note = null): void
    {
        $this->assertValidActorId($actorUserId);
        if ($claim->getClaimantUserId() !== $actorUserId) {
            throw new DomainException('Only the original claimant may resubmit an amended claim.');
        }

        if ($note !== null && trim($note) !== '') {
            $claim->setClaimantNote(trim($note));
        }

        // Clear current review cycle fields; prior review remarks stay in claim_status_history.
        $claim->setReviewerUserId(null);
        $claim->setReviewedAt(null);
        $claim->setSubmittedAt($this->nowTimestamp());
        $claim->setState(new SubmittedState());
    }
}
