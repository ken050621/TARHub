<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — State Pattern)
 */

namespace App\Pattern\State;

use App\Entity\Treasury\ExpenseClaim;
use App\Exception\WebException;

abstract class AbstractClaimState implements ClaimStateInterface
{
    public function transition(ExpenseClaim $claim, string $targetStatus, int $actorUserId, string $remarks = ''): void
    {
        if (!in_array($targetStatus, $this->allowedNextStates(), true)) {
            throw WebException::conflict(
                "Invalid claim state transition from '{$this->getName()}' to '{$targetStatus}'."
            );
        }

        $isReviewAction = in_array($targetStatus, ['approved', 'rejected', 'amendment_requested', 'reimbursed'], true);
        if ($isReviewAction && (int) $claim->getClaimant()->getId() === $actorUserId) {
            throw WebException::forbidden('Non-self review rule: you cannot approve, reject, or reimburse your own claim.');
        }

        $claim->setStatus($targetStatus);
        if ($remarks !== '') {
            $claim->setReviewerRemarks($remarks);
        }
    }
}
