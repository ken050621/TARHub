<?php
/**
 * ApprovedState
 *
 * Claim approved by Treasurer and counted toward committed event expenditure.
 * May only transition forward to Reimbursed upon payout settlement.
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

final class ApprovedState extends AbstractClaimState
{
    public function getName(): string
    {
        return ExpenseClaim::STATUS_APPROVED;
    }

    public function getLabel(): string
    {
        return 'Approved';
    }

    public function getAllowedTransitions(): array
    {
        return [
            ExpenseClaim::STATUS_REIMBURSED,
        ];
    }

    public function markReimbursed(ExpenseClaim $claim, int $actorUserId, ?string $remarks = null): void
    {
        $this->assertNotSelfAction($claim, $actorUserId, 'reimburse');

        if ($claim->getReviewerUserId() === null) {
            $claim->setReviewerUserId($actorUserId);
        }
        if ($remarks !== null && trim($remarks) !== '') {
            $claim->setTreasurerRemarks(trim($remarks));
        }
        $claim->setReimbursedAt($this->nowTimestamp());
        $claim->setState(new ReimbursedState());
    }
}
