<?php
/**
 * ClaimController (Module 5 Page 4: Expense Claims & Review Queue)
 *
 * Serves claim workspace, enforces ClaimWorkflowService / State Pattern
 * transitions, protects POST actions with CSRF + society-scoped RBAC, handles
 * multipart receipt uploads securely outside webroot, and performs authorized
 * on-demand payout bank decryption.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Mappers\ClaimStatusHistoryMapper;
use App\Mappers\EventBudgetMapper;
use App\Mappers\ExpenseClaimMapper;
use App\Mappers\SocietyAccountMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use App\Services\ClaimSubmissionAndPayoutService;
use App\Services\ClaimWorkflowService;
use App\Services\SensitiveFinancialDataService;
use App\Services\TreasuryDashboardService;
use Core\BaseController;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ClaimController extends BaseController
{
    private ClaimSubmissionAndPayoutService $claimService;
    private ClaimWorkflowService $workflow;
    private TreasuryDashboardService $dashboardService;
    private ExpenseClaimMapper $claimMapper;
    private SocietyContextResolver $societyResolver;
    private SensitiveFinancialDataService $sensitiveData;
    private AuthorizationService $auth;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?ClaimSubmissionAndPayoutService $claimService = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->claimMapper = new ExpenseClaimMapper($db);
        $budgetMapper = new EventBudgetMapper($db);
        $accountMapper = new SocietyAccountMapper($db);
        $this->societyResolver = new SocietyContextResolver($budgetMapper, $accountMapper);
        $this->sensitiveData = new SensitiveFinancialDataService(null, $this->auth, $this->societyResolver);
        $this->workflow = new ClaimWorkflowService(
            $db,
            $this->claimMapper,
            new ClaimStatusHistoryMapper($db),
            $this->auth,
            $this->societyResolver
        );
        $this->claimService = $claimService ?? new ClaimSubmissionAndPayoutService(
            $db,
            $this->auth,
            $this->workflow,
            null,
            $this->sensitiveData
        );
        $this->dashboardService = new TreasuryDashboardService($db);
    }

    public function index(array $params = []): void
    {
        $allowedRoles = array_merge(AuthenticatedUser::FINANCE_OVERSIGHT_ROLES, [AuthenticatedUser::ROLE_COMMITTEE]);

        $this->executeProtectedHtmlPage(
            $this->auth,
            $allowedRoles,
            'view expense claims',
            function (AuthenticatedUser $user, int $societyId): void {
                $workspace = $this->claimService->getWorkspaceData($societyId, $user);
                $dash = $user->isFinanceOversightOfficer()
                    ? $this->dashboardService->getDashboardData($societyId)
                    : ['currentBalance' => null];

                $requestedClaimCode = isset($_GET['claim']) ? trim((string) $_GET['claim']) : '';

                $this->render('module5/claims', [
                    'pageTitle'          => 'Expense Claims & Review — TARHub Module 5',
                    'activeNav'          => 'claims',
                    'currentUser'        => $user,
                    'csrfToken'          => $this->csrfToken('claim_manage'),
                    'csrfDecryptToken'   => $this->csrfToken('claim_decrypt'),
                    'account'            => $workspace['account'],
                    'currentBalance'     => $dash['currentBalance'],
                    'pendingClaimsCount' => $workspace['pendingCount'],
                    'claimViews'         => $workspace['claimViews'],
                    'budgets'            => $workspace['budgets'],
                    'stepper'            => $workspace['stepper'],
                    'initialClaimCode'   => $requestedClaimCode,
                    'searchPlaceholder'  => 'Filter claims by ID, student name, or event...',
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
                'view expense claim details'
            );
            $user = $authCtx['user'];

            $id = $this->parsePositiveId($params);

            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $this->claimMapper->findById($id);
            if ($claim === null) {
                $this->json(['status' => 'error', 'message' => 'Expense claim not found.'], 404);
                return;
            }

            $societyId = $this->societyResolver->resolveExternalSocietyIdForClaim($claim);
            $this->auth->requireSameSociety($user, $societyId, 'expense claim');

            if (!$user->isFinanceOversightOfficer() && $claim->getClaimantUserId() !== $user->getUserId()) {
                throw new AuthorizationException('You are not authorized to access another member\'s expense claim.');
            }

            $workspace = $this->claimService->getWorkspaceData((int) $societyId, $user);
            foreach ($workspace['claimViews'] as $view) {
                if ((int) $view['id'] === $id) {
                    $this->json(['status' => 'success', 'claim' => $view]);
                    return;
                }
            }

            $this->json(['status' => 'error', 'message' => 'Expense claim not found in active society.'], 404);
        });
    }

    public function store(array $params = [], ?array $overrideInput = null, ?array $overrideFile = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($overrideInput, $overrideFile, $method): void {
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $file = $overrideFile ?? ($_FILES['receipt'] ?? null);
            $requireHttp = $overrideFile === null || PHP_SAPI !== 'cli';

            $res = $this->claimService->submitClaim($input, $file, $user, $requireHttp);
            $claim = $res['claim'];

            $this->json([
                'status'                   => 'success',
                'message'                  => $res['category_overrun_warning']
                    ? 'Claim submitted (flagged with category overrun warning for Treasurer review).'
                    : 'Expense claim submitted cleanly.',
                'id'                       => $claim->getId(),
                'claim_code'               => $claim->getClaimCode(),
                'claim_status'             => $claim->getStatus(),
                'category_overrun_warning' => $res['category_overrun_warning'],
            ], 201);
        });
    }

    public function uploadReceipt(array $params = [], ?array $overrideInput = null, ?array $overrideFile = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $overrideFile, $method): void {
            $id = $this->parsePositiveId($params);

            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $file = $overrideFile ?? ($_FILES['receipt'] ?? null);
            $requireHttp = $overrideFile === null || PHP_SAPI !== 'cli';

            $result = $this->claimService->attachReceiptAndOptionalResubmit(
                $id,
                null,
                $file,
                $user,
                false,
                $requireHttp
            );

            $this->json([
                'status'     => 'success',
                'message'    => 'Receipt uploaded securely.',
                'receipt_id' => $result['receipt']?->getId(),
            ], 201);
        });
    }

    public function approve(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = $this->parsePositiveId($params);
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $remarks = isset($input['remarks']) ? (string) $input['remarks'] : null;
            $history = $this->claimService->approveWithBudgetGuard($id, $remarks, $user);

            $this->json([
                'status'    => 'success',
                'message'   => 'Expense claim approved.',
                'to_status' => $history->getToStatus(),
            ]);
        });
    }

    public function requestAmendment(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = $this->parsePositiveId($params);
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $this->claimMapper->findById($id);
            if ($claim === null) {
                $this->json(['status' => 'error', 'message' => 'Expense claim not found.'], 404);
                return;
            }

            $history = $this->workflow->requestAmendment($claim, (string) ($input['remarks'] ?? ''), $user);
            $this->json([
                'status'    => 'success',
                'message'   => 'Amendment requested from claimant.',
                'to_status' => $history->getToStatus(),
            ]);
        });
    }

    public function reject(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = $this->parsePositiveId($params);
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $this->claimMapper->findById($id);
            if ($claim === null) {
                $this->json(['status' => 'error', 'message' => 'Expense claim not found.'], 404);
                return;
            }

            $history = $this->workflow->reject($claim, (string) ($input['remarks'] ?? ''), $user);
            $this->json([
                'status'    => 'success',
                'message'   => 'Expense claim rejected.',
                'to_status' => $history->getToStatus(),
            ]);
        });
    }

    public function resubmit(array $params = [], ?array $overrideInput = null, ?array $overrideFile = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $overrideFile, $method): void {
            $id = $this->parsePositiveId($params);
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $file = $overrideFile ?? ($_FILES['receipt'] ?? null);
            $requireHttp = $overrideFile === null || PHP_SAPI !== 'cli';

            $res = $this->claimService->attachReceiptAndOptionalResubmit(
                $id,
                isset($input['note']) ? (string) $input['note'] : null,
                $file,
                $user,
                true,
                $requireHttp
            );

            $this->json([
                'status'    => 'success',
                'message'   => 'Amended claim resubmitted for review.',
                'to_status' => $res['history']?->getToStatus(),
            ]);
        });
    }

    public function reimburse(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = $this->parsePositiveId($params);
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $history = $this->claimService->reimburseWithLedgerOutflow(
                $id,
                (string) ($input['payment_channel'] ?? 'bank'),
                (string) ($input['external_reference'] ?? ''),
                isset($input['remarks']) ? (string) $input['remarks'] : null,
                $user
            );

            $this->json([
                'status'    => 'success',
                'message'   => 'Claim marked reimbursed and recorded in treasury ledger.',
                'to_status' => $history->getToStatus(),
            ]);
        });
    }

    public function decryptPayout(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = $this->parsePositiveId($params);
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('claim_decrypt', $input, $method);

            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $this->claimMapper->findById($id);
            if ($claim === null) {
                $this->json(['status' => 'error', 'message' => 'Expense claim not found.'], 404);
                return;
            }

            $user = $this->auth->requireAuthenticated();
            $accountNum = $this->sensitiveData->decryptClaimPayoutAccount($claim, $user);

            if (!headers_sent()) {
                header('Cache-Control: no-store, private');
            }
            $this->json([
                'status'         => 'success',
                'bank_name'      => $claim->getPayoutBankName(),
                'account_number' => $accountNum,
            ]);
        });
    }

    private function parsePositiveId(array $params): int
    {
        $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
        if ($id <= 0) {
            throw new \RuntimeException('Invalid claim identifier.');
        }
        return $id;
    }
}
