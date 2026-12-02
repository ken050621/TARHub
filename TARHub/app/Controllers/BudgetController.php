<?php
/**
 * BudgetController (Module 5 Page 2: Event Budget Allocation)
 *
 * Serves budget list view, event category breakdown JSON API, and
 * CSRF/Authorization/Transaction-protected allocation creation & updates.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Mappers\BudgetLineItemMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\SocietyAccountMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Services\BudgetAllocationService;
use App\Services\TreasuryDashboardService;
use Core\BaseController;
use Core\Database;
use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class BudgetController extends BaseController
{
    private BudgetAllocationService $budgetService;
    private TreasuryDashboardService $dashboardService;
    private EventBudgetMapper $budgetMapper;
    private BudgetLineItemMapper $lineMapper;
    private SocietyAccountMapper $accountMapper;
    private AuthorizationService $auth;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?BudgetAllocationService $budgetService = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->budgetMapper = new EventBudgetMapper($db);
        $this->lineMapper = new BudgetLineItemMapper($db);
        $this->budgetService = $budgetService ?? new BudgetAllocationService(
            $db,
            $this->accountMapper,
            $this->budgetMapper,
            $this->lineMapper,
            $this->auth
        );
        $this->dashboardService = new TreasuryDashboardService($db);
    }

    public function index(array $params = []): void
    {
        $allowedRoles = array_merge(AuthenticatedUser::FINANCE_OVERSIGHT_ROLES, [AuthenticatedUser::ROLE_COMMITTEE]);

        $this->executeProtectedHtmlPage(
            $this->auth,
            $allowedRoles,
            'view society event budgets',
            function (AuthenticatedUser $user, int $societyId): void {
                $budgetData = $this->budgetService->listBudgetsForSociety($societyId);
                $dash = $user->isFinanceOversightOfficer()
                    ? $this->dashboardService->getDashboardData($societyId)
                    : ['currentBalance' => null, 'pendingClaimsCount' => 0];

                $this->render('module5/budgets', [
                    'pageTitle'           => 'Event Budget Allocation — TARHub Module 5',
                    'activeNav'           => 'budgets',
                    'currentUser'         => $user,
                    'csrfToken'           => $this->csrfToken('budget_manage'),
                    'account'             => $budgetData['account'],
                    'currentBalance'      => $dash['currentBalance'],
                    'pendingClaimsCount'  => $dash['pendingClaimsCount'],
                    'budgetRows'          => $budgetData['budgets'],
                    'totalAllocated'      => $budgetData['totalAllocated'],
                    'totalCommitted'      => $budgetData['totalCommitted'],
                    'totalRemaining'      => $budgetData['totalRemaining'],
                    'unallocatedPool'     => $budgetData['unallocatedPool'],
                    'allocatedPoolPct'    => $budgetData['allocatedPoolPct'],
                    'spentOfAllocatedPct' => $budgetData['spentOfAllocatedPct'],
                    'searchPlaceholder'   => 'Search event budgets or approval refs...',
                ]);
            }
        );
    }

    public function detail(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $allowedRoles = array_merge(AuthenticatedUser::FINANCE_OVERSIGHT_ROLES, [AuthenticatedUser::ROLE_COMMITTEE]);
            $authCtx = $this->requireAuthenticatedSocietyUser(
                $this->auth,
                $allowedRoles,
                'view event budget details'
            );
            $user = $authCtx['user'];

            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid budget identifier.'], 400);
                return;
            }

            /** @var ?\App\Entities\EventBudget $budget */
            $budget = $this->budgetMapper->findById($id);
            if ($budget === null) {
                $this->json(['status' => 'error', 'message' => 'Event budget not found.'], 404);
                return;
            }

            $account = $this->accountMapper->findById($budget->getSocietyAccountId());
            $this->auth->requireSameSociety($user, $account?->getExternalSocietyId(), 'event budget');

            $this->budgetMapper->loadLineItems($budget, $this->lineMapper);
            $committedSpend = $this->budgetMapper->calculateCommittedSpend($budget);
            $remaining = Money::sub($budget->getAllocatedAmount(), $committedSpend);
            $catSpend = $this->budgetMapper->calculateCategorySpendMap($id);

            $lines = [];
            foreach ($budget->getLineItems() ?? [] as $line) {
                $lid = (int) $line->getId();
                $lines[] = [
                    'id'               => $lid,
                    'category_name'    => $line->getCategoryName(),
                    'allocated_amount' => $line->getAllocatedAmount(),
                    'committed_spend'  => $catSpend[$lid]['committed'] ?? '0.00',
                    'pending_spend'    => $catSpend[$lid]['pending'] ?? '0.00',
                ];
            }

            $this->json([
                'status'            => 'success',
                'id'                => (int) $budget->getId(),
                'budget_code'       => $budget->getBudgetCode(),
                'approval_ref'      => $budget->getApprovalRef(),
                'event_title'       => $budget->getEventTitleSnapshot(),
                'event_date'        => $budget->getEventDateSnapshot(),
                'venue'             => $budget->getVenueSnapshot(),
                'coordinator_name'  => $budget->getCoordinatorNameSnapshot(),
                'allocation_status' => $budget->getAllocationStatus(),
                'rationale'         => $budget->getRationale(),
                'allocated_amount'  => $budget->getAllocatedAmount(),
                'committed_spend'   => $committedSpend,
                'remaining_amount'  => $remaining,
                'line_items'        => $lines,
            ]);
        });
    }

    public function store(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($overrideInput, $method): void {
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('budget_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $budget = $this->budgetService->createBudget($input, $user);

            $this->json([
                'status'      => 'success',
                'message'     => 'Event budget allocation saved successfully.',
                'id'          => $budget->getId(),
                'budget_code' => $budget->getBudgetCode(),
            ], 201);
        });
    }

    public function update(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid budget identifier.'], 400);
                return;
            }

            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('budget_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $budget = $this->budgetService->updateBudgetAndCategories($id, $input, $user);

            $this->json([
                'status'           => 'success',
                'message'          => 'Event budget and category caps updated.',
                'id'               => $budget->getId(),
                'allocated_amount' => $budget->getAllocatedAmount(),
            ]);
        });
    }
}
