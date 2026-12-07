<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Security\AuthenticatedUser;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class SocietyAdvisorApprovalHandler extends AbstractApprovalHandler
{
    protected function stage(): string { return EventProposal::STAGE_ADVISOR; }
    protected function step(): string { return 'society_advisor'; }
    protected function roles(): array { return [AuthenticatedUser::ROLE_STAFF_ADVISOR]; }
    protected function nextStage(): string { return EventProposal::STAGE_FINANCE; }
}
