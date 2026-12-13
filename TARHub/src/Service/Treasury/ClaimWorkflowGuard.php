<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Service\Treasury;

use App\DTO\Request\SubmitClaimRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Repository\ExpenseClaimRepository;
use App\Security\AesGcmCipher;
use App\Service\Auth\SocietyService;
use App\Utils\DataMasker;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;

final readonly class ClaimWorkflowGuard
{
    public function __construct(
        private EntityManagerInterface $em,
        private AesGcmCipher $cipher,
    ) {
    }

    public function assertActiveMember(User $claimant, Society $society): void
    {
        $membership = $this->em->getRepository(SocietyMembership::class)->findOneBy([
            'user'    => $claimant,
            'society' => $society,
            'status'  => 'active',
        ]);
        if (!$membership instanceof SocietyMembership) {
            throw WebException::forbidden('Only active members of this society may submit expense claims.');
        }
    }

    public function resolveValidatedLineItem(?int $lineItemId, EventBudget $budget): ?BudgetLineItem
    {
        if ($lineItemId === null) {
            return null;
        }
        $lineItem = $this->em->find(BudgetLineItem::class, $lineItemId);
        if (!$lineItem instanceof BudgetLineItem || (int) $lineItem->getEventBudget()->getId() !== (int) $budget->getId()) {
            throw WebException::unprocessable('Selected budget category line item does not belong to this event budget.');
        }
        return $lineItem;
    }

    public function buildExpenseClaim(SubmitClaimRequestDTO $dto, EventBudget $budget, ?BudgetLineItem $lineItem, User $claimant): ExpenseClaim
    {
        if ($dto->payoutBank !== '' && !DataMasker::isDigitsOnlyBankAccount($dto->payoutBank)) {
            throw WebException::unprocessable('Payout bank account must contain digits only (0-9, max 60 digits), with no letters, spaces, or punctuation.');
        }
        $resolvedCat = $lineItem instanceof BudgetLineItem ? $lineItem->getCategoryName() : $dto->categoryName;
        $code = 'CLM-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $aad = 'expense_claim:' . $code;
        $masked = $dto->payoutBank !== '' ? DataMasker::maskBankAccount($dto->payoutBank) : null;
        $enc = $dto->payoutBank !== '' ? $this->cipher->encrypt($dto->payoutBank, $aad) : null;

        $claim = new ExpenseClaim($budget, $lineItem, $claimant, $code, $resolvedCat, $dto->amount, $dto->description, $masked, $enc);
        if ($lineItem instanceof BudgetLineItem && MoneyMath::cmp($dto->amount, $lineItem->getAllocatedAmount()) > 0) {
            $claim->setCategoryOverrunWarning(true);
        }
        return $claim;
    }

    /** @param array{originalFilename: string, storedFilename: string, mimeType: string, fileSizeBytes: int, sha256Checksum: string} $meta */
    public function buildClaimReceipt(ExpenseClaim $claim, array $meta): ClaimReceipt
    {
        return new ClaimReceipt($claim, $meta['originalFilename'], $meta['storedFilename'], $meta['mimeType'], $meta['fileSizeBytes'], $meta['sha256Checksum']);
    }

    public function unlinkStoredReceipt(string $receiptDir, ?string $storedFilename): void
    {
        if ($storedFilename === null || $storedFilename === '') {
            return;
        }
        $path = rtrim($receiptDir, '/\\') . DIRECTORY_SEPARATOR . basename($storedFilename);
        if (is_file($path)) {
            @unlink($path);
        }
    }

    public function assertReceiptAttachmentAccess(ExpenseClaim $claim, int $actorId, int $societyId): void
    {
        if ((int) $claim->getClaimant()->getId() === $actorId) {
            return;
        }
        (new SocietyService($this->em))->assertOrganizer($actorId, $societyId);
    }

    public function guardTransitionRules(
        SocietyAccount $acc,
        EventBudget $budget,
        ExpenseClaim $locked,
        string $targetStatus,
        int $actorId,
        ExpenseClaimRepository $claimRepo,
    ): void {
        if ($targetStatus === 'submitted') {
            if ((int) $locked->getClaimant()->getId() !== $actorId) {
                throw WebException::forbidden('Only the original claimant can resubmit an amended claim.');
            }
            if ($budget->getStatus() === 'released') {
                throw WebException::conflict('Claims cannot be resubmitted after the event budget has been released.');
            }
            $others = $claimRepo->sumNonRejectedForBudget($budget, (int) $locked->getId());
            if (MoneyMath::cmp(MoneyMath::add($others, $locked->getAmount()), $budget->getCeilingAmount()) > 0) {
                throw WebException::conflict("Cumulative claims exceed event budget ceiling (RM {$budget->getCeilingAmount()}).");
            }
            return;
        }

        (new SocietyService($this->em))->assertOrganizer($actorId, (int) $acc->getSociety()->getId());
        if ($targetStatus === 'approved') {
            if ($budget->getStatus() === 'released') {
                throw WebException::conflict('Claims cannot be approved after the event budget has been released.');
            }
            $committed = $claimRepo->sumCommittedForBudget($budget);
            if (MoneyMath::cmp(MoneyMath::add($committed, $locked->getAmount()), $budget->getCeilingAmount()) > 0) {
                throw WebException::conflict("Approval would exceed event budget ceiling (RM {$budget->getCeilingAmount()}).");
            }
        }
        if ($targetStatus === 'reimbursed' && MoneyMath::cmp($this->computeLockedCashBalance($acc), $locked->getAmount()) < 0) {
            throw WebException::conflict('Insufficient society cash balance to reimburse this claim.');
        }
    }

    private function computeLockedCashBalance(SocietyAccount $acc): string
    {
        /** @var list<TreasuryTransaction> $txs */
        $txs = $this->em->getRepository(TreasuryTransaction::class)->findBy(['societyAccount' => $acc]);
        $cash = MoneyMath::normalize($acc->getOpeningBalance());
        foreach ($txs as $tx) {
            $cash = $tx->getDirection() === 'inflow'
                ? MoneyMath::add($cash, $tx->getAmount())
                : MoneyMath::sub($cash, $tx->getAmount());
        }
        return $cash;
    }
}
