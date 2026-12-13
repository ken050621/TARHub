<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\DTO\Request\CreateSponsorshipRequestDTO;
use App\DTO\Request\SubmitClaimRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClaimStatusHistory;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\ReconciliationSignoff;
use App\Entity\Treasury\Sponsorship;
use App\Exception\WebException;
use App\Repository\EventBudgetRepository;
use App\Repository\ExpenseClaimRepository;
use App\Router\Route;
use App\Security\AesGcmCipher;
use App\Security\SessionManager;
use App\Service\Auth\SocietyService;
use App\Service\Treasury\BudgetAllocationService;
use App\Service\Treasury\SponsorshipClaimService;
use App\Service\Treasury\TreasuryLedgerService;
use App\Utils\DataMasker;

final readonly class TreasuryController extends Controller
{
    #[Route('GET', '/manage/{societyId}/treasury', auth: true)]
    public function dashboard(string $societyId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        if ($user['account_role'] !== 'admin') {
            (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        }

        /** @var Society|null $society */
        $society = $this->em->find(Society::class, $sid);
        if ($society === null) {
            throw WebException::notFound('Society not found.');
        }

        $ledger = new TreasuryLedgerService($this->em, $this->apiClient);
        $metrics = $ledger->getDashboardMetrics($sid);
        $acc = $metrics['account'];

        $pubResp = $this->apiClient->get('/api/v1/events/published');
        $publishedEvents = array_values(array_filter(
            (array) ($pubResp['data']['events'] ?? []),
            static fn (array $ev): bool => (int) ($ev['societyId'] ?? 0) === $sid
        ));

        $ticketRevenues = [];
        foreach ($publishedEvents as $ev) {
            $rev = $this->apiClient->get('/api/v1/tickets/revenue/' . (int) $ev['id']);
            $ticketRevenues[(int) $ev['id']] = (string) ($rev['data']['grossTicketRevenue'] ?? '0.00');
        }

        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $budgets = $budgetRepo->findByAccount($acc);
        $lineItemsByBudget = [];
        foreach ($budgets as $b) {
            $lineItemsByBudget[(int) $b->getId()] = $this->em->getRepository(BudgetLineItem::class)->findBy(['eventBudget' => $b]);
        }

        $sponsorships = $this->em->getRepository(Sponsorship::class)->findBy(['societyAccount' => $acc], ['id' => 'DESC']);
        /** @var ExpenseClaimRepository $claimRepo */
        $claimRepo = $this->em->getRepository(ExpenseClaim::class);
        $claims = $claimRepo->findByAccount($acc);

        $receiptsByClaim = [];
        $historyByClaim = [];
        foreach ($claims as $cl) {
            $cid = (int) $cl->getId();
            $receiptsByClaim[$cid] = $this->em->getRepository(ClaimReceipt::class)->findBy(['expenseClaim' => $cl]);
            $historyByClaim[$cid] = $this->em->getRepository(ClaimStatusHistory::class)->findBy(['expenseClaim' => $cl], ['createdAt' => 'ASC']);
        }

        $signoff = $this->em->getRepository(ReconciliationSignoff::class)->findOneBy(['societyAccount' => $acc, 'eventBudget' => null]);

        return $this->render('treasury/dashboard', [
            'pageTitle'         => 'Treasury — ' . $society->getName(),
            'society'           => $society,
            'metrics'           => $metrics,
            'publishedEvents'   => $publishedEvents,
            'ticketRevenues'    => $ticketRevenues,
            'budgets'           => $budgets,
            'lineItemsByBudget' => $lineItemsByBudget,
            'sponsorships'      => $sponsorships,
            'claims'            => $claims,
            'receiptsByClaim'   => $receiptsByClaim,
            'historyByClaim'    => $historyByClaim,
            'signoff'           => $signoff,
            'tab'               => $this->queryString('tab', 'overview'),
            'selectedEventId'   => $this->queryInt('event_id'),
            'portalCtx'         => $this->buildPortalContext($user, $society),
        ]);
    }

    #[Route('POST', '/manage/{societyId}/treasury/budgets', auth: true, csrf: true)]
    public function allocateBudget(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            (new BudgetAllocationService($this->em))->allocateOrUpdateCeiling($sid, $this->postInt('event_id'), $this->postString('ceiling_amount'));
            SessionManager::flash('success', 'Event budget ceiling allocated under InnoDB row lock.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=budgets');
    }

    #[Route('POST', '/manage/{societyId}/treasury/budgets/{budgetId}/line-items', auth: true, csrf: true)]
    public function addLineItem(string $societyId, string $budgetId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            (new BudgetAllocationService($this->em))->addLineItem((int) $budgetId, $this->postString('category_name'), $this->postString('allocated_amount'), $sid);
            SessionManager::flash('success', 'Expense category line item added.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=budgets');
    }

    #[Route('POST', '/manage/{societyId}/treasury/budgets/{budgetId}/line-items/{itemId}/delete', auth: true, csrf: true)]
    public function deleteLineItem(string $societyId, string $budgetId, string $itemId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            (new BudgetAllocationService($this->em))->deleteLineItem((int) $budgetId, (int) $itemId, $sid);
            SessionManager::flash('success', 'Unused expense category deleted.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=budgets');
    }

    #[Route('POST', '/manage/{societyId}/treasury/claims/{id}/decrypt-payout', auth: true, csrf: true)]
    public function decryptClaimPayout(string $societyId, string $id): ?string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            $bank = $this->makeSponsorshipService()->decryptClaimPayout((int) $id, $user['id'], $sid);
            if ($this->isAjaxRequest()) {
                return $this->jsonResponse(['ok' => true, 'payoutBank' => $bank]);
            }
            SessionManager::flash('info', "Decrypted Claimant Payout Bank (Society Owner Only): {$bank}");
        } catch (WebException $e) {
            if ($this->isAjaxRequest()) {
                return $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], $e->statusCode);
            }
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=claims');
    }

    #[Route('POST', '/manage/{societyId}/treasury/sponsorships', auth: true, csrf: true)]
    public function storeSponsorship(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            $dto = CreateSponsorshipRequestDTO::fromPost($_POST, $sid);
            $this->makeSponsorshipService()->createSponsorship($dto);
            SessionManager::flash('success', 'Sponsorship saved with AES-256-GCM + AAD encryption.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=sponsorships');
    }

    #[Route('POST', '/manage/{societyId}/treasury/sponsorships/{id}/tranche', auth: true, csrf: true)]
    public function logTranche(string $societyId, string $id): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            $this->makeSponsorshipService()->logSponsorshipTranche((int) $id, $this->postString('amount'), $user['id'], $sid);
            SessionManager::flash('success', 'Cash tranche logged to treasury_transactions.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=sponsorships');
    }

    #[Route('POST', '/manage/{societyId}/treasury/sponsorships/{id}/decrypt', auth: true, csrf: true)]
    public function decryptSponsorship(string $societyId, string $id): ?string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            $plain = $this->makeSponsorshipService()->decryptSponsorship((int) $id, $user['id'], $sid);
            if ($this->isAjaxRequest()) {
                return $this->jsonResponse([
                    'ok'          => true,
                    'email'       => $plain['email'],
                    'bankAccount' => $plain['bankAccount'],
                ]);
            }
            SessionManager::flash('info', "Decrypted (Society Owner Only): Email={$plain['email']} | Bank={$plain['bankAccount']}");
        } catch (WebException $e) {
            if ($this->isAjaxRequest()) {
                return $this->jsonResponse(['ok' => false, 'error' => $e->getMessage()], $e->statusCode);
            }
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=sponsorships');
    }

    #[Route('POST', '/manage/{societyId}/treasury/claims', auth: true, csrf: true)]
    public function submitClaim(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            $dto = SubmitClaimRequestDTO::fromPost($_POST, $user['id']);
            $receiptDir = dirname(__DIR__, 3) . '/storage/receipts';
            $this->makeSponsorshipService()->submitClaim($dto, $_FILES['receipt'] ?? null, $receiptDir, $sid);
            SessionManager::flash('success', 'Post-event claim submitted.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=claims');
    }

    #[Route('POST', '/manage/{societyId}/treasury/claims/{id}/receipts', auth: true, csrf: true)]
    public function attachReceipt(string $societyId, string $id): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            $receiptDir = dirname(__DIR__, 3) . '/storage/receipts';
            $this->makeSponsorshipService()->attachReceipt((int) $id, $user['id'], $_FILES['receipt'] ?? [], $receiptDir, $sid);
            SessionManager::flash('success', 'Additional verified receipt attached.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=claims');
    }

    #[Route('POST', '/manage/{societyId}/treasury/claims/{id}/transition', auth: true, csrf: true)]
    public function transitionClaim(string $societyId, string $id): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            $this->makeSponsorshipService()->transitionClaim((int) $id, $this->postString('target_status'), $user['id'], $this->postString('remarks'), $sid);
            SessionManager::flash('success', 'Claim state transitioned and audit history recorded.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=claims');
    }

    #[Route('POST', '/manage/{societyId}/treasury/ticket-settlement', auth: true, csrf: true)]
    public function settleTickets(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        try {
            (new TreasuryLedgerService($this->em, $this->apiClient))->recordTicketSettlement($sid, $this->postInt('event_id'), $this->postString('amount'), $user['id']);
            SessionManager::flash('success', 'Ticket revenue settlement deposited to bank ledger.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=overview');
    }

    #[Route('POST', '/manage/{societyId}/treasury/signoff', auth: true, csrf: true)]
    public function signOff(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        try {
            (new TreasuryLedgerService($this->em, $this->apiClient))->signOff($sid, $user['id'], $this->postString('stage'));
            SessionManager::flash('success', 'Reconciliation sign-off recorded.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/manage/' . $sid . '/treasury?tab=reconciliation');
    }

    #[Route('GET', '/manage/{societyId}/treasury/export', auth: true)]
    public function exportCsv(string $societyId): null
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        if ($user['account_role'] !== 'admin') {
            (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        }
        $eventId = $this->queryInt('event_id');
        $rows = (new TreasuryLedgerService($this->em, $this->apiClient))->getLedgerTransactions($sid, $eventId > 0 ? $eventId : null);
        $suffix = $eventId > 0 ? "_event_{$eventId}" : '';

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="treasury_ledger_society_' . $sid . $suffix . '.csv"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, ['Date', 'Type', 'Account', 'Direction', 'Amount (RM)', 'Description'], ',', '"', '\\');
            foreach ($rows as $tx) {
                fputcsv($out, [
                    DataMasker::safeCsvCell($tx->getCreatedAt()->format('Y-m-d H:i:s')),
                    DataMasker::safeCsvCell($tx->getType()),
                    DataMasker::safeCsvCell($tx->getAccountType()),
                    DataMasker::safeCsvCell($tx->getDirection()),
                    DataMasker::safeCsvCell($tx->getAmount()),
                    DataMasker::safeCsvCell($tx->getDescription()),
                ], ',', '"', '\\');
            }
            fclose($out);
        }
        return null;
    }

    /**
     * Module 5 Threat 1 Mitigation: Authorized ID-Based Streaming from non-webroot storage/receipts/.
     */
    #[Route('GET', '/receipts/{id}', auth: true)]
    public function streamReceipt(string $id): null
    {
        $user = $this->requireUser();
        /** @var ClaimReceipt|null $receipt */
        $receipt = $this->em->find(ClaimReceipt::class, (int) $id);
        if ($receipt === null) {
            throw WebException::notFound('Receipt not found.');
        }

        $claim = $receipt->getExpenseClaim();
        $sid = (int) $claim->getEventBudget()->getSocietyAccount()->getSociety()->getId();
        $isClaimant = (int) $claim->getClaimant()->getId() === $user['id'];
        if (!$isClaimant && $user['account_role'] !== 'admin') {
            (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        }

        $dir = realpath(dirname(__DIR__, 3) . '/storage/receipts') ?: '';
        $path = realpath($dir . DIRECTORY_SEPARATOR . basename($receipt->getStoredFilename()));
        if ($path === false || !str_starts_with($path, $dir) || !is_file($path)) {
            throw WebException::notFound('Receipt file unavailable.');
        }

        header('Content-Type: ' . $receipt->getMimeType());
        header('X-Content-Type-Options: nosniff');
        header('Cache-Control: private, no-store, max-age=0');
        if ($receipt->getMimeType() === 'application/pdf') {
            header('Content-Security-Policy: sandbox');
        }
        readfile($path);
        return null;
    }

    private function makeSponsorshipService(): SponsorshipClaimService
    {
        $keyFile = (string) ($this->securityConfig['key_file'] ?? dirname(__DIR__, 3) . '/config/encryption.key');
        return new SponsorshipClaimService($this->em, $this->apiClient, AesGcmCipher::fromKeyFile($keyFile));
    }
}
