<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Security\AuthenticatedUser;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

interface ApprovalHandler
{
    public function setNext(?ApprovalHandler $next): void;
    public function handle(EventProposal $proposal, AuthenticatedUser $actor, string $decision, ?string $remarks): string;
}
