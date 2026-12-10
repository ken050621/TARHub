<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Society Community Hub — Modules 1, 2, 3 & 5)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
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
    #[Route('GET', '/community/{societyId}', auth: true)]
    public function show(string $societyId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;

        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $sid);
        if ($society === null || $society->getStatus() !== 'approved') {
            throw WebException::notFound('Approved society community not found.');
        }

        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        $myMembership = $memRepo->findForUserAndSociety($user['id'], $sid);
        $isActiveMember = $myMembership !== null && $myMembership->getStatus() === 'active';
        if (!$isActiveMember && $user['account_role'] !== 'admin') {
            throw WebException::forbidden('Only approved society members can enter this Society Community.');
        }

        $chatSvc = new ChatService($this->em, $this->apiClient);
        $joinedSocieties = $chatSvc->getAccessibleSocieties($user['id']);
        $members = $memRepo->findActiveBySociety($society);

        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        $events = $eventRepo->findBySociety($society, 'published');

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

        $tab = $this->queryString('tab', 'chat');
        $validTabs = ['chat', 'events', 'members', 'claims'];
        $activeTab = in_array($tab, $validTabs, true) ? $tab : 'chat';
        $messages = $activeTab === 'chat' ? $chatSvc->getRoomMessages($user['id'], $sid) : [];

        return $this->render('community/show', [
            'pageTitle'          => $society->getName() . ' Community — TARHub',
            'society'            => $society,
            'myMembership'       => $myMembership,
            'joinedSocieties'    => $joinedSocieties,
            'activeTab'          => $activeTab,
            'messages'           => $messages,
            'events'             => $events,
            'members'            => $members,
            'budgets'            => $budgets,
            'categoriesByBudget' => $categoriesByBudget,
            'myClaims'           => $myClaims,
            'pendingMyClaims'    => $pendingMyClaims,
            'receiptsByClaim'    => $receiptsByClaim,
            'historyByClaim'     => $historyByClaim,
        ]);
    }

    #[Route('POST', '/community/{societyId}/chat', auth: true, csrf: true)]
    public function sendMessage(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            (new ChatService($this->em, $this->apiClient))->postMessage($user['id'], $sid, $this->postString('body'));
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/community/' . $sid . '?tab=chat');
    }
}
