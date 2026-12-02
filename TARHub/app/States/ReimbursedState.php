<?php
/**
 * ReimbursedState
 *
 * Terminal claim state after bank/DuitNow payout is completed. Reimbursed claims
 * cannot be reopened or paid a second time.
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

final class ReimbursedState extends AbstractClaimState
{
    public function getName(): string
    {
        return ExpenseClaim::STATUS_REIMBURSED;
    }

    public function getLabel(): string
    {
        return 'Reimbursed';
    }

    public function getAllowedTransitions(): array
    {
        return [];
    }
}
