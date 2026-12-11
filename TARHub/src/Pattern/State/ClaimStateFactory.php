<?php

declare(strict_types=1);

namespace App\Pattern\State;

use App\Exception\WebException;

final class ClaimStateFactory
{
    public static function forStatus(string $status): ClaimStateInterface
    {
        return match ($status) {
            'submitted'           => new SubmittedState(),
            'amendment_requested' => new AmendmentRequestedState(),
            'approved'            => new ApprovedState(),
            'rejected'            => new RejectedState(),
            'reimbursed'          => new ReimbursedState(),
            default               => throw WebException::unprocessable("Unknown claim state: {$status}"),
        };
    }
}
