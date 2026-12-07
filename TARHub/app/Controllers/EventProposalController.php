<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Services\EventProposalService;
use Core\BaseController;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventProposalController extends BaseController
{
    private EventProposalService $service;
    private AuthorizationService $auth;
    /** @var array<string, mixed>|null */
    private ?array $securityConfig;

    /** @param array<string, mixed>|null $securityConfig */
    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?EventProposalService $service = null,
        ?array $securityConfig = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->service = $service ?? new EventProposalService($db, auth: $this->auth);
        $this->securityConfig = $securityConfig;
    }

    public function index(array $params = []): void
    {
        $roles = [
            AuthenticatedUser::ROLE_COMMITTEE,
            AuthenticatedUser::ROLE_PRESIDENT,
            AuthenticatedUser::ROLE_STAFF_ADVISOR,
            AuthenticatedUser::ROLE_TREASURER,
            AuthenticatedUser::ROLE_FINANCE_OFFICER,
            AuthenticatedUser::ROLE_STUDENT_AFFAIRS,
            AuthenticatedUser::ROLE_HEP_OFFICER,
        ];
        $this->executeProtectedHtmlPage(
            $this->auth,
            $roles,
            'view society event proposals',
            function (AuthenticatedUser $user, int $societyId): void {
                $workspace = $this->service->listForSociety($societyId);
                $this->render('module2/events', [
                    'pageTitle' => 'Event Proposal & Approval — TARHub Module 2',
                    'activeNav' => 'events',
                    'currentUser' => $user,
                    'csrfToken' => $this->csrfToken('event_proposal_manage'),
                    'account' => $workspace['account'],
                    'proposals' => $workspace['proposals'],
                    'canSubmit' => $user->hasRole(AuthenticatedUser::ROLE_COMMITTEE, AuthenticatedUser::ROLE_PRESIDENT),
                    'searchPlaceholder' => 'Search event proposals...',
                ]);
            }
        );
    }

    public function store(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($overrideInput, $method): void {
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('event_proposal_manage', $input, $method);
            $proposal = $this->service->submit($input, $this->auth->requireAuthenticated());
            $this->json([
                'status' => 'success',
                'message' => 'Event proposal submitted for Society Advisor review.',
                'request_id' => $proposal->getRequestId(),
                'event_id' => $proposal->getId(),
                'proposal_status' => $proposal->getStatus(),
            ], 201);
        });
    }

    public function review(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid event proposal identifier.'], 400);
                return;
            }
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('event_proposal_manage', $input, $method);
            $result = $this->service->review($id, $input, $this->auth->requireAuthenticated());
            if ($result['clearance_blocked']) {
                $serviceUnavailable = $result['proposal']->getClearanceDecision() === 'service_unavailable';
                $this->json([
                    'status' => $serviceUnavailable ? 'clearance_service_unavailable' : 'insufficient_funds',
                    'message' => $serviceUnavailable
                        ? 'Financial clearance could not be completed. No approval was recorded; retry Finance review later.'
                        : 'Financial clearance was declined. The proposal remains pending Finance review.',
                    'proposal_status' => $result['proposal']->getStatus(),
                    'clearance_request_id' => $result['proposal']->getClearanceRequestId(),
                    'clearance_decision' => $result['proposal']->getClearanceDecision(),
                ], $serviceUnavailable ? 503 : 409);
                return;
            }
            $this->json([
                'status' => 'success',
                'message' => $input['decision'] === 'rejected' ? 'Event proposal rejected.' : 'Approval recorded.',
                'proposal_status' => $result['proposal']->getStatus(),
                'status_timestamp' => $result['proposal']->getStatusTimestamp(),
            ]);
        });
    }

    public function publicStatus(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            if (!headers_sent()) {
                header('Cache-Control: no-store');
            }
            $cfg = $this->loadSecurityConfig();
            $expected = trim((string) ($cfg['event_api_token'] ?? ''));
            if ($expected === '') {
                $this->json(['status' => 'error', 'message' => 'Event service authentication is not configured.'], 503);
                return;
            }
            $provided = trim((string) ($_SERVER['HTTP_X_TARHUB_SERVICE_TOKEN'] ?? ''));
            if ($provided === '' || !hash_equals($expected, $provided)) {
                $this->json(['status' => 'error', 'message' => 'Missing or invalid event service authentication token.'], 401);
                return;
            }
            $requestId = trim((string) ($params['requestId'] ?? ''));
            $result = $this->service->findPublicStatus($requestId);
            if ($result === null) {
                $this->json(['status' => 'error', 'message' => 'Event proposal not found.'], 404);
                return;
            }
            $this->json($result);
        });
    }

    /** @return array<string, mixed> */
    private function loadSecurityConfig(): array
    {
        if ($this->securityConfig !== null) {
            return $this->securityConfig;
        }
        $path = TARHUB_ROOT . '/config/security.php';
        if (!is_file($path)) {
            return [];
        }
        $config = require $path;
        return is_array($config) ? $config : [];
    }
}
