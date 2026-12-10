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

        $inPerson = array_values(array_filter($allEvents, static fn (array $e): bool => ($e['mode'] ?? '') !== 'online'));
        $online = array_values(array_filter($allEvents, static fn (array $e): bool => ($e['mode'] ?? '') === 'online'));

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
        $allEvents = $service->searchPublishedEvents();
        $feeds = $service->personalizeFeeds($authUser['id'], $allEvents);
        $now = Clock::now();
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $regs = $regRepo->findByUser($authUser['id']);
        $going = [];
        $past = [];
        foreach ($regs as $r) {
            if ($r->getStatus() !== 'confirmed') {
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
        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $myMemberships = $memRepo->findByUser($authUser['id']);
        /** @var SocietyRepository $socRepo */
        $socRepo = $this->em->getRepository(Society::class);
        $pendingDrafts = $socRepo->findPendingDraftsByOwner($authUser['id']);

        return $this->render('discovery/user_home', [
            'pageTitle'     => 'Home — TARHub',
            'forYou'        => $feeds['forYou'],
            'fromSocieties' => $feeds['fromSocieties'],
            'going'         => $going,
            'saved'         => $saved,
            'past'          => $past,
            'myMemberships' => $myMemberships,
            'pendingDrafts' => $pendingDrafts,
            'tab'           => $this->queryString('tab', 'going'),
        ]);
    }

    #[Route('GET', '/events')]
    public function eventsDirectory(): string
    {
        $q = $this->queryString('q');
        $category = $this->queryString('category');
        $location = $this->queryString('location', 'TARUMT');
        $mode = $this->queryString('mode');
        $day = $this->queryString('day');
        $access = $this->queryString('access');
        $scope = $this->queryString('scope');
        if ($mode === '' && str_contains(strtolower($location), 'online')) {
            $mode = 'online';
        }

        $service = new DiscoveryService($this->em, $this->apiClient);
        $events = $service->searchPublishedEvents($q, $category, $mode, $location, $day, $access);
        if ($scope === 'my_societies' && SessionManager::user() !== null) {
            $feeds = $service->personalizeFeeds((int) SessionManager::user()['id'], $events);
            $events = $feeds['fromSocieties'];
        }

        return $this->render('discovery/events', [
            'pageTitle'      => 'Discover Campus Events — TARHub',
            'events'         => $events,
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
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, (int) $id);
        if ($event === null || $event->getStatus() !== 'published') {
            throw WebException::notFound('Published event not found.');
        }

        $service = new DiscoveryService($this->em, $this->apiClient);
        $comments = $this->em->getRepository(EventComment::class)->findBy(['event' => $event], ['isPinned' => 'DESC', 'createdAt' => 'DESC']);
        $reviews = $this->em->getRepository(EventReview::class)->findBy(['event' => $event], ['createdAt' => 'DESC']);
        $authUser = SessionManager::user();
        $bookmarked = $authUser !== null && $this->em->getRepository(Bookmark::class)->findOneBy([
            'user'  => $authUser['id'],
            'event' => $event,
        ]) !== null;

        return $this->render('discovery/detail', [
            'pageTitle'  => $event->getTitle() . ' — TARHub',
            'event'      => $event,
            'qaLocked'   => $service->isQaLocked($event->getEndTime()),
            'comments'   => $comments,
            'reviews'    => $reviews,
            'bookmarked' => $bookmarked,
        ]);
    }

    #[Route('POST', '/events/{id}/bookmark', auth: true, csrf: true)]
    public function bookmark(string $id): null
    {
        $user = $this->requireUser();
        $saved = (new DiscoveryService($this->em, $this->apiClient))->toggleBookmark($user['id'], (int) $id);
        SessionManager::flash('info', $saved ? 'Event saved.' : 'Removed from saved events.');
        return $this->redirect('/events/' . (int) $id);
    }

    #[Route('POST', '/events/{id}/qa', auth: true, csrf: true)]
    public function postQa(string $id): null
    {
        $user = $this->requireUser();
        try {
            (new DiscoveryService($this->em, $this->apiClient))->postComment((int) $id, $user['id'], $this->postString('body'));
            SessionManager::flash('success', 'Message posted to Event Q&A.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/events/' . (int) $id);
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

    #[Route('GET', '/notifications', auth: true)]
    public function notifications(): string
    {
        $user = $this->requireUser();
        $list = $this->em->getRepository(Notification::class)->findBy(
            ['recipient' => $user['id'], 'channel' => 'in_app'],
            ['createdAt' => 'DESC'],
            30
        );
        return $this->render('discovery/notifications', [
            'pageTitle'     => 'Notifications — TARHub',
            'notifications' => $list,
        ]);
    }
}
