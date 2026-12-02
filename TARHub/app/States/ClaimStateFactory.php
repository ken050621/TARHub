<?php
/**
 * ClaimStateFactory
 *
 * Instantiates the concrete ClaimStateInterface object matching an
 * expense_claims.status enum value during entity hydration or initialization.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\States;

use App\Entities\ExpenseClaim;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class ClaimStateFactory
{
    public static function fromStatus(string $status): ClaimStateInterface
    {
        return match ($status) {
            ExpenseClaim::STATUS_SUBMITTED           => new SubmittedState(),
            ExpenseClaim::STATUS_AMENDMENT_REQUESTED => new AmendmentRequestedState(),
            ExpenseClaim::STATUS_APPROVED            => new ApprovedState(),
            ExpenseClaim::STATUS_REJECTED            => new RejectedState(),
            ExpenseClaim::STATUS_REIMBURSED          => new ReimbursedState(),
            default => throw new InvalidArgumentException('Unsupported claim status for state hydration: ' . $status),
        };
    }
}
