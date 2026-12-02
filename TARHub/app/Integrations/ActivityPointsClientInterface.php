<?php
/**
 * ActivityPointsClientInterface
 *
 * Isolated integration boundary for consuming Module 4 (Attendance, Activity
 * Points & Ticket Revenue) event data once teammates publish their API contract.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Integrations;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

interface ActivityPointsClientInterface
{
    /**
     * Query Module 4 status / contract metadata for event participation & ticketing.
     *
     * @return array{
     *     integrated: bool,
     *     status: string,
     *     ticket_revenue_supported: bool,
     *     ticket_revenue: string|null,
     *     participant_count: int|null,
     *     activity_points_Awarded: int|null,
     *     message: string
     * }
     */
    public function getEventSummary(int $externalEventId): array;

    /**
     * Return global integration status for Module 5 Financial Reports.
     *
     * @return array{integrated: bool, status: string, endpoint: string|null, message: string}
     */
    public function getIntegrationStatus(): array;
}
