<?php
/**
 * ReportController (Module 5 Page 5: Financial Reconciliation & Reports)
 *
 * Serves consolidated & per-event P&L reports computed from real MySQL data,
 * dynamic scope JSON endpoint, formula-safe CSV export, and DSA role sign-offs.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use App\Services\ReconciliationService;
use App\Services\TreasuryDashboardService;
use Core\BaseController;
use Core\Database;
use Core\Money;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ReportController extends BaseController
{
    private ReconciliationService $reportService;
    private TreasuryDashboardService $dashboardService;
    private AuthorizationService $auth;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?ReconciliationService $reportService = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->reportService = $reportService ?? new ReconciliationService($db, $this->auth);
        $this->dashboardService = new TreasuryDashboardService($db);
    }

    public function index(array $params = []): void
    {
        $this->executeProtectedHtmlPage(
            $this->auth,
            AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
            'view society financial reconciliation reports',
            function (AuthenticatedUser $user, int $societyId): void {
                try {
                    $eventBudgetId = $this->parseScopeParameter($_GET['scope'] ?? 'consolidated');
                    $report = $this->reportService->getReconciliationReport($societyId, $eventBudgetId);
                } catch (InvalidArgumentException $e) {
                    $this->render('module5/auth_required', [
                        'pageTitle'   => 'Invalid Report Scope — TARHub Module 5',
                        'statusCode'  => 422,
                        'errorTitle'  => 'Invalid Reconciliation Scope',
                        'currentUser' => $user,
                        'message'     => $e->getMessage(),
                    ], null, 422);
                    return;
                }

                $dash = $this->dashboardService->getDashboardData($societyId);

                $this->render('module5/reports', [
                    'pageTitle'          => 'Financial Reconciliation & Reports — TARHub Module 5',
                    'activeNav'          => 'reports',
                    'currentUser'        => $user,
                    'csrfToken'          => $this->csrfToken('report_signoff'),
                    'account'            => $report['account'],
                    'currentBalance'     => $dash['currentBalance'],
                    'pendingClaimsCount' => $dash['pendingClaimsCount'],
                    'budgets'            => $report['budgets'],
                    'selectedScope'      => $eventBudgetId !== null ? (string) $eventBudgetId : 'consolidated',
                    'selectedBudget'     => $report['selectedBudget'],
                    'scopeReport'        => $report['scopeReport'],
                    'eventSummaries'     => $report['eventSummaries'],
                    'signoff'            => $report['signoff'],
                    'module4Status'      => $report['module4Status'],
                    'searchPlaceholder'  => 'Search reconciliation items or events...',
                ]);
            }
        );
    }

    public function scopeJson(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $authCtx = $this->requireAuthenticatedSocietyUser(
                $this->auth,
                AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
                'view financial reconciliation scope data'
            );
            $societyId = $authCtx['society_id'];
            $eventBudgetId = $this->parseScopeParameter($params['scope'] ?? 'consolidated');

            $report = $this->reportService->getReconciliationReport($societyId, $eventBudgetId);
            $sr = $report['scopeReport'];
            $selected = $report['selectedBudget'];
            $signoff = $report['signoff'];

            $this->json([
                'status'         => 'success',
                'scope'          => $eventBudgetId ?? 'consolidated',
                'scope_label'    => $selected !== null
                    ? $selected->getEventTitleSnapshot() . ' (' . $selected->getBudgetCode() . ')'
                    : 'All Semester Events (Consolidated · ' . ($report['account']?->getAcademicTerm() ?? '') . ')',
                'report_ref'     => $signoff?->getReportRef() ?? ('FIN-' . ($report['account']?->getSocietyCode() ?? 'SOC') . '-' . date('Y') . '-DRAFT'),
                'audit_status'   => $signoff?->getAuditStatus() ?? 'draft',
                'scope_report'   => $sr,
                'module4_status' => $report['module4Status'],
                'signoff'        => $signoff !== null ? [
                    'treasurer_name' => $signoff->getTreasurerNameSnapshot(),
                    'treasurer_at'   => $signoff->getTreasurerSignedAt(),
                    'president_name' => $signoff->getPresidentNameSnapshot(),
                    'president_at'   => $signoff->getPresidentSignedAt(),
                    'advisor_name'   => $signoff->getAdvisorNameSnapshot(),
                    'advisor_at'     => $signoff->getAdvisorSignedAt(),
                ] : null,
            ]);
        });
    }

    public function exportCsv(array $params = []): void
    {
        $this->executeProtected(function (): void {
            $authCtx = $this->requireAuthenticatedSocietyUser(
                $this->auth,
                AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
                'export society financial reconciliation CSV'
            );
            $societyId = $authCtx['society_id'];
            $eventBudgetId = $this->parseScopeParameter($_GET['scope'] ?? 'consolidated');

            $report = $this->reportService->getReconciliationReport($societyId, $eventBudgetId);
            $sr = $report['scopeReport'];
            $filename = 'tarhub-reconciliation-' . ($eventBudgetId ?? 'consolidated') . '.csv';

            if (!headers_sent()) {
                header('Content-Type: text/csv; charset=utf-8');
                header('Content-Disposition: attachment; filename="' . $filename . '"');
                header('X-Content-Type-Options: nosniff');
                header('Cache-Control: private, no-store');
            }

            $out = fopen('php://output', 'wb');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Section', 'Account / Category', 'Allocated/Budget (RM)', 'Actual/Committed (RM)', 'Remarks']);
            foreach ($sr['statement_lines'] ?? [] as $line) {
                fputcsv($out, [
                    $this->formatCsvSafeCell((string) $line['section']),
                    $this->formatCsvSafeCell((string) $line['label']),
                    $this->formatCsvSafeCell((string) $line['budget']),
                    $this->formatCsvSafeCell(Money::normalize((string) $line['actual'])),
                    $this->formatCsvSafeCell((string) $line['note']),
                ]);
            }
            fputcsv($out, ['Summary', 'Net Cash Surplus/(Deficit)', '-', $sr['net_cash_surplus'] ?? '0.00', 'Actual cash inflows minus outflows']);
            fputcsv($out, ['Summary', 'Net Committed Surplus/(Deficit)', '-', $sr['net_committed_surplus'] ?? '0.00', 'Actual cash inflows minus (outflows + approved unpaid claims)']);
            fclose($out);
        });
    }

    public function signOff(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($overrideInput, $method): void {
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('report_signoff', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $societyId = $user->getSocietyId();
            if ($societyId === null) {
                $this->json(['status' => 'error', 'message' => 'Society context is required to sign off reports.'], 403);
                return;
            }

            $eventBudgetId = $this->parseScopeParameter($input['scope'] ?? 'consolidated');
            $notes = isset($input['notes']) ? (string) $input['notes'] : null;

            $signoff = $this->reportService->signOffReport($societyId, $eventBudgetId, $notes, $user);

            $this->json([
                'status'       => 'success',
                'message'      => 'Reconciliation sign-off updated.',
                'report_ref'   => $signoff->getReportRef(),
                'audit_status' => $signoff->getAuditStatus(),
            ]);
        });
    }

    /**
     * Validate report scope uniformly: null for consolidated, positive int for event scope.
     */
    private function parseScopeParameter(mixed $raw): ?int
    {
        $clean = trim((string) $raw);
        if ($clean === '' || $clean === 'consolidated') {
            return null;
        }
        if (!ctype_digit($clean) || (int) $clean <= 0) {
            throw new InvalidArgumentException('Invalid reconciliation scope. Provide "consolidated" or a valid event budget ID.');
        }

        return (int) $clean;
    }
}
