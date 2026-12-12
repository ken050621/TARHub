<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Controller\Api;

use App\DTO\Request\FinancialClearanceRequestDTO;
use App\DTO\Response\IfaResponseDTO;
use App\Entity\Treasury\ClearanceApiLog;
use App\Exception\WebException;
use App\Router\Route;
use App\Service\Treasury\BudgetAllocationService;

/**
 * Module 5 Exposed REST APIs (IFA Compliant):
 * - POST /api/v1/financial-clearance (idempotent via clearance_api_logs)
 * - GET  /api/v1/clearance-logs
 * - POST /api/v1/treasury/events/{eventId}/release-budget
 */
final readonly class TreasuryApiController extends ApiController
{
    #[Route('POST', '/api/v1/financial-clearance', apiKey: true)]
    public function financialClearance(): IfaResponseDTO
    {
        $body = $this->jsonBody();
        $reqId = $this->extractRequestId($body);

        try {
            $dto = FinancialClearanceRequestDTO::fromJson($body, $reqId);
            $result = (new BudgetAllocationService($this->em))->evaluateFinancialClearance($dto);
        } catch (WebException $e) {
            http_response_code($e->statusCode);
            return $this->fail($e->getMessage(), [], $reqId);
        }

        if ($result->decisionStatus !== 'approved') {
            return $this->fail($result->remarks, $result->toArray(), $reqId);
        }

        return $this->ok($result->toArray(), 'Financial clearance approved.', $reqId);
    }

    #[Route('GET', '/api/v1/clearance-logs', apiKey: true)]
    public function clearanceLogs(): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        /** @var list<ClearanceApiLog> $logs */
        $logs = $this->em->getRepository(ClearanceApiLog::class)->findBy([], ['createdAt' => 'DESC'], 50);

        $rows = [];
        foreach ($logs as $l) {
            $rows[] = [
                'request_id'                 => $l->getRequestId(),
                'society_id'                 => $l->getSocietyAccount()->getSociety()->getId(),
                'external_event_id'          => $l->getExternalEventId(),
                'requested_amount'           => $l->getRequestedAmount(),
                'available_balance_snapshot' => $l->getAvailableBalanceSnapshot(),
                'decision_status'            => $l->getDecisionStatus(),
                'remarks'                    => $l->getRemarks(),
                'created_at'                 => $l->getCreatedAt()->format('Y-m-d H:i:s'),
            ];
        }

        return $this->ok(['logs' => $rows], 'Clearance audit logs retrieved.', $reqId);
    }

    #[Route('POST', '/api/v1/treasury/events/{eventId}/release-budget', apiKey: true)]
    public function releaseBudget(string $eventId): IfaResponseDTO
    {
        $body = $this->jsonBody();
        $reqId = $this->extractRequestId($body);
        try {
            $data = (new BudgetAllocationService($this->em))->releaseEventBudget((int) $eventId);
        } catch (WebException $e) {
            http_response_code($e->statusCode);
            return $this->fail($e->getMessage(), [], $reqId);
        }
        return $this->ok($data, 'Uncommitted event budget released.', $reqId);
    }
}
