<?php
/**
 * HomeController (Module 5 MVC Foundation Entry Controller)
 *
 * Coordinates Mappers and Views for the Module 5 foundation verification
 * landing page, parameterized route demonstration, and 404 fallback.
 * Contains zero raw SQL queries.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Entities\ExpenseClaim;
use App\Mappers\BudgetLineItemMapper;
use App\Mappers\ClaimReceiptMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\SponsorshipMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use Core\BaseController;
use Core\Database;
use Core\Money;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class HomeController extends BaseController
{
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private BudgetLineItemMapper $lineItemMapper;
    private SponsorshipMapper $sponsorshipMapper;
    private ExpenseClaimMapper $claimMapper;
    private ClaimReceiptMapper $receiptMapper;
    private AuthorizationService $auth;

    public function __construct(Database $db, ?AuthorizationService $auth = null)
    {
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->budgetMapper = new EventBudgetMapper($db);
        $this->lineItemMapper = new BudgetLineItemMapper($db);
        $this->sponsorshipMapper = new SponsorshipMapper($db);
        $this->claimMapper = new ExpenseClaimMapper($db);
        $this->receiptMapper = new ClaimReceiptMapper($db);
        $this->auth = $auth ?? new AuthorizationService();
    }

    public function index(array $params = []): void
    {
        $this->executeProtectedHtmlPage(
            $this->auth,
            AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
            'view treasury foundation page',
            function (AuthenticatedUser $user, int $societyId): void {
                /** @var ?\App\Entities\SocietyAccount $account */
                $account = $this->accountMapper->findActiveByExternalSociety($societyId);
                $currentBalance = '0.00';
                $budgets = [];
                $sponsorships = [];

                if ($account !== null) {
                    $currentBalance = $this->accountMapper->calculateCurrentBalance($account);
                    $this->accountMapper->loadEventBudgets($account, $this->budgetMapper);
                    $this->accountMapper->loadSponsorships($account, $this->sponsorshipMapper);
                    $budgets = $account->getEventBudgets() ?? [];
                    $sponsorships = $account->getSponsorships() ?? [];

                    foreach ($budgets as $budget) {
                        $this->budgetMapper->loadLineItems($budget, $this->lineItemMapper);
                    }
                }

                /** @var array<int, ExpenseClaim> $claims */
                $claims = $this->claimMapper->findAll('submitted_at DESC, id DESC');
                $budgetIds = [];
                foreach ($budgets as $b) {
                    $budgetIds[(int) $b->getId()] = true;
                }

                $scopedClaims = [];
                $pendingClaimsCount = 0;
                $pendingClaimsTotal = '0.00';

                foreach ($claims as $claim) {
                    if (!isset($budgetIds[$claim->getEventBudgetId()])) {
                        continue;
                    }
                    $this->claimMapper->loadRelationships(
                        $claim,
                        $this->budgetMapper,
                        $this->lineItemMapper,
                        $this->receiptMapper
                    );
                    $scopedClaims[] = $claim;
                    if ($claim->isPendingReview()) {
                        $pendingClaimsCount++;
                        $pendingClaimsTotal = Money::add($pendingClaimsTotal, $claim->getAmount());
                    }
                }

                $totalAllocated = '0.00';
                $budgetSpendMap = [];
                foreach ($budgets as $budget) {
                    $totalAllocated = Money::add($totalAllocated, $budget->getAllocatedAmount());
                    $budgetId = $budget->getId();
                    if ($budgetId !== null) {
                        $budgetSpendMap[$budgetId] = $this->budgetMapper->calculateCommittedSpend($budget);
                    }
                }

                $this->render('module5/foundation', [
                    'pageTitle'          => 'Treasury Foundation — TARHub Module 5',
                    'activeNav'          => 'dashboard',
                    'currentUser'        => $user,
                    'account'            => $account,
                    'currentBalance'     => $currentBalance,
                    'totalAllocated'     => $totalAllocated,
                    'budgets'            => $budgets,
                    'budgetSpendMap'     => $budgetSpendMap,
                    'sponsorships'       => $sponsorships,
                    'claims'             => $scopedClaims,
                    'pendingClaimsCount' => $pendingClaimsCount,
                    'pendingClaimsTotal' => $pendingClaimsTotal,
                ]);
            }
        );
    }

    /**
     * Parameterized route GET /budgets/{id} returning hydrated Entity JSON.
     */
    public function budgetDetail(array $params = []): void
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

            $this->budgetMapper->loadLineItems($budget, $this->lineItemMapper);
            $committedSpend = $this->budgetMapper->calculateCommittedSpend($budget);
            $remaining = Money::sub($budget->getAllocatedAmount(), $committedSpend);

            $lines = [];
            foreach ($budget->getLineItems() ?? [] as $line) {
                $lines[] = [
                    'id'               => $line->getId(),
                    'category_name'    => $line->getCategoryName(),
                    'allocated_amount' => $line->getAllocatedAmount(),
                ];
            }

            $this->json([
                'status'           => 'success',
                'budget_code'      => $budget->getBudgetCode(),
                'event_title'      => $budget->getEventTitleSnapshot(),
                'allocated_amount' => $budget->getAllocatedAmount(),
                'committed_spend'  => $committedSpend,
                'remaining_amount' => $remaining,
                'line_items'       => $lines,
            ]);
        });
    }

    public function notFound(array $params = []): void
    {
        $user = $this->currentUser($this->auth);
        $this->render('errors/404', [
            'pageTitle'          => 'Page Not Found — TARHub',
            'activeNav'          => '',
            'currentUser'        => $user,
            'hasLayout'          => $user !== null,
            'requestedPath'      => (string) ($params['requestedPath'] ?? ''),
            'pendingClaimsCount' => 0,
        ], $user !== null ? 'layouts/main' : null, 404);
    }
}
