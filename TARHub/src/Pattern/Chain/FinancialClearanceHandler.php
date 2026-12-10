<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Chain of Responsibility)
 */

namespace App\Pattern\Chain;

use App\Core\InternalApiClient;
use App\Exception\WebException;
use App\Utils\MoneyMath;

/**
 * Handler 3: Calls Module 5 idempotent POST /api/v1/financial-clearance before publishing.
 */
final class FinancialClearanceHandler extends AbstractProposalHandler
{
    public function __construct(private readonly InternalApiClient $apiClient)
    {
    }

    protected function process(ProposalContext $context): void
    {
        $event = $context->event;
        if (MoneyMath::cmp($event->getRequestedBudget(), '0.00') <= 0) {
            $context->clearanceStatus = 'zero_budget_cleared';
            return;
        }

        $resp = $this->apiClient->post('/api/v1/financial-clearance', [
            'request_id'          => 'M3-EVT-' . ($event->getId() ?? 'NEW') . '-' . substr(hash('sha256', $event->getTitle() . $event->getRequestedBudget()), 0, 8),
            'external_society_id' => (int) $event->getSociety()->getId(),
            'external_event_id'   => $event->getId(),
            'requested_amount'    => $event->getRequestedBudget(),
            'caller_module'       => 'module3',
        ]);

        if (($resp['status'] ?? 'E') !== 'S') {
            $msg = (string) ($resp['message'] ?? 'Financial clearance declined by Module 5.');
            throw WebException::conflict("Module 5 Financial Clearance failed: {$msg}");
        }

        $context->clearanceStatus = 'approved';
    }
}
