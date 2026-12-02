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

    public function __construct(Database $db)
    {
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->budgetMapper = new EventBudgetMapper($db);
        $this->lineItemMapper = new BudgetLineItemMapper($db);
        $this->sponsorshipMapper = new SponsorshipMapper($db);
        $this->claimMapper = new ExpenseClaimMapper($db);
        $this->receiptMapper = new ClaimReceiptMapper($db);
    }

    public function index(array $params = []): void
    {
        $this->startSecureSession();

        /** @var ?\App\Entities\SocietyAccount $account */
        $account = $this->accountMapper->findActiveByExternalSociety(101);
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
        $pendingClaimsCount = 0;
        $pendingClaimsTotal = '0.00';

        foreach ($claims as $claim) {
            $this->claimMapper->loadRelationships(
                $claim,
                $this->budgetMapper,
                $this->lineItemMapper,
                $this->receiptMapper
            );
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
            'account'            => $account,
            'currentBalance'     => $currentBalance,
            'totalAllocated'     => $totalAllocated,
            'budgets'            => $budgets,
            'budgetSpendMap'     => $budgetSpendMap,
            'sponsorships'       => $sponsorships,
            'claims'             => $claims,
            'pendingClaimsCount' => $pendingClaimsCount,
            'pendingClaimsTotal' => $pendingClaimsTotal,
        ]);
    }

    /**
     * Demonstrate parameterized route GET /budgets/{id} returning hydrated Entity JSON.
     */
    public function budgetDetail(array $params = []): void
    {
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
    }

    public function notFound(array $params = []): void
    {
        $this->render('errors/404', [
            'pageTitle'          => 'Page Not Found — TARHub',
            'activeNav'          => '',
            'requestedPath'      => (string) ($params['requestedPath'] ?? ''),
            'pendingClaimsCount' => 0,
        ], 'layouts/main', 404);
    }
}
