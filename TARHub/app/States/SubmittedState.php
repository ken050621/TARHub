<?php
/**
 * SubmittedState
 *
 * Initial claim state after committee submission. Allows Treasurer review
 * decisions: Approve, Request Amendment, or Reject (never self-reviewed).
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

final class SubmittedState extends AbstractClaimState
{
    public function getName(): string
    {
        return ExpenseClaim::STATUS_SUBMITTED;
    }

    public function getLabel(): string
    {
        return 'Submitted';
    }

    public function getAllowedTransitions(): array
    {
        return [
            ExpenseClaim::STATUS_AMENDMENT_REQUESTED,
            ExpenseClaim::STATUS_APPROVED,
            ExpenseClaim::STATUS_REJECTED,
        ];
    }

    public function requestAmendment(ExpenseClaim $claim, int $actorUserId, string $remarks): void
    {
        $this->assertNotSelfAction($claim, $actorUserId, 'review');
        $cleanRemarks = $this->assertNonEmptyRemarks($remarks, 'request amendment');

        $claim->setReviewerUserId($actorUserId);
        $claim->setReviewedAt($this->nowTimestamp());
        $claim->setTreasurerRemarks($cleanRemarks);
        $claim->setState(new AmendmentRequestedState());
    }

    public function approve(ExpenseClaim $claim, int $actorUserId, ?string $remarks = null): void
    {
        $this->assertNotSelfAction($claim, $actorUserId, 'approve');

        $cleanRemarks = $remarks !== null && trim($remarks) !== '' ? trim($remarks) : null;
        $claim->setReviewerUserId($actorUserId);
        $claim->setReviewedAt($this->nowTimestamp());
        if ($cleanRemarks !== null) {
            $claim->setTreasurerRemarks($cleanRemarks);
        }
        $claim->setState(new ApprovedState());
    }

    public function reject(ExpenseClaim $claim, int $actorUserId, string $remarks): void
    {
        $this->assertNotSelfAction($claim, $actorUserId, 'reject');
        $cleanRemarks = $this->assertNonEmptyRemarks($remarks, 'reject claim');

        $claim->setReviewerUserId($actorUserId);
        $claim->setReviewedAt($this->nowTimestamp());
        $claim->setTreasurerRemarks($cleanRemarks);
        $claim->setState(new RejectedState());
    }
}
