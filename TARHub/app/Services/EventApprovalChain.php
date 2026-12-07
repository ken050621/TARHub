<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Security\AuthenticatedUser;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class EventApprovalChain
{
    private ApprovalHandler $first;

    public function __construct(ApprovalHandler $advisor, ApprovalHandler $finance, ApprovalHandler $studentAffairs)
    {
        $advisor->setNext($finance);
        $finance->setNext($studentAffairs);
        $this->first = $advisor;
    }

    public function review(EventProposal $proposal, AuthenticatedUser $actor, string $decision, ?string $remarks): string
    {
        return $this->first->handle($proposal, $actor, $decision, $remarks);
    }
}
