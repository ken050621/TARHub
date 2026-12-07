<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Integrations\FinancialClearanceApiException;
use App\Integrations\FinancialClearanceClientInterface;
use App\Security\AuthenticatedUser;
use Core\Money;
use DateTimeImmutable;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class FinanceApprovalHandler extends AbstractApprovalHandler
{
    private FinancialClearanceClientInterface $clearance;

    public function __construct(FinancialClearanceClientInterface $clearance)
    {
        $this->clearance = $clearance;
    }

    protected function stage(): string { return EventProposal::STAGE_FINANCE; }
    protected function step(): string { return 'finance'; }
    protected function roles(): array
    {
        return [AuthenticatedUser::ROLE_TREASURER, AuthenticatedUser::ROLE_FINANCE_OFFICER];
    }
    protected function nextStage(): string { return EventProposal::STAGE_HEP; }

    protected function beforeApproval(EventProposal $proposal, AuthenticatedUser $actor): bool
    {
        $account = $proposal->getSocietyAccount();
        if ($account === null) {
            throw new RuntimeException('Proposal society context could not be loaded.');
        }
        $requestId = 'M2-' . (int) $proposal->getId() . '-' . strtoupper(bin2hex(random_bytes(8)));
        $requestTimestamp = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $proposal->setClearanceRequestId($requestId);
        $proposal->setClearanceRequestTimestamp($requestTimestamp);
        try {
            $result = $this->clearance->evaluateClearance([
                'request_id' => $requestId,
                'request_timestamp' => $requestTimestamp,
                'external_society_id' => $account->getExternalSocietyId(),
                'external_event_id' => $proposal->getId(),
                'requested_amount' => Money::normalize($proposal->getRequestedAmount()),
                'caller_module' => 'module2',
            ]);
        } catch (FinancialClearanceApiException $e) {
            error_log('Module 2 Financial Clearance API failure (' . $e->getFailureType() . ').');
            $proposal->setClearanceDecision('service_unavailable');
            $proposal->setClearanceResponseTimestamp((new DateTimeImmutable())->format('Y-m-d H:i:s'));
            return false;
        }

        $proposal->setClearanceDecision((string) $result['decision_status']);
        $proposal->setClearanceResponseTimestamp((string) $result['response_timestamp']);
        if (($result['decision_status'] ?? '') !== 'approved') {
            return false;
        }
        return true;
    }
}
