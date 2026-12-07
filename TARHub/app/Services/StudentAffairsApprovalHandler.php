<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Security\AuthenticatedUser;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class StudentAffairsApprovalHandler extends AbstractApprovalHandler
{
    protected function stage(): string { return EventProposal::STAGE_HEP; }
    protected function step(): string { return 'student_affairs'; }
    protected function roles(): array
    {
        return [AuthenticatedUser::ROLE_STUDENT_AFFAIRS, AuthenticatedUser::ROLE_HEP_OFFICER];
    }
    protected function nextStage(): string { return EventProposal::STATUS_APPROVED; }
}
