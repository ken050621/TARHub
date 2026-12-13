<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Society Community Hub — Modules 1, 2, 3 & 5)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Discovery\Bookmark;
use App\Entity\Proposal\Event;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClaimStatusHistory;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Exception\WebException;
use App\Repository\EventBudgetRepository;
use App\Repository\EventRepository;
use App\Repository\ExpenseClaimRepository;
use App\Repository\SocietyMembershipRepository;
use App\Router\Route;
use App\Security\SessionManager;
use App\Service\Discovery\ChatService;

final readonly class CommunityController extends Controller
{
    #[Route('GET', '/community', auth: true)]
    public function index(): null
    {
        $user = $this->requireUser();
        $joined = (new ChatService($this->em, $this->apiClient))->getAccessibleSocieties($user['id']);
        if ($joined === []) {
            SessionManager::flash('info', 'Join an approved society to unlock its Society Community, group chat, and expense claims.');
            return $this->redirect('/societies');
        }
        return $this->redirect('/community/' . (int) $joined[0]->getId());
    }

    #[Route('GET', '/community/{societyId}', auth: true)]
    public function show(string $societyId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $chatSvc = new ChatService($this->em, $this->apiClient);
        $tab = $this->queryString('tab', 'chat');
        $validTabs = ['chat', 'events', 'members', 'claims'];
        $activeTab = in_array($tab, $validTabs, true) ? $tab : 'chat';
        $search = $this->queryString('q');
        $searchTerm = $activeTab === 'chat' && $search !== '' ? $search : null;
        $messagePage = null;
        if ($activeTab === 'chat') {
            $messagePage = $chatSvc->getRoomMessagePage($user['id'], $sid, null, $searchTerm);
        } else {
            $chatSvc->assertRoomAccess($user['id'], $sid);
        }

        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $sid);
        if ($society === null || $society->getStatus() !== 'approved') {
            throw WebException::notFound('Approved society community not found.');
        }

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $myMembership = $memRepo->findForUserAndSociety($user['id'], $sid);
        $joinedSocieties = $chatSvc->getAccessibleSocieties($user['id']);
        $members = $memRepo->findActiveBySociety($society);

        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $events = $eventRepo->findBySociety($society, 'published');
        $eventCards = array_map(static fn (Event $ev): array => [
            'id'           => (int) $ev->getId(),
            'title'        => $ev->getTitle(),
            'category'     => $ev->getCategory()->getName(),
            'mode'         => $ev->getMode(),
            'accessPolicy' => $ev->getAccessPolicy(),
            'startTime'    => $ev->getStartTime()->format('Y-m-d H:i'),
            'societyName'  => $society->getName(),
            'venueName'    => $ev->getVenueName(),
            'ticketPrice'  => $ev->getTicketPrice(),
            'capacity'     => $ev->getCapacity(),
            'coverUrl'     => $ev->getCoverUrl(),
        ], $events);
        /** @var list<Bookmark> $userBms */
        $userBms = $this->em->getRepository(Bookmark::class)->findBy(['user' => $user['id']]);
        $savedEventIds = array_map(static fn (Bookmark $b): int => (int) $b->getEvent()->getId(), $userBms);

        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $budgets = $budgetRepo->findActiveForSocieties([$sid]);
        $categoriesByBudget = [];
        foreach ($budgets as $b) {
            /** @var list<BudgetLineItem> $items */
            $items = $this->em->getRepository(BudgetLineItem::class)->findBy(['eventBudget' => $b]);
            $categoriesByBudget[(int) $b->getId()] = array_map(
                static fn (BudgetLineItem $li): string => $li->getCategoryName(),
                $items
            );
        }

        /** @var ExpenseClaimRepository $claimRepo */
        $claimRepo = $this->em->getRepository(ExpenseClaim::class);
        $allMyClaims = $claimRepo->findByClaimant($user['id']);
        $myClaims = array_values(array_filter(
            $allMyClaims,
            static fn (ExpenseClaim $c): bool => (int) $c->getEventBudget()->getSocietyAccount()->getSociety()->getId() === $sid
        ));

        $receiptsByClaim = [];
        $historyByClaim = [];
        $pendingMyClaims = 0;
        foreach ($myClaims as $cl) {
            $cid = (int) $cl->getId();
            $receiptsByClaim[$cid] = $this->em->getRepository(ClaimReceipt::class)->findBy(['expenseClaim' => $cl]);
            $historyByClaim[$cid] = $this->em->getRepository(ClaimStatusHistory::class)->findBy(['expenseClaim' => $cl], ['createdAt' => 'ASC']);
            if (in_array($cl->getStatus(), ['submitted', 'amendment_requested'], true)) {
                $pendingMyClaims++;
            }
        }

        return $this->render('community/show', [
            'pageTitle'          => $society->getName() . ' Community — TARHub',
            'society'            => $society,
            'myMembership'       => $myMembership,
            'joinedSocieties'    => $joinedSocieties,
            'activeTab'          => $activeTab,
            'messagePage'        => $messagePage,
            'searchTerm'         => $searchTerm,
            'events'             => $events,
            'eventCards'         => $eventCards,
            'savedEventIds'      => $savedEventIds,
            'members'            => $members,
            'budgets'            => $budgets,
            'categoriesByBudget' => $categoriesByBudget,
            'myClaims'           => $myClaims,
            'pendingMyClaims'    => $pendingMyClaims,
            'receiptsByClaim'    => $receiptsByClaim,
            'historyByClaim'     => $historyByClaim,
        ]);
    }

    #[Route('GET', '/community/{societyId}/chat/messages', auth: true)]
    public function messages(string $societyId): string
    {
        $user = $this->requireUser();
        header('Cache-Control: private, no-store');
        $before = $this->queryString('before_id');
        $after = $this->queryString('after_id');
        $search = $this->queryString('q');
        if ($after !== '' && ($before !== '' || $search !== '')) {
            throw WebException::badRequest('Message polling cannot be combined with history search or pagination.');
        }
        $service = new ChatService($this->em, $this->apiClient);
        if ($after !== '') {
            $afterId = filter_var($after, FILTER_VALIDATE_INT);
            if ($afterId === false || $afterId < 0) {
                throw WebException::badRequest('Message polling cursor must be a non-negative integer.');
            }
            $messages = $service->getNewRoomMessages($user['id'], (int) $societyId, $afterId);
            return $this->view->renderPartial('_component/community_chat_messages', [
                'messages' => $messages,
                'viewerId' => $user['id'],
            ]);
        }

        $beforeId = null;
        if ($before !== '') {
            $beforeId = filter_var($before, FILTER_VALIDATE_INT);
            if ($beforeId === false || $beforeId <= 0) {
                throw WebException::badRequest('Message history cursor must be a positive integer.');
            }
        }
        $searchTerm = $search === '' ? null : $search;
        $page = $service->getRoomMessagePage($user['id'], (int) $societyId, $beforeId, $searchTerm);
        return $this->view->renderPartial('_component/community_chat_page', [
            'messages' => $page['messages'],
            'hasOlder' => $page['hasOlder'],
            'beforeId' => $page['beforeId'],
            'societyId' => (int) $societyId,
            'viewerId' => $user['id'],
            'searchTerm' => $searchTerm,
        ]);
    }

    #[Route('GET', '/community/{societyId}/chat/stream', auth: true)]
    public function stream(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $service = new ChatService($this->em, $this->apiClient);
        $service->assertRoomAccess($user['id'], $sid);

        $afterId = max(0, $this->queryInt('after_id', 0));
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_write_close();
        }
        @set_time_limit(25);
        header('Content-Type: text/event-stream; charset=UTF-8');
        header('Cache-Control: private, no-cache, no-store, must-revalidate');
        header('X-Accel-Buffering: no');
        while (ob_get_level() > 0) {
            @ob_end_flush();
        }

        $deadline = microtime(true) + 15.0;
        $lastBeat = microtime(true);
        echo "retry: 1500\n\n";
        flush();

        while (microtime(true) < $deadline && !connection_aborted()) {
            $this->em->clear();
            $newMsgs = $service->getNewRoomMessages($user['id'], $sid, $afterId);
            if ($newMsgs !== []) {
                $afterId = (int) end($newMsgs)->getId();
                $html = $this->view->renderPartial('_component/community_chat_messages', [
                    'messages' => $newMsgs,
                    'viewerId' => $user['id'],
                ]);
                $payload = json_encode(['lastId' => $afterId, 'html' => $html], JSON_UNESCAPED_UNICODE);
                echo "event: message\ndata: {$payload}\n\n";
                flush();
                $lastBeat = microtime(true);
            } elseif (microtime(true) - $lastBeat >= 5.0) {
                echo ": keepalive\n\n";
                flush();
                $lastBeat = microtime(true);
            }
            usleep(450000);
        }
        return null;
    }

    #[Route('POST', '/community/{societyId}/chat', auth: true, csrf: true)]
    public function sendMessage(string $societyId): ?string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            $message = (new ChatService($this->em, $this->apiClient))
                ->postMessage($user['id'], $sid, $this->postString('body'));
            if ($this->isAjaxRequest()) {
                $html = $this->view->renderPartial('_component/community_chat_messages', [
                    'messages' => [$message],
                    'viewerId' => $user['id'],
                ]);
                return $this->jsonResponse([
                    'success'   => true,
                    'message'   => 'Message sent.',
                    'messageId' => $message->getId(),
                    'html'      => $html,
                ], 201);
            }
        } catch (WebException $e) {
            if ($this->isAjaxRequest()) {
                return $this->jsonResponse([
                    'success' => false,
                    'message' => $e->getMessage(),
                ], $e->statusCode);
            }
            if ($e->statusCode === 403) {
                throw $e;
            }
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/community/' . $sid . '?tab=chat');
    }
}
