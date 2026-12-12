<?php

declare(strict_types=1);

namespace App\Controller;

use App\Core\InternalApiClient;
use App\Core\View;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Venue;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\SocietyAccount;
use App\Exception\WebException;
use App\Repository\ExpenseClaimRepository;
use App\Repository\SocietyAccountRepository;
use App\Repository\SocietyMembershipRepository;
use App\Entity\Discovery\Notification;
use App\Security\SessionManager;
use App\Service\Auth\SocietyService;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;

abstract readonly class Controller
{
    /**
     * @param array<string, mixed> $securityConfig
     */
    public function __construct(
        protected EntityManagerInterface $em,
        protected View $view,
        protected InternalApiClient $apiClient,
        protected array $securityConfig,
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    protected function render(string $template, array $data = [], ?string $layout = 'layout/base'): string
    {
        if (!array_key_exists('managedSocietiesCount', $data) || !array_key_exists('unreadCount', $data)) {
            $user = SessionManager::user();
            if ($user !== null) {
                /** @var SocietyMembershipRepository $memRepo */
                $memRepo = $this->em->getRepository(SocietyMembership::class);
                $data['managedSocietiesCount'] = count($memRepo->findApprovedSocietiesForUser($user['id'], true));
                $data['unreadCount'] = $this->unreadCount($user['id']);
            } else {
                $data['managedSocietiesCount'] = 0;
                $data['unreadCount'] = 0;
            }
        }
        return $this->view->render($template, $data, $layout);
    }

    protected function unreadCount(int $userId): int
    {
        return $this->em->getRepository(Notification::class)->count([
            'recipient' => $userId, 'channel' => 'in_app', 'isRead' => false,
        ]);
    }

    protected function redirect(string $url): null
    {
        header('Location: ' . $url);
        return null;
    }

    /**
     * @return array{id: int, name: string, email: string, student_id: string, account_role: string}
     */
    protected function requireUser(): array
    {
        $user = SessionManager::user();
        if ($user === null) {
            throw WebException::unauthorized();
        }
        return $user;
    }

    protected function postString(string $key, string $default = ''): string
    {
        return trim((string) ($_POST[$key] ?? $default));
    }

    protected function postInt(string $key, int $default = 0): int
    {
        return (int) ($_POST[$key] ?? $default);
    }

    protected function queryString(string $key, string $default = ''): string
    {
        return trim((string) ($_GET[$key] ?? $default));
    }

    protected function queryInt(string $key, int $default = 0): int
    {
        return (int) ($_GET[$key] ?? $default);
    }

    protected function isAjaxRequest(): bool
    {
        return strtolower((string) ($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '')) === 'xmlhttprequest';
    }

    /**
     * @param array<string, mixed> $payload
     */
    protected function jsonResponse(array $payload, int $status = 200): string
    {
        http_response_code($status);
        header('Content-Type: application/json; charset=utf-8');
        return json_encode($payload, JSON_THROW_ON_ERROR);
    }

    /**
     * Shared context for the Manage Society Portal left sidebar & Create Event modal.
     *
     * @param array{id: int, name: string, email: string, student_id: string, account_role: string} $user
     * @return array<string, mixed>
     */
    protected function buildPortalContext(array $user, Society $society): array
    {
        $sid = (int) $society->getId();
        $svc = new SocietyService($this->em);
        $managed = $svc->getManagedSocieties($user['id']);

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $myMem = $memRepo->findForUserAndSociety($user['id'], $sid);
        $isOwner = $user['account_role'] === 'admin' || ($myMem !== null && $myMem->isOwner());
        $roleLabel = $user['account_role'] === 'admin'
            ? 'Admin'
            : ($myMem !== null && $myMem->isOwner() ? 'Society Owner' : 'Co-Organizer');

        $pendingMembers = count($this->em->getRepository(SocietyMembership::class)->findBy([
            'society' => $society,
            'status'  => 'pending',
        ]));

        /** @var SocietyAccountRepository $accRepo */
        $accRepo = $this->em->getRepository(SocietyAccount::class);
        $acc = $accRepo->findOneBy(['society' => $society]);
        $liveBalance = '0.00';
        $pendingClaims = 0;
        if ($acc !== null) {
            $liveBalance = $acc->getOpeningBalance();
            $txs = $this->em->getRepository(\App\Entity\Treasury\TreasuryTransaction::class)->findBy(['societyAccount' => $acc]);
            foreach ($txs as $tx) {
                $liveBalance = $tx->getDirection() === 'inflow'
                    ? MoneyMath::add($liveBalance, $tx->getAmount())
                    : MoneyMath::sub($liveBalance, $tx->getAmount());
            }
            /** @var ExpenseClaimRepository $claimRepo */
            $claimRepo = $this->em->getRepository(ExpenseClaim::class);
            $pendingClaims = count($claimRepo->findByAccount($acc, 'submitted'))
                + count($claimRepo->findByAccount($acc, 'amendment_requested'));
        }

        return [
            'managed'        => $managed,
            'isOwner'        => $isOwner,
            'roleLabel'      => $roleLabel,
            'liveBalance'    => $liveBalance,
            'pendingClaims'  => $pendingClaims,
            'pendingMembers' => $pendingMembers,
            'venues'         => $this->em->getRepository(Venue::class)->findBy(['isActive' => true], ['name' => 'ASC']),
            'categories'     => $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
        ];
    }
}
