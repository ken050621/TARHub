<?php
/**
 * ApiController (Module 2 Financial Clearance API & Module 4 Integration Status)
 *
 * Exposes `POST /api/v1/financial-clearance` for Module 2 event funding checks,
 * logging every request and response into `clearance_api_logs`, and exposes
 * read-only audit/status endpoints without fabricating Module 4 data.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Integrations\FinancialClearanceService;
use App\Integrations\PendingActivityPointsClient;
use App\Mappers\SocietyAccountMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use Core\BaseController;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ApiController extends BaseController
{
    private FinancialClearanceService $clearanceService;
    private SocietyAccountMapper $accountMapper;
    private AuthorizationService $auth;
    /** @var array<string, mixed>|null */
    private ?array $securityConfig;

    /**
     * @param array<string, mixed>|null $securityConfig Optional config override for isolated tests.
     */
    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?FinancialClearanceService $clearanceService = null,
        ?array $securityConfig = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->clearanceService = $clearanceService ?? new FinancialClearanceService($db, $this->accountMapper);
        $this->securityConfig = $securityConfig;
    }

    public function financialClearance(array $params = [], ?array $overrideInput = null, ?string $suppliedToken = null): void
    {
        $this->executeProtected(function () use ($overrideInput, $suppliedToken): void {
            if (!headers_sent()) {
                header('Cache-Control: private, no-store');
            }

            $cfg = $this->loadSecurityConfig();
            $appEnv = strtolower(trim((string) ($cfg['app_env'] ?? 'production')));
            $requireToken = (bool) ($cfg['require_clearance_api_token'] ?? true);
            $expectedToken = trim((string) ($cfg['clearance_api_token'] ?? ''));

            $allowLocalUnauthenticated = ($requireToken === false && $appEnv === 'local' && $this->isLoopbackClient());

            if (!$allowLocalUnauthenticated) {
                if ($expectedToken === '') {
                    error_log('TARHub Clearance API blocked: clearance_api_token is not configured.');
                    $this->json([
                        'status'  => 'error',
                        'message' => 'Financial Clearance API authentication is not configured.',
                    ], 503);
                    return;
                }

                $token = $suppliedToken ?? trim((string) ($_SERVER['HTTP_X_TARHUB_SERVICE_TOKEN'] ?? ''));
                if ($token === '' || !hash_equals($expectedToken, $token)) {
                    $this->json([
                        'status'  => 'error',
                        'message' => 'Missing or invalid Module 2 service authentication token.',
                    ], 401);
                    return;
                }
            }

            $payload = $this->getRequestData($overrideInput);
            $result = $this->clearanceService->evaluateClearance($payload);

            $httpCode = match ($result['decision_status']) {
                'approved'           => 200,
                'insufficient_funds' => 409,
                'society_not_found'  => 404,
                'invalid_request'    => 422,
                default              => 400,
            };

            $this->json($result, $httpCode);
        });
    }

    public function clearanceLogs(array $params = []): void
    {
        $this->executeProtected(function (): void {
            if (!headers_sent()) {
                header('Cache-Control: private, no-store');
            }

            $authCtx = $this->requireAuthenticatedSocietyUser(
                $this->auth,
                AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
                'view financial clearance audit logs'
            );
            $user = $authCtx['user'];
            $societyId = $authCtx['society_id'];

            $account = $this->accountMapper->findActiveByExternalSociety($societyId);
            if ($account === null || $account->getId() === null) {
                $this->json(['status' => 'success', 'logs' => []]);
                return;
            }
            $this->auth->requireSameSociety($user, $account->getExternalSocietyId(), 'clearance audit logs');

            $logs = $this->clearanceService->getLogsForSociety((int) $account->getId());
            $rows = [];
            foreach ($logs as $log) {
                $rows[] = [
                    'request_id'                 => $log->getRequestId(),
                    'request_timestamp'          => $log->getRequestTimestamp(),
                    'external_society_id'        => $log->getExternalSocietyId(),
                    'external_event_id'          => $log->getExternalEventId(),
                    'requested_amount'           => $log->getRequestedAmount(),
                    'available_balance_snapshot' => $log->getAvailableBalanceSnapshot(),
                    'decision_status'            => $log->getDecisionStatus(),
                    'response_status'            => $log->getResponseStatus(),
                    'response_timestamp'         => $log->getResponseTimestamp(),
                    'caller_module'              => $log->getCallerModule(),
                    'remarks'                    => $log->getRemarks(),
                ];
            }

            $this->json(['status' => 'success', 'logs' => $rows]);
        });
    }

    public function module4Status(array $params = []): void
    {
        $client = new PendingActivityPointsClient();
        $this->json($client->getIntegrationStatus());
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSecurityConfig(): array
    {
        if ($this->securityConfig !== null) {
            return $this->securityConfig;
        }

        $secCfgPath = TARHUB_ROOT . '/config/security.php';
        if (!is_file($secCfgPath)) {
            return ['app_env' => 'production', 'require_clearance_api_token' => true, 'clearance_api_token' => ''];
        }

        $loaded = require $secCfgPath;
        return is_array($loaded) ? $loaded : ['app_env' => 'production', 'require_clearance_api_token' => true, 'clearance_api_token' => ''];
    }

    private function isLoopbackClient(): bool
    {
        if (!empty($_SERVER['HTTP_X_FORWARDED_FOR']) || !empty($_SERVER['HTTP_FORWARDED'])) {
            return false;
        }

        $remoteAddr = trim((string) ($_SERVER['REMOTE_ADDR'] ?? ''));
        if ($remoteAddr === '' && PHP_SAPI === 'cli') {
            return true;
        }

        return in_array($remoteAddr, ['127.0.0.1', '::1'], true);
    }
}
