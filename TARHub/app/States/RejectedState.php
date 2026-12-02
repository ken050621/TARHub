<?php
/**
 * RejectedState
 *
 * Terminal claim state. Rejected claims cannot be approved, reimbursed, or reopened.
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

final class RejectedState extends AbstractClaimState
{
    public function getName(): string
    {
        return ExpenseClaim::STATUS_REJECTED;
    }

    public function getLabel(): string
    {
        return 'Rejected';
    }

    public function getAllowedTransitions(): array
    {
        return [];
    }
}
