<?php
/**
 * PendingActivityPointsClient
 *
 * Safe placeholder adapter for Module 4 Activity Points & Ticketing API.
 * Explicitly reports pending integration status without fabricating ticket
 * sales figures or calling unconfirmed external endpoints.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Integrations;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class PendingActivityPointsClient implements ActivityPointsClientInterface
{
    public function getEventSummary(int $externalEventId): array
    {
        return [
            'integrated'               => false,
            'status'                   => 'pending_module4_contract',
            'ticket_revenue_supported' => false,
            'ticket_revenue'           => null,
            'participant_count'        => null,
            'activity_points_Awarded'  => null,
            'message'                  => 'Module 4 Activity Points & Ticketing API contract is not yet confirmed.',
        ];
    }

    public function getIntegrationStatus(): array
    {
        return [
            'integrated' => false,
            'status'     => 'pending_module4_contract',
            'endpoint'   => null,
            'message'    => 'Awaiting Module 4 team API endpoint, authentication header, and ticket revenue schema.',
        ];
    }
}
