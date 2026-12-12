<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 & 3 — Admin Console)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Treasury\SocietyAccount;
use App\Exception\WebException;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Auth\AuthService;
use App\Service\Auth\SocietyService;
use App\Service\Proposal\VenueService;
use App\Utils\MoneyMath;

final readonly class AdminController extends Controller
{
    #[Route('GET', '/admin', auth: true, roles: ['admin'])]
    public function index(): string
    {
        /** @var list<Society> $allSocieties */
        $allSocieties = $this->em->getRepository(Society::class)->findBy([], ['id' => 'DESC']);
        $submittedSocieties = array_values(array_filter(
            $allSocieties,
            static fn (Society $s): bool => $s->getStatus() !== 'draft'
        ));
        return $this->render('admin/index', [
            'pageTitle'  => 'TAR UMT Admin Console — TARHub',
            'users'      => $this->em->getRepository(User::class)->findBy([], ['id' => 'ASC']),
            'societies'  => $submittedSocieties,
            'accounts'   => $this->em->getRepository(SocietyAccount::class)->findBy([], ['id' => 'ASC']),
            'categories' => $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'venues'     => $this->em->getRepository(Venue::class)->findBy([], ['name' => 'ASC']),
            'events'     => $this->em->getRepository(Event::class)->findBy([], ['startTime' => 'DESC']),
        ]);
    }

    #[Route('POST', '/admin/users/{id}/status', auth: true, roles: ['admin'], csrf: true)]
    public function userStatus(string $id): null
    {
        try {
            (new AuthService($this->em))->setAccountStatus((int) $id, $this->postString('status'));
            SessionManager::flash('success', 'User account status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/societies/{id}/review', auth: true, roles: ['admin'], csrf: true)]
    public function reviewSociety(string $id): null
    {
        $admin = $this->requireUser();
        $decision = $this->postString('decision');
        $remarks = in_array($decision, ['rejected', 'revision_requested', 'deactivated'], true) ? $this->postString('remarks') : '';
        /** @var Society|null $existing */
        $existing = $this->em->find(Society::class, (int) $id);
        $previousStatus = $existing?->getStatus();

        try {
            $society = (new SocietyService($this->em))->adminReviewSociety(
                $admin['id'],
                (int) $id,
                $decision,
                $remarks
            );
            $this->notifySocietyCreator($society, $decision, $previousStatus, trim($remarks));
            SessionManager::flash('success', 'Society registration status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    private function notifySocietyCreator(Society $society, string $decision, ?string $previousStatus = null, string $remarks = ''): void
    {
        $name = $society->getName();

        if ($decision === 'deactivated') {
            $title = 'Society Deactivated';
            $message = "Your society '{$name}' has been deactivated by an administrator.";
            if ($remarks !== '') {
                $message .= " Admin note: {$remarks}";
            }
        } elseif ($decision === 'approved' && in_array($previousStatus, ['deactivated', 'inactive', 'suspended'], true)) {
            $title = 'Society Reactivated';
            $message = "Your society '{$name}' has been reactivated and is now live again.";
        } else {
            $decisionLabel = match ($decision) {
                'approved' => 'Approved',
                'rejected' => 'Rejected',
                'revision_requested' => 'Revision Requested',
                default => null,
            };
            if ($decisionLabel === null) {
                return;
            }

            $message = match ($decision) {
                'approved' => "Your society proposal '{$name}' has been approved. You can now manage your society from the Manage Society menu.",
                'revision_requested' => "Revision requested for your society proposal '{$name}'. Please update and resubmit it from My Proposals.",
                'rejected' => "Your society proposal '{$name}' was not approved. Check the feedback in My Proposals to edit and resubmit.",
                default => null,
            };
            if ($message === null) {
                return;
            }
            $title = "Society Proposal {$decisionLabel}";
        }

        try {
            $response = $this->apiClient->post('/api/v1/notifications/dispatch', [
                'targetType' => 'USERS',
                'userIds'    => [(int) $society->getOwner()->getId()],
                'title'      => $title,
                'message'    => $message,
            ]);
            if (($response['status'] ?? null) !== 'S') {
                error_log('TARHub society creator notification was not delivered: ' . (string) ($response['message'] ?? 'unknown API response'));
            }
        } catch (\Throwable $e) {
            error_log('TARHub society creator notification failed: ' . $e->getMessage());
        }
    }

    #[Route('POST', '/admin/accounts/{id}/pool', auth: true, roles: ['admin'], csrf: true)]
    public function setPoolCap(string $id): null
    {
        /** @var SocietyAccount|null $acc */
        $acc = $this->em->find(SocietyAccount::class, (int) $id);
        if ($acc !== null) {
            $acc->setSemesterPoolCap(MoneyMath::normalize($this->postString('semester_pool_cap', '5000.00')));
            $this->em->flush();
            SessionManager::flash('success', 'Society semester pool cap updated.');
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/categories', auth: true, roles: ['admin'], csrf: true)]
    public function addCategory(): null
    {
        $name = $this->postString('name');
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $name), '-'));
        if ($name !== '' && $this->em->getRepository(Category::class)->findOneBy(['slug' => $slug]) === null) {
            $this->em->persist(new Category($name, $slug));
            $this->em->flush();
            SessionManager::flash('success', 'Global category added.');
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/venues', auth: true, roles: ['admin'], csrf: true)]
    public function addVenue(): null
    {
        try {
            (new VenueService($this->em))->add(
                $this->postString('name'),
                $this->postString('building'),
                $this->postString('location', Society::DEFAULT_LOCATION),
                $this->postInt('capacity'),
            );
            SessionManager::flash('success', 'Campus venue added.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/venues/{id}/status', auth: true, roles: ['admin'], csrf: true)]
    public function venueStatus(string $id): null
    {
        try {
            (new VenueService($this->em))->setStatus((int) $id, $this->postString('status'));
            SessionManager::flash('success', 'Campus venue status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
    }

    #[Route('POST', '/admin/events/{id}/feature', auth: true, roles: ['admin'], csrf: true)]
    public function toggleFeatured(string $id): null
    {
        /** @var Event|null $ev */
        $ev = $this->em->find(Event::class, (int) $id);
        if ($ev !== null) {
            $ev->setFeatured(!$ev->isFeatured());
            $this->em->flush();
            SessionManager::flash('info', 'Featured event status toggled.');
        }
        return $this->redirect('/admin');
    }
}
