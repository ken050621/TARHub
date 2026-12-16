<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\DTO\Request\CreateEventRequestDTO;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Exception\WebException;
use App\Repository\EventRepository;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Auth\SocietyService;
use App\Service\Proposal\ProposalService;

final readonly class ProposalController extends Controller
{
    #[Route('GET', '/manage/{societyId}/events', auth: true)]
    public function portalEvents(string $societyId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $svc = new SocietyService($this->em);
        $myRole = $svc->assertOrganizer($user['id'], $sid);
        $society = $myRole->getSociety();

        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $editingEvent = null;
        $editId = $this->queryInt('edit');
        if ($editId > 0) {
            $editingEvent = $eventRepo->findOneBy(['id' => $editId, 'society' => $society]);
            if (!$editingEvent instanceof Event || $editingEvent->getStatus() === 'cancelled') {
                throw WebException::notFound('Editable event not found.');
            }
        }

        return $this->render('proposal/index', [
            'pageTitle'  => 'Manage Events — ' . $society->getName(),
            'society'    => $society,
            'events'     => $eventRepo->findBySociety($society),
            'venues'     => $this->em->getRepository(Venue::class)->findBy(['isActive' => true], ['name' => 'ASC']),
            'categories' => $this->em->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'portalCtx'  => $this->buildPortalContext($user, $society),
            'editingEvent' => $editingEvent,
        ]);
    }

    #[Route('POST', '/manage/{societyId}/events', auth: true, csrf: true)]
    public function store(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            $dto = CreateEventRequestDTO::fromPost($_POST, $user['id'], $sid);
            (new ProposalService($this->em, $this->apiClient))->createAndPublish($dto, $_FILES['cover_photo'] ?? null);
            SessionManager::flash('success', $dto->publishNow
                ? 'Event passed Venue Clash & Module 5 Financial Clearance and is now live!'
                : 'Event saved as draft.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/events');
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/edit', auth: true, csrf: true)]
    public function updateDraft(string $societyId, string $eventId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            $dto = CreateEventRequestDTO::fromPost($_POST, $user['id'], $sid);
            $updated = (new ProposalService($this->em, $this->apiClient))->updateDraft((int) $eventId, $dto, $_FILES['cover_photo'] ?? null);
            SessionManager::flash('success', $updated->getStatus() === 'published'
                ? ($dto->publishNow ? 'Event changes saved and live!' : 'Event updated successfully.')
                : 'Event draft updated.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/events');
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/publish', auth: true, csrf: true)]
    public function publish(string $societyId, string $eventId): null
    {
        $user = $this->requireUser();
        try {
            (new ProposalService($this->em, $this->apiClient))->publishEvent((int) $eventId, $user['id'], (int) $societyId);
            SessionManager::flash('success', 'Event published!');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . (int) $societyId . '/events');
    }

    #[Route('POST', '/manage/{societyId}/events/{eventId}/cancel', auth: true, csrf: true)]
    public function cancel(string $societyId, string $eventId): null
    {
        $user = $this->requireUser();
        try {
            (new ProposalService($this->em, $this->apiClient))->cancelEvent(
                (int) $eventId,
                $user['id'],
                (int) $societyId,
                $this->postString('reason', 'Cancelled by society organizer')
            );
            SessionManager::flash('info', 'Event cancelled. Attendees notified and uncommitted budget released.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . (int) $societyId . '/events');
    }
}
