<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(403);
    exit('CLI execution only.');
}

define('TARHUB_ROOT', dirname(__DIR__));
require_once TARHUB_ROOT . '/core/Autoloader.php';
Core\Autoloader::register();

use App\Entities\EventProposal;
use App\Integrations\FinancialClearanceApiClient;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use App\Services\EventApprovalChain;
use App\Services\FinanceApprovalHandler;
use App\Services\SocietyAdvisorApprovalHandler;
use App\Services\StudentAffairsApprovalHandler;
use Core\Database;

function assertModule2(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function module2Chain(): EventApprovalChain
{
    $db = new Database([]);
    return new EventApprovalChain(
        new SocietyAdvisorApprovalHandler(),
        new FinanceApprovalHandler(new FinancialClearanceApiClient([
            'clearance_api_base_url' => 'https://finance.example.test',
            'clearance_api_token' => 'test-only-token',
            'clearance_api_timeout_seconds' => 2,
        ])),
        new StudentAffairsApprovalHandler()
    );
}

$proposal = new EventProposal();
$proposal->setId(11);
$proposal->setProposerUserId(100);
$proposal->setStatus(EventProposal::STAGE_ADVISOR);
$advisor = new AuthenticatedUser(101, AuthenticatedUser::ROLE_STAFF_ADVISOR, 'Advisor', 7);
$step = module2Chain()->review($proposal, $advisor, 'approved', null);
assertModule2($step === 'society_advisor', 'Advisor step was not handled.');
assertModule2($proposal->getStatus() === EventProposal::STAGE_FINANCE, 'Advisor approval did not advance to Finance.');

try {
    module2Chain()->review($proposal, $advisor, 'approved', null);
    throw new RuntimeException('An advisor unexpectedly handled the Finance step.');
} catch (AuthorizationException) {
}

$proposal->setStatus(EventProposal::STAGE_ADVISOR);
$self = new AuthenticatedUser(100, AuthenticatedUser::ROLE_STAFF_ADVISOR, 'Submitter', 7);
try {
    module2Chain()->review($proposal, $self, 'approved', null);
    throw new RuntimeException('A submitter unexpectedly approved their own proposal.');
} catch (AuthorizationException) {
}

$proposal->setStatus(EventProposal::STAGE_ADVISOR);
$step = module2Chain()->review($proposal, $advisor, 'rejected', 'Not suitable');
assertModule2($step === 'society_advisor', 'Advisor rejection was not handled.');
assertModule2($proposal->getStatus() === EventProposal::STATUS_REJECTED, 'Rejection did not end the workflow.');

$proposal->setStatus(EventProposal::STAGE_FINANCE);
$finance = new AuthenticatedUser(102, AuthenticatedUser::ROLE_TREASURER, 'Treasurer', 7);
$step = module2Chain()->review($proposal, $finance, 'rejected', 'Budget not supported');
assertModule2($step === 'finance', 'Finance step was not handled.');
assertModule2($proposal->getStatus() === EventProposal::STATUS_REJECTED, 'Finance rejection did not end the workflow.');

$proposal->setStatus(EventProposal::STAGE_HEP);
$hep = new AuthenticatedUser(103, AuthenticatedUser::ROLE_STUDENT_AFFAIRS, 'HEP Reviewer', 7);
$step = module2Chain()->review($proposal, $hep, 'approved', null);
assertModule2($step === 'student_affairs', 'Student Affairs step was not handled.');
assertModule2($proposal->getStatus() === EventProposal::STATUS_APPROVED, 'Final approval did not complete the workflow.');

echo "Module 2 approval chain checks passed.\n";
