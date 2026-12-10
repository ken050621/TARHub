<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Service\Treasury;

use App\Core\InternalApiClient;
use App\DTO\Request\CreateSponsorshipRequestDTO;
use App\DTO\Request\SubmitClaimRequestDTO;
use App\Entity\Auth\User;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClaimStatusHistory;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\Sponsorship;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Pattern\State\ClaimStateFactory;
use App\Repository\ExpenseClaimRepository;
use App\Security\AesGcmCipher;
use App\Security\FileUploadGuard;
use App\Utils\DataMasker;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;

final readonly class SponsorshipClaimService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
        private AesGcmCipher $cipher,
    ) {
    }

    public function createSponsorship(CreateSponsorshipRequestDTO $dto): Sponsorship
    {
        $acc = (new BudgetAllocationService($this->em))->getActiveAccount($dto->societyId);
        $budget = $dto->budgetId !== null ? $this->em->find(EventBudget::class, $dto->budgetId) : null;
        $code = 'SPN-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $aad = 'sponsorship:' . $code;

        $s = new Sponsorship(
            $acc,
            $budget,
            $code,
            $dto->sponsorName,
            $dto->sponsorshipType,
            $dto->pledgedAmount,
            DataMasker::maskEmail($dto->liaisonEmail),
            $this->cipher->encrypt($dto->liaisonEmail, $aad),
            DataMasker::maskBankAccount($dto->bankAccount),
            $this->cipher->encrypt($dto->bankAccount, $aad),
        );
        $this->em->persist($s);
        $this->em->flush();
        return $s;
    }

    public function logSponsorshipTranche(int $sponsorshipId, string $amount, int $actorId): Sponsorship
    {
        /** @var Sponsorship|null $s */
        $s = $this->em->find(Sponsorship::class, $sponsorshipId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($s === null || $actor === null || $s->getSponsorshipType() !== 'cash') {
            throw WebException::notFound('Cash sponsorship not found.');
        }

        $tranche = MoneyMath::normalize($amount);
        $newTotal = MoneyMath::add($s->getReceivedAmount(), $tranche);
        if (MoneyMath::cmp($newTotal, $s->getPledgedAmount()) > 0) {
            throw WebException::conflict('Cumulative sponsorship inflows cannot exceed pledged amount.');
        }

        $s->setReceivedAmount($newTotal);
        $s->setStatus(MoneyMath::cmp($newTotal, $s->getPledgedAmount()) === 0 ? 'paid' : 'partial');

        $tx = new TreasuryTransaction(
            $s->getSocietyAccount(),
            $s->getEventBudget(),
            $s,
            null,
            $actor,
            'sponsorship_inflow',
            'bank',
            'inflow',
            $tranche,
            "Sponsorship tranche from {$s->getSponsorName()}"
        );
        $this->em->persist($tx);
        $this->em->flush();
        return $s;
    }

    /**
     * Society-Owner-only AES-256-GCM decryption with record-bound AAD.
     *
     * @return array{email: string, bankAccount: string}
     */
    public function decryptSponsorship(int $sponsorshipId, int $actorId): array
    {
        /** @var Sponsorship|null $s */
        $s = $this->em->find(Sponsorship::class, $sponsorshipId);
        if ($s === null) {
            throw WebException::notFound('Sponsorship not found.');
        }

        $socId = (int) $s->getSocietyAccount()->getSociety()->getId();
        (new TreasuryLedgerService($this->em, $this->apiClient))->verifyOwnerViaModule1($actorId, $socId);

        $aad = 'sponsorship:' . $s->getSponsorCode();
        return [
            'email'       => $this->cipher->decrypt($s->getLiaisonEmailEncrypted(), $aad),
            'bankAccount' => $this->cipher->decrypt($s->getBankAccountEncrypted(), $aad),
        ];
    }

    /**
     * Society-Owner-only AES-256-GCM decryption of claimant payout bank account.
     */
    public function decryptClaimPayout(int $claimId, int $actorId): string
    {
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, $claimId);
        if ($claim === null || $claim->getPayoutBankEncrypted() === null) {
            throw WebException::notFound('Encrypted claimant payout bank record not found.');
        }

        $socId = (int) $claim->getEventBudget()->getSocietyAccount()->getSociety()->getId();
        (new TreasuryLedgerService($this->em, $this->apiClient))->verifyOwnerViaModule1($actorId, $socId);

        return $this->cipher->decrypt($claim->getPayoutBankEncrypted(), 'expense_claim:' . $claim->getClaimCode());
    }

    /**
     * @param array<string, mixed>|null $receiptFile
     */
    /**
     * @param array<string, mixed>|null $receiptFile
     */
    public function submitClaim(SubmitClaimRequestDTO $dto, ?array $receiptFile, string $receiptDir): ExpenseClaim
    {
        /** @var EventBudget|null $budget */
        $budget = $this->em->find(EventBudget::class, $dto->budgetId);
        /** @var User|null $claimant */
        $claimant = $this->em->find(User::class, $dto->claimantId);
        if ($budget === null || $claimant === null || $budget->getStatus() !== 'active') {
            throw WebException::conflict('Claims require an active Event Budget.');
        }

        if (MoneyMath::cmp($dto->amount, $budget->getCeilingAmount()) > 0) {
            throw WebException::conflict("Claim (RM {$dto->amount}) exceeds event budget ceiling (RM {$budget->getCeilingAmount()}).");
        }

        $lineItem = $dto->lineItemId !== null ? $this->em->find(BudgetLineItem::class, $dto->lineItemId) : null;
        $resolvedCat = $lineItem instanceof BudgetLineItem ? $lineItem->getCategoryName() : $dto->categoryName;

        $code = 'CLM-' . date('Y') . '-' . strtoupper(bin2hex(random_bytes(3)));
        $aad = 'expense_claim:' . $code;
        $masked = $dto->payoutBank !== '' ? DataMasker::maskBankAccount($dto->payoutBank) : null;
        $enc = $dto->payoutBank !== '' ? $this->cipher->encrypt($dto->payoutBank, $aad) : null;

        $claim = new ExpenseClaim($budget, $lineItem, $claimant, $code, $resolvedCat, $dto->amount, $dto->description, $masked, $enc);
        if ($lineItem instanceof BudgetLineItem && MoneyMath::cmp($dto->amount, $lineItem->getAllocatedAmount()) > 0) {
            $claim->setCategoryOverrunWarning(true);
        }
        $this->em->persist($claim);

        if ($receiptFile !== null && ($receiptFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
            $meta = FileUploadGuard::storeReceipt($receiptFile, $receiptDir);
            $this->em->persist(new ClaimReceipt(
                $claim,
                $meta['originalFilename'],
                $meta['storedFilename'],
                $meta['mimeType'],
                $meta['fileSizeBytes'],
                $meta['sha256Checksum']
            ));
        }

        $this->em->persist(new ClaimStatusHistory($claim, $claimant, 'new', 'submitted', 'Claim submitted.'));
        $this->em->flush();
        return $claim;
    }

    /**
     * @param array<string, mixed> $receiptFile
     */
    public function attachReceipt(int $claimId, int $actorId, array $receiptFile, string $receiptDir): ClaimReceipt
    {
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, $claimId);
        if ($claim === null) {
            throw WebException::notFound('Expense claim not found.');
        }

        $meta = FileUploadGuard::storeReceipt($receiptFile, $receiptDir);
        $receipt = new ClaimReceipt(
            $claim,
            $meta['originalFilename'],
            $meta['storedFilename'],
            $meta['mimeType'],
            $meta['fileSizeBytes'],
            $meta['sha256Checksum']
        );
        $this->em->persist($receipt);
        $this->em->flush();
        return $receipt;
    }

    public function transitionClaim(int $claimId, string $targetStatus, int $actorId, string $remarks = ''): ExpenseClaim
    {
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($actor === null) {
            throw WebException::unauthorized();
        }

        $claim = $this->em->find(ExpenseClaim::class, $claimId);
        if ($claim === null) {
            throw WebException::notFound('Expense claim not found.');
        }

        $claim = $this->em->wrapInTransaction(function () use ($claimId, $claim, $targetStatus, $actor, $actorId, $remarks): ExpenseClaim {
            if ($targetStatus === 'approved') {
                $budget = $claim->getEventBudget();
                $this->em->refresh($budget, \Doctrine\DBAL\LockMode::PESSIMISTIC_WRITE);
                if ($budget->getStatus() === 'released') {
                    throw WebException::conflict('Claims cannot be approved after the event budget has been released.');
                }
            }
            /** @var ExpenseClaimRepository $claimRepo */
            $claimRepo = $this->em->getRepository(ExpenseClaim::class);
            $locked = $claimRepo->findForUpdate($claimId);
            if ($locked === null) {
                throw WebException::notFound('Expense claim not found.');
            }

            $socId = (int) $locked->getEventBudget()->getSocietyAccount()->getSociety()->getId();
            if ($targetStatus === 'reimbursed') {
                $metrics = (new TreasuryLedgerService($this->em, $this->apiClient))->getDashboardMetrics($socId);
                if (MoneyMath::cmp((string) $metrics['liveBalance'], $locked->getAmount()) < 0) {
                    throw WebException::conflict('Insufficient society cash balance to reimburse this claim.');
                }
            }

            $fromStatus = $locked->getStatus();
            $locked->applyStateTransition(ClaimStateFactory::forStatus($fromStatus), $targetStatus, $actorId, $remarks);
            $this->em->persist(new ClaimStatusHistory($locked, $actor, $fromStatus, $targetStatus, $remarks !== '' ? $remarks : "Transitioned to {$targetStatus}."));

            if ($targetStatus === 'reimbursed') {
                $this->em->persist(new TreasuryTransaction(
                    $locked->getEventBudget()->getSocietyAccount(),
                    $locked->getEventBudget(),
                    null,
                    $locked,
                    $actor,
                    'claim_reimbursement',
                    'bank',
                    'outflow',
                    $locked->getAmount(),
                    "Claim {$locked->getClaimCode()} reimbursement ({$locked->getCategoryName()})"
                ));
            }

            $this->em->flush();
            return $locked;
        });

        $this->apiClient->post('/api/v1/notifications/dispatch', [
            'targetType' => 'USERS',
            'userIds'    => [(int) $claim->getClaimant()->getId()],
            'title'      => "Expense Claim {$claim->getClaimCode()} — " . ucfirst(str_replace('_', ' ', $targetStatus)),
            'message'    => "Your claim of RM {$claim->getAmount()} ({$claim->getCategoryName()}) is now '{$targetStatus}'.",
        ]);

        return $claim;
    }
}
