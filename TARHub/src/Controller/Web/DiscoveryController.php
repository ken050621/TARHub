<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Discovery\Bookmark;
use App\Entity\Discovery\SocietyBookmark;
use App\Entity\Discovery\Category;
use App\Entity\Discovery\EventComment;
use App\Entity\Discovery\EventReview;
use App\Entity\Discovery\Notification;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\Registration;
use App\Exception\WebException;
use App\Repository\RegistrationRepository;
use App\Repository\SocietyMembershipRepository;
use App\Repository\SocietyRepository;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Discovery\DiscoveryService;
use App\Service\Discovery\EventVisibility;

final readonly class DiscoveryController extends Controller
{
    #[Route('GET', '/')]
    public function guestHome(): ?string
    {
        if (SessionManager::user() !== null) {
            return $this->redirect('/home');
        }

        $service = new DiscoveryService($this->em, $this->apiClient);
        $allEvents = $service->searchPublishedEvents();
        /** @var list<Category> $categories */
        $categories = $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']);

        $now = Clock::now()->format('Y-m-d H:i');
        $upcoming = array_values(array_filter($allEvents, static fn (array $e): bool => ($e['startTime'] ?? '') >= $now));
        $inPerson = DiscoveryService::filterEvents($upcoming, mode: 'on-campus', location: 'TARUMT');
        $online = DiscoveryService::filterEvents($upcoming, mode: 'online');

        return $this->render('discovery/guest_home', [
            'pageTitle'  => 'TARHub — TAR UMT Campus Events & Societies',
            'inPerson'   => $inPerson,
            'online'     => $online,
            'categories' => $categories,
        ]);
    }

    #[Route('GET', '/home', auth: true)]
    public function userHome(): string
    {
        $authUser = $this->requireUser();
        $service = new DiscoveryService($this->em, $this->apiClient);
        $allEvents = $service->searchPublishedEvents(viewerId: $authUser['id']);
        $now = Clock::now();
        $currentMinute = $now->format('Y-m-d H:i');
        $upcoming = array_values(array_filter($allEvents, static fn (array $event): bool => ($event['startTime'] ?? '') >= $currentMinute));
        $feeds = $service->personalizeFeeds($authUser['id'], $upcoming);
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $regs = $regRepo->findByUser($authUser['id']);
        $going = [];
        $past = [];
        $visibility = new EventVisibility($this->em);
        foreach ($regs as $r) {
            if ($r->getStatus() !== 'confirmed' || !$visibility->isVisible($r->getEvent(), $authUser['id'])) {
                continue;
            }
            if ($r->getEvent()->getEndTime() < $now) {
                $past[] = $r->getEvent();
            } else {
                $going[] = $r->getEvent();
            }
        }

        /** @var list<Bookmark> $bookmarks */
        $bookmarks = $this->em->getRepository(Bookmark::class)->findBy(['user' => $authUser['id']], ['createdAt' => 'DESC']);
        $saved = array_map(static fn (Bookmark $b): Event => $b->getEvent(), $bookmarks);
        $saved = array_values(array_filter($saved, static fn (Event $event): bool => $visibility->isVisible($event, $authUser['id'])));
        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $myMemberships = $memRepo->findByUser($authUser['id']);
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $pendingDrafts = $socRepo->findPendingDraftsByOwner($authUser['id']);

        $savedIds = array_map(static fn (Event $event): int => (int) $event->getId(), $saved);
        /** @var list<SocietyBookmark> $socBookmarks */
        $socBookmarks = $this->em->getRepository(SocietyBookmark::class)->findBy(['user' => $authUser['id']], ['createdAt' => 'DESC']);
        $savedSocieties = array_values(array_filter(
            array_map(static fn (SocietyBookmark $b): Society => $b->getSociety(), $socBookmarks),
            static fn (Society $s): bool => $s->getStatus() === 'approved'
        ));

        return $this->render('discovery/user_home', [
            'pageTitle'      => 'Home — TARHub',
            'forYou'         => $feeds['forYou'],
            'fromSocieties'  => $feeds['fromSocieties'],
            'going'          => $going,
            'saved'          => $saved,
            'savedSocieties' => $savedSocieties,
            'savedIds'       => $savedIds,
            'past'           => $past,
            'myMemberships'  => $myMemberships,
            'pendingDrafts'  => $pendingDrafts,
            'tab'            => $this->queryString('tab', 'going'),
        ]);
    }

    #[Route('GET', '/events')]
    public function eventsDirectory(): string
    {
        $q = $this->queryString('q');
        $category = $this->queryString('category');
        $location = $this->queryString('location');
        $location = $location === '' ? DiscoveryService::ALL_LOCATIONS : $location;
        $mode = $this->queryString('mode');
        $day = $this->queryString('day');
        $access = $this->queryString('access');
        $scope = $this->queryString('scope');
        if ($mode === '' && in_array(strtolower($location), ['online', 'online events'], true)) {
            $mode = 'online';
        }
        $viewer = SessionManager::user();

        $service = new DiscoveryService($this->em, $this->apiClient);
        $events = $service->searchPublishedEvents($q, $category, $mode, $location, $day, $access, $viewer['id'] ?? null);
        if ($scope === 'my_societies' && $viewer !== null) {
            $feeds = $service->personalizeFeeds($viewer['id'], $events);
            $events = $feeds['fromSocieties'];
        }

        $savedIds = [];
        if ($viewer !== null) {
            /** @var list<Bookmark> $userBookmarks */
            $userBookmarks = $this->em->getRepository(Bookmark::class)->findBy(['user' => $viewer['id']]);
            $savedIds = array_map(static fn (Bookmark $b): int => (int) $b->getEvent()->getId(), $userBookmarks);
        }

        $perPage = 12;
        $totalItems = count($events);
        $totalPages = max(1, (int) ceil($totalItems / $perPage));
        $page = max(1, min($totalPages, $this->queryInt('page', 1)));
        $pagedEvents = array_slice($events, ($page - 1) * $perPage, $perPage);

        return $this->render('discovery/events', [
            'pageTitle'      => 'Discover Campus Events — TARHub',
            'events'         => $pagedEvents,
            'page'           => $page,
            'totalPages'     => $totalPages,
            'totalItems'     => $totalItems,
            'perPage'        => $perPage,
            'savedIds'       => $savedIds,
            'categories'     => $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'activeCategory' => $category,
            'activeMode'     => $mode,
            'activeLocation' => $location,
            'activeDay'      => $day,
            'activeAccess'   => $access,
            'activeScope'    => $scope,
            'q'              => $q,
        ]);
    }

    #[Route('GET', '/events/{id}')]
    public function detail(string $id): string
    {
        $authUser = SessionManager::user();
        $event = (new EventVisibility($this->em))->requirePublished((int) $id, $authUser['id'] ?? null);

        $service = new DiscoveryService($this->em, $this->apiClient);
        $comments = $this->em->getRepository(EventComment::class)->findBy(['event' => $event], ['isPinned' => 'DESC', 'createdAt' => 'DESC']);
        $reviews = $this->em->getRepository(EventReview::class)->findBy(['event' => $event], ['createdAt' => 'DESC']);
        $alreadyReviewed = $authUser !== null && array_filter($reviews, static fn (EventReview $review): bool =>
            $review->getReviewer()->getId() === $authUser['id']
        ) !== [];
        $bookmarked = $authUser !== null && $this->em->getRepository(Bookmark::class)->findOneBy([
            'user'  => $authUser['id'],
            'event' => $event,
        ]) !== null;

        /** @var list<Registration> $confirmedRegs */
        $confirmedRegs = $this->em->getRepository(Registration::class)->findBy(
            ['event' => $event, 'status' => 'confirmed'],
            ['createdAt' => 'ASC']
        );
        $myRegistration = null;
        $isOrganizer = false;
        $savedIds = [];
        if ($authUser !== null) {
            $myRegistration = $this->em->getRepository(Registration::class)->findOneBy([
                'event' => $event, 'user' => $authUser['id'],
            ]);
            $myMem = $this->em->getRepository(SocietyMembership::class)->findOneBy([
                'society' => $event->getSociety(), 'user' => $authUser['id'], 'status' => 'active',
            ]);
            $isOrganizer = ($authUser['account_role'] === 'admin') || ($myMem !== null && $myMem->isOrganizer());
            /** @var list<Bookmark> $allBms */
            $allBms = $this->em->getRepository(Bookmark::class)->findBy(['user' => $authUser['id']]);
            $savedIds = array_map(static fn (Bookmark $b): int => (int) $b->getEvent()->getId(), $allBms);
        }

        $pool = $service->searchPublishedEvents('', '', '', DiscoveryService::ALL_LOCATIONS, '', '', $authUser['id'] ?? null);
        $relatedEvents = array_slice(array_values(array_filter(
            $pool,
            static fn (array $row): bool => (int) $row['id'] !== (int) $event->getId()
        )), 0, 3);

        return $this->render('discovery/detail', [
            'pageTitle'      => $event->getTitle() . ' — TARHub',
            'event'          => $event,
            'qaLocked'       => $service->isQaLocked($event->getEndTime()),
            'comments'       => $comments,
            'reviews'        => $reviews,
            'canReview'      => $authUser !== null && !$alreadyReviewed && $service->canReview($event, $authUser['id']),
            'bookmarked'     => $bookmarked,
            'confirmedRegs'  => $confirmedRegs,
            'myRegistration' => $myRegistration,
            'isOrganizer'    => $isOrganizer,
            'relatedEvents'  => $relatedEvents,
            'savedIds'       => $savedIds,
        ]);
    }

    #[Route('POST', '/events/{id}/bookmark', auth: true, csrf: true)]
    public function bookmark(string $id): ?string
    {
        $user = $this->requireUser();
        $saved = (new DiscoveryService($this->em, $this->apiClient))->toggleBookmark($user['id'], (int) $id);
        if (str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json')) {
            return $this->jsonResponse(['saved' => $saved, 'eventId' => (int) $id]);
        }
        SessionManager::flash('info', $saved ? 'Event saved.' : 'Removed from saved events.');
        return $this->redirect('/events/' . (int) $id);
    }

    #[Route('POST', '/events/{id}/qa', auth: true, csrf: true)]
    public function postQa(string $id): null
    {
        $user = $this->requireUser();
        try {
            $parentId = $this->postInt('parent_id', 0);
            (new DiscoveryService($this->em, $this->apiClient))->postComment(
                (int) $id,
                $user['id'],
                $this->postString('body'),
                false,
                $parentId > 0 ? $parentId : null
            );
            SessionManager::flash('success', $parentId > 0 ? 'Reply posted.' : 'Message posted to Event Q&A.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/events/' . (int) $id . '#event-qa');
    }

    #[Route('POST', '/events/{id}/reviews', auth: true, csrf: true)]
    public function postReview(string $id): null
    {
        $user = $this->requireUser();
        try {
            (new DiscoveryService($this->em, $this->apiClient))->submitVerifiedReview(
                (int) $id,
                $user['id'],
                $this->postInt('rating', 5),
                $this->postString('comment')
            );
            SessionManager::flash('success', 'Verified attendee review submitted!');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/events/' . (int) $id);
    }

    #[Route('GET', '/notifications/unread-count', auth: true)]
    public function notificationCount(): string
    {
        header('Cache-Control: no-store');
        return $this->jsonResponse(['count' => $this->unreadCount($this->requireUser()['id'])]);
    }

    #[Route('GET', '/notifications/recent', auth: true)]
    public function recentNotifications(): string
    {
        $user = $this->requireUser();
        header('Cache-Control: no-store');
        /** @var list<Notification> $list */
        $list = $this->em->getRepository(Notification::class)->findBy(
            ['recipient' => $user['id'], 'channel' => 'in_app'],
            ['isRead' => 'ASC', 'createdAt' => 'DESC', 'id' => 'DESC'],
            5
        );
        $items = [];
        foreach ($list as $n) {
            $items[] = [
                'id'      => (int) $n->getId(),
                'title'   => $n->getTitle(),
                'message' => $n->getMessage(),
                'isRead'  => $n->isRead(),
                'time'    => $n->getCreatedAt()->format('d M · H:i'),
                'link'    => $this->notificationTargetUrl($n->getTitle()),
            ];
        }
        return $this->jsonResponse([
            'unreadCount' => $this->unreadCount($user['id']),
            'items'       => $items,
        ]);
    }

    #[Route('POST', '/notifications/read-all', auth: true, csrf: true)]
    public function markAllNotificationsRead(): ?string
    {
        $user = $this->requireUser();
        /** @var list<Notification> $unread */
        $unread = $this->em->getRepository(Notification::class)->findBy([
            'recipient' => $user['id'],
            'channel'   => 'in_app',
            'isRead'    => false,
        ]);
        foreach ($unread as $n) {
            $n->markRead();
        }
        $this->em->flush();
        if ($this->isAjaxRequest()) {
            return $this->jsonResponse(['ok' => true, 'unreadCount' => 0]);
        }
        SessionManager::flash('success', 'All notifications marked as read.');
        return $this->redirect('/notifications');
    }

    #[Route('GET', '/notifications', auth: true)]
    public function notifications(): string
    {
        $user = $this->requireUser();
        /** @var list<Notification> $list */
        $list = $this->em->getRepository(Notification::class)->findBy(
            ['recipient' => $user['id'], 'channel' => 'in_app'],
            ['createdAt' => 'DESC', 'id' => 'DESC'],
            40
        );
        $newlyReadIds = [];
        foreach ($list as $notification) {
            if (!$notification->isRead()) {
                $newlyReadIds[(int) $notification->getId()] = true;
                $notification->markRead();
            }
        }
        $this->em->flush();

        $linksById = [];
        foreach ($list as $n) {
            $linksById[(int) $n->getId()] = $this->notificationTargetUrl($n->getTitle());
        }

        return $this->render('discovery/notifications', [
            'pageTitle'     => 'Notifications — TARHub',
            'notifications' => $list,
            'newlyReadIds'  => $newlyReadIds,
            'linksById'     => $linksById,
            'unreadCount'   => 0,
        ]);
    }

    private function notificationTargetUrl(string $title): string
    {
        $lower = strtolower($title);
        if (str_contains($lower, 'proposal')) {
            return '/societies/proposals';
        }
        if (str_contains($lower, 'ticket') || str_contains($lower, 'waitlist') || str_contains($lower, 'rsvp') || str_contains($lower, 'event')) {
            return '/tickets';
        }
        if (str_contains($lower, 'claim') || str_contains($lower, 'society') || str_contains($lower, 'member')) {
            return '/community';
        }
        return '/notifications';
    }
}
