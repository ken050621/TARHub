<?php
/**
 * SponsorshipController (Module 5 Page 3: Sponsorship Management)
 *
 * Serves sponsorship registry using strict masked fields, records AES-256-GCM
 * encrypted partner details on create/update, logs cash tranches into the
 * treasury ledger, and restricts sensitive decryption strictly to Treasurer POST.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Controllers;

use App\Mappers\EventBudgetMapper;
use App\Mappers\SocietyAccountMapper;
use App\Mappers\SponsorshipMapper;
use App\Mappers\TreasuryTransactionMapper;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationService;
use App\Security\SocietyContextResolver;
use App\Services\SensitiveFinancialDataService;
use App\Services\SponsorshipService;
use App\Services\TreasuryDashboardService;
use Core\BaseController;
use Core\Database;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SponsorshipController extends BaseController
{
    private SponsorshipService $sponsorshipService;
    private TreasuryDashboardService $dashboardService;
    private SponsorshipMapper $sponsorshipMapper;
    private SocietyAccountMapper $accountMapper;
    private EventBudgetMapper $budgetMapper;
    private SensitiveFinancialDataService $sensitiveData;
    private AuthorizationService $auth;

    public function __construct(
        Database $db,
        ?AuthorizationService $auth = null,
        ?SponsorshipService $sponsorshipService = null
    ) {
        $this->auth = $auth ?? new AuthorizationService();
        $this->accountMapper = new SocietyAccountMapper($db);
        $this->budgetMapper = new EventBudgetMapper($db);
        $this->sponsorshipMapper = new SponsorshipMapper($db);
        $resolver = new SocietyContextResolver($this->budgetMapper, $this->accountMapper);
        $this->sensitiveData = new SensitiveFinancialDataService(null, $this->auth, $resolver);
        $this->sponsorshipService = $sponsorshipService ?? new SponsorshipService(
            $db,
            $this->accountMapper,
            $this->budgetMapper,
            $this->sponsorshipMapper,
            new TreasuryTransactionMapper($db),
            $this->auth,
            $this->sensitiveData
        );
        $this->dashboardService = new TreasuryDashboardService($db);
    }

    public function index(array $params = []): void
    {
        $this->executeProtectedHtmlPage(
            $this->auth,
            AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
            'view society sponsorship records',
            function (AuthenticatedUser $user, int $societyId): void {
                $data = $this->sponsorshipService->listSponsorshipsForSociety($societyId);
                $dash = $this->dashboardService->getDashboardData($societyId);

                $this->render('module5/sponsorships', [
                    'pageTitle'          => 'Sponsorship Management — TARHub Module 5',
                    'activeNav'          => 'sponsorships',
                    'currentUser'        => $user,
                    'csrfToken'          => $this->csrfToken('sponsorship_manage'),
                    'csrfDecryptToken'   => $this->csrfToken('sponsorship_decrypt'),
                    'account'            => $data['account'],
                    'currentBalance'     => $dash['currentBalance'],
                    'pendingClaimsCount' => $dash['pendingClaimsCount'],
                    'sponsorRows'        => $data['sponsorships'],
                    'events'             => $data['events'],
                    'totalPledged'       => $data['totalPledged'],
                    'cashCollected'      => $data['cashCollected'],
                    'cashPending'        => $data['cashPending'],
                    'inKindTotal'        => $data['inKindTotal'],
                    'cashPaidPct'        => $data['cashPaidPct'],
                    'inKindPct'          => $data['inKindPct'],
                    'cashPendingPct'     => $data['cashPendingPct'],
                    'searchPlaceholder'  => 'Search sponsors, tiers, or MOU refs...',
                ]);
            }
        );
    }

    public function detail(array $params = []): void
    {
        $this->executeProtected(function () use ($params): void {
            $authCtx = $this->requireAuthenticatedSocietyUser(
                $this->auth,
                AuthenticatedUser::FINANCE_OVERSIGHT_ROLES,
                'view sponsorship record details'
            );
            $user = $authCtx['user'];

            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid sponsorship identifier.'], 400);
                return;
            }

            /** @var ?\App\Entities\Sponsorship $sp */
            $sp = $this->sponsorshipMapper->findById($id);
            if ($sp === null) {
                $this->json(['status' => 'error', 'message' => 'Sponsorship record not found.'], 404);
                return;
            }

            $account = $this->accountMapper->findById($sp->getSocietyAccountId());
            $this->auth->requireSameSociety($user, $account?->getExternalSocietyId(), 'sponsorship record');

            $received = $sp->getContributionType() === 'cash'
                ? $this->sponsorshipMapper->calculateCollectedForSponsorship($id)
                : $sp->getInKindFulfilledAmount();

            $eventTitle = 'General Society Pool';
            if ($sp->getEventBudgetId() !== null) {
                $budget = $this->budgetMapper->findById($sp->getEventBudgetId());
                if ($budget !== null) {
                    $eventTitle = $budget->getEventTitleSnapshot();
                }
            }

            $this->json([
                'status'               => 'success',
                'id'                   => (int) $sp->getId(),
                'sponsor_code'         => $sp->getSponsorCode(),
                'organization_name'    => $sp->getOrganizationName(),
                'tier'                 => $sp->getTier(),
                'contribution_type'    => $sp->getContributionType(),
                'mou_reference'        => $sp->getMouReference(),
                'pledged_amount'       => $sp->getPledgedAmount(),
                'received_amount'      => $received,
                'payment_status'       => $sp->getPaymentStatus(),
                'due_date'             => $sp->getDueDate(),
                'event_title'          => $eventTitle,
                'liaison_name'         => $sp->getLiaisonName(),
                'liaison_email_masked' => $sp->getLiaisonEmailMasked(),
                'bank_name'            => $sp->getBankName(),
                'bank_account_masked'  => $sp->getBankAccountMasked(),
                'has_encrypted_data'   => $sp->hasEncryptedPayload(),
                'deliverables_notes'   => $sp->getDeliverablesNotes(),
                'can_decrypt'          => $user !== null && $user->isTreasurer() && $sp->hasEncryptedPayload(),
            ]);
        });
    }

    public function store(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($overrideInput, $method): void {
            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('sponsorship_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $sp = $this->sponsorshipService->createSponsorship($input, $user);

            $this->json([
                'status'              => 'success',
                'message'             => 'Sponsorship record saved with masked/encrypted sensitive details.',
                'id'                  => $sp->getId(),
                'sponsor_code'        => $sp->getSponsorCode(),
                'bank_account_masked' => $sp->getBankAccountMasked(),
            ], 201);
        });
    }

    public function update(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid sponsorship identifier.'], 400);
                return;
            }

            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('sponsorship_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $sp = $this->sponsorshipService->updateSponsorship($id, $input, $user);

            $this->json([
                'status'         => 'success',
                'message'        => 'Sponsorship record updated.',
                'id'             => $sp->getId(),
                'payment_status' => $sp->getPaymentStatus(),
            ]);
        });
    }

    public function recordPayment(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid sponsorship identifier.'], 400);
                return;
            }

            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('sponsorship_manage', $input, $method);

            $user = $this->auth->requireAuthenticated();
            $sp = $this->sponsorshipService->recordCashPayment(
                $id,
                (string) ($input['amount'] ?? '0'),
                (string) ($input['payment_channel'] ?? 'bank'),
                (string) ($input['external_reference'] ?? ''),
                $user
            );

            $this->json([
                'status'         => 'success',
                'message'        => 'Sponsorship cash inflow recorded into society ledger.',
                'id'             => $sp->getId(),
                'payment_status' => $sp->getPaymentStatus(),
            ]);
        });
    }

    public function decryptSensitive(array $params = [], ?array $overrideInput = null, ?string $method = null): void
    {
        $this->executeProtected(function () use ($params, $overrideInput, $method): void {
            $id = isset($params['id']) && ctype_digit((string) $params['id']) ? (int) $params['id'] : 0;
            if ($id <= 0) {
                $this->json(['status' => 'error', 'message' => 'Invalid sponsorship identifier.'], 400);
                return;
            }

            $input = $this->getRequestData($overrideInput);
            $this->verifyCsrfPost('sponsorship_decrypt', $input, $method);

            /** @var ?\App\Entities\Sponsorship $sp */
            $sp = $this->sponsorshipMapper->findById($id);
            if ($sp === null) {
                $this->json(['status' => 'error', 'message' => 'Sponsorship record not found.'], 404);
                return;
            }

            $user = $this->auth->requireAuthenticated();
            $decrypted = $this->sensitiveData->decryptSponsorshipSensitiveData($sp, $user);

            if (!headers_sent()) {
                header('Cache-Control: no-store, private');
            }
            $this->json([
                'status'            => 'success',
                'bank_name'         => $sp->getBankName(),
                'sensitive_details' => $decrypted,
            ]);
        });
    }
}
