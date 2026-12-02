<?php
/**
 * DashboardController (Module 5 Page 1: Treasury Dashboard)
 *
 * Displays live MySQL-backed cash balance, bank/petty cash breakdown,
 * allocated vs committed event spend, sponsorship inflows, pending claims,
 * monthly cashflow chart, active event cards, and recent ledger activity.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Services\TreasuryDashboardService;
use Core\BaseController;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class DashboardController extends BaseController
{
    private TreasuryDashboardService $dashboardService;
    private AuthorizationService $auth;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?TreasuryDashboardService $dashboardService = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->dashboardService = $dashboardService ?? new TreasuryDashboardService($db);
    }

    public function index(array $params = []): void
    {
        $this->executeProtectedHtmlPage(
            $this->auth,
            AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
            'view the society treasury dashboard',
            function (AuthenticatedUser $user, int $societyId): void {
                $data = $this->dashboardService->getDashboardData($societyId);

                $data['pageTitle'] = 'Treasury Dashboard — TARHub Module 5';
                $data['activeNav'] = 'dashboard';
                $data['currentUser'] = $user;
                $data['csrfToken'] = $this->csrfToken();
                $data['searchPlaceholder'] = 'Search events, sponsors, or claim IDs...';

                $this->render('module5/dashboard', $data);
            }
        );
    }
}
