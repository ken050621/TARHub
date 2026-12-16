<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 1) */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\DTO\Request\CreateSocietyRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyApprovalLog;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\SocietyBookmark;
use App\Entity\Proposal\Event;
use App\Exception\WebException;
use App\Repository\EventRepository;
use App\Repository\SocietyRepository;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Auth\SocietyService;
use App\Service\Discovery\DiscoveryService;
use App\Service\Discovery\DirectoryCategory;
use App\Service\Discovery\SocietyProfileService;

final readonly class SocietyController extends Controller
{
    #[Route('GET', '/societies')]
    public function index(): string
    {
        $q = $this->queryString('q');
        $location = $this->queryString('location');
        $location = $location === '' ? DiscoveryService::ALL_LOCATIONS : $location;
        $locationFilter = strcasecmp($location, 'Online Events') === 0 ? 'online' : $location;
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $all = $socRepo->findApprovedOrdered();
        $category = $this->queryString('category');
        $categories = $this->em->getRepository(\App\Entity\Discovery\Category::class)->findBy([], ['name' => 'ASC']);
        $societies = array_values(array_filter(
            $all,
            static fn (Society $s): bool => mb_stripos($s->getName() . ' ' . $s->getDescription() . ' ' . $s->getCategory(), $q, 0, 'UTF-8') !== false
                && ($category === '' || DirectoryCategory::matches($category, $s->getCategory()))
                && DiscoveryService::matchesPlace($s->getLocation(), $locationFilter)
        ));

        $viewer = SessionManager::user();
        $savedSocietyIds = [];
        if ($viewer !== null) {
            /** @var list<SocietyBookmark> $bms */
            $bms = $this->em->getRepository(SocietyBookmark::class)->findBy(['user' => $viewer['id']]);
            $savedSocietyIds = array_map(static fn (SocietyBookmark $b): int => (int) $b->getSociety()->getId(), $bms);
        }

        $perPage = 12;
        $totalItems = count($societies);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min($totalPages, $this->queryInt('page', 1)));
        $pagedSocieties = array_slice($societies, ($page - 1) * $perPage, $perPage);

        return $this->render('society/index', [
            'pageTitle'       => 'Campus Societies — TARHub',
            'societies'       => $pagedSocieties,
            'page'            => $page,
            'totalPages'      => $totalPages,
            'totalItems'      => $totalItems,
            'perPage'         => $perPage,
            'savedSocietyIds' => $savedSocietyIds,
            'category'        => $category,
            'categories'      => $categories,
            'q'               => $q,
            'location'        => $location,
        ]);
    }

    #[Route('POST', '/societies/{id}/bookmark', auth: true, csrf: true)]
    public function bookmark(string $id): ?string
    {
        $user = $this->requireUser();
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, (int) $id);
        if ($society === null || $society->getStatus() !== 'approved') {
            throw WebException::notFound('Society not found.');
        }
        $repo = $this->em->getRepository(SocietyBookmark::class);
        $existing = $repo->findOneBy(['user' => $user['id'], 'society' => $society]);
        if ($existing !== null) {
            $this->em->remove($existing);
            $saved = false;
        } else {
            /** @var User $userEntity */
            $userEntity = $this->em->getReference(User::class, $user['id']);
            $this->em->persist(new SocietyBookmark($userEntity, $society));
            $saved = true;
        }
        $this->em->flush();

        if (str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')) {
            return $this->jsonResponse(['saved' => $saved, 'societyId' => (int) $id]);
        }
        SessionManager::flash('info', $saved ? 'Society saved.' : 'Removed from saved societies.');
        return $this->redirect('/societies/' . (int) $id);
    }

    #[Route('GET', '/societies/create', auth: true)]
    public function showCreate(): string
    {
        $this->requireUser();
        return $this->render('society/create', [
            'pageTitle'    => 'Start a Society — TARHub',
            'categories'   => SocietyService::SUGGESTED_CATEGORIES,
            'wizardLayout' => true,
        ]);
    }

    #[Route('GET', '/societies/proposals', auth: true)]
    public function proposals(): string
    {
        $user = $this->requireUser();
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $mySocieties = $socRepo->findByOwner($user['id']);

        $logsBySociety = [];
        foreach ($mySocieties as $s) {
            $logsBySociety[(int) $s->getId()] = $this->em->getRepository(SocietyApprovalLog::class)->findBy(
                ['society' => $s],
                ['createdAt' => 'DESC']
            );
        }

        return $this->render('society/proposals', [
            'pageTitle'     => 'My Society Proposals — TARHub',
            'proposals'     => $mySocieties,
            'logsBySociety' => $logsBySociety,
            'statusFilter'  => $this->queryString('status', 'all'),
        ]);
    }

    #[Route('POST', '/societies/create', auth: true, csrf: true)]
    public function createDraft(): null
    {
        $user = $this->requireUser();
        try {
            $dto = CreateSocietyRequestDTO::fromPost($_POST, $user['id']);
            (new SocietyService($this->em, $this->apiClient))->createDraft($dto, $_FILES['cover_photo'] ?? null);
            SessionManager::flash('success', $dto->submitNow
                ? 'Society proposal submitted for Admin approval! Track its status below.'
                : 'Society saved as draft. Submit it for Admin approval whenever you are ready.');
            return $this->redirect('/societies/proposals');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
            return $this->redirect('/societies/create');
        }
    }

    #[Route('POST', '/societies/{id}/submit', auth: true, csrf: true)]
    public function submitDraft(string $id): null
    {
        $user = $this->requireUser();
        try {
            (new SocietyService($this->em, $this->apiClient))->submitDraftForApproval($user['id'], (int) $id);
            SessionManager::flash('success', 'Society proposal submitted for Admin review.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/societies/proposals');
    }

    #[Route('POST', '/societies/{id}/unsubmit', auth: true, csrf: true)]
    public function unsubmitProposal(string $id): null
    {
        $user = $this->requireUser();
        try {
            (new SocietyService($this->em, $this->apiClient))->unsubmitProposal($user['id'], (int) $id);
            SessionManager::flash('info', 'Proposal moved back to Draft. You can now edit and resubmit anytime.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/societies/proposals');
    }

    #[Route('GET', '/societies/{id}/edit', auth: true)]
    public function editDraft(string $id): string
    {
        $user = $this->requireUser();
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, (int) $id);
        if ($society === null || (int) $society->getOwner()->getId() !== $user['id']) {
            throw WebException::forbidden('Only the society creator can edit this draft.');
        }
        if (!$society->canEditProposal()) {
            throw WebException::conflict('Unsubmit this proposal back to Draft before editing.');
        }

        return $this->render('society/create', [
            'pageTitle'      => 'Edit Draft — ' . $society->getName(),
            'categories'     => SocietyService::SUGGESTED_CATEGORIES,
            'editingSociety' => $society,
            'wizardLayout'   => true,
        ]);
    }

    #[Route('POST', '/societies/{id}/edit', auth: true, csrf: true)]
    public function updateDraft(string $id): null
    {
        $user = $this->requireUser();
        try {
            $dto = CreateSocietyRequestDTO::fromPost($_POST, $user['id']);
            (new SocietyService($this->em, $this->apiClient))->updateDraft($user['id'], (int) $id, $dto, $_FILES['cover_photo'] ?? null);
            SessionManager::flash('success', $dto->submitNow
                ? 'Updated proposal submitted for Admin review!'
                : 'Draft changes saved.');
            return $this->redirect('/societies/proposals');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
            return $this->redirect('/societies/' . (int) $id . '/edit');
        }
    }

    #[Route('POST', '/societies/{id}/delete', auth: true, csrf: true)]
    public function deleteDraft(string $id): null
    {
        $user = $this->requireUser();
        try {
            (new SocietyService($this->em, $this->apiClient))->deleteDraft($user['id'], (int) $id);
            SessionManager::flash('info', 'Society draft deleted.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/societies/proposals');
    }

    #[Route('GET', '/societies/{id}')]
    public function detail(string $id): string
    {
        /** @var Society|null $society */
        $society = $this->em->find(Society::class, (int) $id);
        if ($society === null || $society->getStatus() !== 'approved') {
            throw WebException::notFound('Approved society not found.');
        }

        $ctx = (new SocietyProfileService($this->em))->buildDetailContext(
            $society,
            SessionManager::user(),
            $this->queryString('tab', 'about')
        );
        $ctx['eventsFilter'] = $this->queryString('filter', 'all');
        return $this->render('society/detail', $ctx);
    }

    #[Route('POST', '/societies/{id}/reviews', auth: true, csrf: true)]
    public function saveReview(string $id): null
    {
        $user = $this->requireUser();
        try {
            $created = (new SocietyProfileService($this->em))->upsertReview(
                $user['id'],
                (int) $id,
                $this->postInt('rating', 0),
                $this->postString('comment')
            );
            SessionManager::flash('success', $created ? 'Thanks for rating this society!' : 'Your review has been updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/societies/' . (int) $id . '?tab=ratings#write-review');
    }

    #[Route('POST', '/societies/{id}/reviews/{reviewId}/delete', auth: true, csrf: true)]
    public function deleteReview(string $id, string $reviewId): null
    {
        $user = $this->requireUser();
        try {
            (new SocietyProfileService($this->em))->deleteReview(
                $user['id'],
                $user['account_role'] === 'admin',
                (int) $id,
                (int) $reviewId
            );
            SessionManager::flash('info', 'Your review was deleted.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/societies/' . (int) $id . '?tab=ratings');
    }

    #[Route('POST', '/societies/{id}/join', auth: true, csrf: true)]
    public function join(string $id): null
    {
        $user = $this->requireUser();
        try {
            (new SocietyService($this->em, $this->apiClient))->applyMembership($user['id'], (int) $id);
            SessionManager::flash('success', 'Join request sent! Status: Pending approval by Society Owner.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/societies/' . (int) $id);
    }

    #[Route('GET', '/manage', auth: true)]
    public function manageIndex(): null
    {
        $user = $this->requireUser();
        $managed = (new SocietyService($this->em))->getManagedSocieties($user['id']);
        if ($managed === []) {
            SessionManager::flash('info', 'Create a society and wait for Admin approval to unlock the Manage Society portal.');
            return $this->redirect('/societies/create');
        }
        return $this->redirect('/manage/' . (int) $managed[0]->getId());
    }

    #[Route('GET', '/manage/{societyId}', auth: true)]
    public function managePortal(string $societyId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $svc = new SocietyService($this->em);
        $myRole = $svc->assertOrganizer($user['id'], $sid);

        /** @var Society $society */
        $society = $myRole->getSociety();
        $managed = $svc->getManagedSocieties($user['id']);
        $roster = $this->em->getRepository(SocietyMembership::class)->findBy(['society' => $society], ['joinedAt' => 'DESC']);
        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $events = $eventRepo->findBySociety($society);
        $earningsResp = $this->apiClient->get("/api/v1/tickets/society-earnings/{$sid}");

        return $this->render('society/manage', [
            'pageTitle'     => 'Manage ' . $society->getName() . ' — TARHub',
            'society'       => $society,
            'managed'       => $managed,
            'myRole'        => $myRole,
            'roster'        => $roster,
            'events'        => $events,
            'categories'    => SocietyService::SUGGESTED_CATEGORIES,
            'albumPhotos'   => (new SocietyProfileService($this->em))->getAlbumPhotos($society),
            'activeSection' => $this->queryString('section', 'roster'),
            'earningsTotal' => (string) ($earningsResp['data']['totalEarnings'] ?? '0.00'),
            'portalCtx'     => $this->buildPortalContext($user, $society),
        ]);
    }

    #[Route('POST', '/manage/{societyId}/profile', auth: true, csrf: true)]
    public function updateProfile(string $societyId): null
    {
        return $this->runManageAction((int) $societyId, 'profile', 'Society details updated and published live.',
            fn (int $uid, int $sid) => (new SocietyProfileService($this->em))->updateApprovedProfile($uid, $sid, $_POST, $_FILES['cover_photo'] ?? null));
    }

    #[Route('POST', '/manage/{societyId}/photos', auth: true, csrf: true)]
    public function uploadAlbumPhoto(string $societyId): null
    {
        return $this->runManageAction((int) $societyId, 'photos', 'Photos added to society album!',
            fn (int $uid, int $sid) => (new SocietyProfileService($this->em))->uploadAlbumPhotos($uid, $sid, $_FILES['album_photos'] ?? null, $this->postString('album_title'), $this->postString('caption')));
    }

    #[Route('POST', '/manage/{societyId}/photos/{photoId}/delete', auth: true, csrf: true)]
    public function deleteAlbumPhoto(string $societyId, string $photoId): null
    {
        return $this->runManageAction((int) $societyId, 'photos', 'Photo removed from society album.',
            fn (int $uid, int $sid) => (new SocietyProfileService($this->em))->deleteAlbumPhoto($uid, $sid, (int) $photoId));
    }

    #[Route('POST', '/manage/{societyId}/settings', auth: true, csrf: true)]
    public function updateManagementSettings(string $societyId): null
    {
        return $this->runManageAction((int) $societyId, 'roles', 'Society capacity and committee roles updated.',
            fn (int $uid, int $sid) => (new SocietyService($this->em))->updateSocietySettings($uid, $sid, $_POST));
    }

    #[Route('POST', '/manage/{societyId}/members/{memberId}/role', auth: true, csrf: true)]
    public function assignCommitteeRole(string $societyId, string $memberId): null
    {
        return $this->runManageAction((int) $societyId, 'roster', 'Committee role updated.',
            fn (int $uid, int $sid) => (new SocietyService($this->em))->assignCommitteeRole($uid, (int) $memberId, $this->postString('member_role'), $sid));
    }

    #[Route('POST', '/manage/{societyId}/members/{memberId}/review', auth: true, csrf: true)]
    public function reviewMember(string $societyId, string $memberId): null
    {
        return $this->runManageAction((int) $societyId, 'roster', 'Member application updated.',
            fn (int $uid, int $sid) => (new SocietyService($this->em, $this->apiClient))->reviewMembership($uid, (int) $memberId, $this->postString('decision'), $sid));
    }

    #[Route('POST', '/manage/{societyId}/members/{memberId}/co-organizer', auth: true, csrf: true)]
    public function toggleCoOrganizer(string $societyId, string $memberId): null
    {
        $grant = $this->postString('grant') === '1';
        return $this->runManageAction((int) $societyId, 'roster', $grant ? 'Appointed as Co-Organizer.' : 'Co-Organizer role revoked.',
            fn (int $uid, int $sid) => (new SocietyService($this->em))->setCoOrganizer($uid, (int) $memberId, $grant, $sid));
    }

    private function runManageAction(int $societyId, string $section, string $successMsg, callable $action): null
    {
        $user = $this->requireUser();
        try {
            $action($user['id'], $societyId);
            SessionManager::flash('success', $successMsg);
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $societyId . ($section === 'roster' ? '' : '?section=' . $section));
    }
}
