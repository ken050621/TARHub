<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Member Role-Scoped Claims Queue)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\DTO\Request\SubmitClaimRequestDTO;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClaimStatusHistory;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Exception\WebException;
use App\Repository\EventBudgetRepository;
use App\Repository\ExpenseClaimRepository;
use App\Router\Route;
use App\Security\AesGcmCipher;
use App\Security\SessionManager;
use App\Service\Treasury\ReceiptParserService;
use App\Service\Treasury\SponsorshipClaimService;

final readonly class MemberClaimController extends Controller
{
    #[Route('GET', '/claims/my', auth: true)]
    public function myClaims(): string
    {
        $user = $this->requireUser();
        /** @var list<SocietyMembership> $memberships */
        $memberships = $this->em->getRepository(SocietyMembership::class)->findBy(['user' => $user['id'], 'status' => 'active']);
        $socIds = array_map(static fn (SocietyMembership $m): int => (int) $m->getSociety()->getId(), $memberships);

        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $budgets = $budgetRepo->findActiveForSocieties($socIds);

        /** @var ExpenseClaimRepository $claimRepo */
        $claimRepo = $this->em->getRepository(ExpenseClaim::class);
        $claims = $claimRepo->findByClaimant($user['id']);
        $receiptsByClaim = [];
        $historyByClaim = [];
        foreach ($claims as $cl) {
            $cid = (int) $cl->getId();
            $receiptsByClaim[$cid] = $this->em->getRepository(ClaimReceipt::class)->findBy(['expenseClaim' => $cl]);
            $historyByClaim[$cid] = $this->em->getRepository(ClaimStatusHistory::class)->findBy(['expenseClaim' => $cl], ['createdAt' => 'ASC']);
        }

        return $this->render('treasury/my_claims', [
            'pageTitle'       => 'My Expense Claims — TARHub',
            'budgets'         => $budgets,
            'claims'          => $claims,
            'receiptsByClaim' => $receiptsByClaim,
            'historyByClaim'  => $historyByClaim,
        ]);
    }

    #[Route('POST', '/claims/parse-receipt', auth: true, csrf: true)]
    public function parseReceipt(): string
    {
        $this->requireUser();
        try {
            $extracted = (new ReceiptParserService())->extract($_FILES['receipt'] ?? null);
            return $this->jsonResponse(['ok' => true, 'extracted' => $extracted]);
        } catch (WebException $e) {
            return $this->jsonResponse(['ok' => false, 'message' => $e->getMessage()], $e->getStatusCode());
        }
    }

    #[Route('POST', '/claims/my', auth: true, csrf: true)]
    public function submit(): null
    {
        $user = $this->requireUser();
        try {
            $dto = SubmitClaimRequestDTO::fromPost($_POST, $user['id']);
            $receiptDir = dirname(__DIR__, 3) . '/storage/receipts';
            $this->makeService()->submitClaim($dto, $_FILES['receipt'] ?? null, $receiptDir);
            SessionManager::flash('success', 'Expense claim submitted for Society Owner review.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect($this->safeReturnUrl());
    }

    #[Route('POST', '/claims/my/{id}/receipts', auth: true, csrf: true)]
    public function uploadAdditionalReceipt(string $id): null
    {
        $user = $this->requireUser();
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, (int) $id);
        if ($claim === null || (int) $claim->getClaimant()->getId() !== $user['id']) {
            throw WebException::forbidden('You can only upload receipts to your own claims.');
        }
        try {
            $receiptDir = dirname(__DIR__, 3) . '/storage/receipts';
            $this->makeService()->attachReceipt((int) $id, $user['id'], $_FILES['receipt'] ?? [], $receiptDir);
            SessionManager::flash('success', 'Additional verified receipt attached.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect($this->safeReturnUrl());
    }

    #[Route('POST', '/claims/my/{id}/resubmit', auth: true, csrf: true)]
    public function resubmit(string $id): null
    {
        $user = $this->requireUser();
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, (int) $id);
        if ($claim === null || (int) $claim->getClaimant()->getId() !== $user['id']) {
            throw WebException::forbidden('Only the original claimant can resubmit an amended claim.');
        }
        try {
            $this->makeService()->transitionClaim((int) $id, 'submitted', $user['id'], $this->postString('remarks', 'Resubmitted with updated receipt.'));
            SessionManager::flash('success', 'Claim resubmitted for review.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect($this->safeReturnUrl());
    }

    #[Route('POST', '/claims/my/{id}/delete', auth: true, csrf: true)]
    public function delete(string $id): null
    {
        $user = $this->requireUser();
        try {
            $receiptDir = dirname(__DIR__, 3) . '/storage/receipts';
            $this->makeService()->deleteClaim((int) $id, $user['id'], $receiptDir);
            SessionManager::flash('info', 'Expense claim deleted.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect($this->safeReturnUrl());
    }

    private function safeReturnUrl(): string
    {
        $target = $this->postString('return_to');
        if ($target !== '' && preg_match('#^/community/\d+\?tab=claims$#', $target) === 1) {
            return $target;
        }
        return '/claims/my';
    }

    private function makeService(): SponsorshipClaimService
    {
        $keyFile = (string) ($this->securityConfig['key_file'] ?? dirname(__DIR__, 3) . '/config/encryption.key');
        return new SponsorshipClaimService($this->em, $this->apiClient, AesGcmCipher::fromKeyFile($keyFile));
    }
}
