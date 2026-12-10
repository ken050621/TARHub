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
        try {
            (new SocietyService($this->em, $this->apiClient))->adminReviewSociety(
                $admin['id'],
                (int) $id,
                $decision,
                in_array($decision, ['rejected', 'revision_requested'], true) ? $this->postString('remarks') : ''
            );
            SessionManager::flash('success', 'Society registration status updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/admin');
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
