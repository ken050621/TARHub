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
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClaimStatusHistory;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\Sponsorship;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Pattern\State\ClaimStateFactory;
use App\Repository\EventBudgetRepository;
use App\Repository\ExpenseClaimRepository;
use App\Repository\SocietyAccountRepository;
use App\Security\AesGcmCipher;
use App\Security\FileUploadGuard;
use App\Utils\DataMasker;
use App\Utils\MoneyMath;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;
use Throwable;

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
        if (!DataMasker::isDigitsOnlyBankAccount($dto->bankAccount)) {
            throw WebException::unprocessable('Bank account number must contain digits only (0-9, max 60 digits), with no letters, spaces, or punctuation.');
        }
        $acc = (new BudgetAllocationService($this->em))->getActiveAccount($dto->societyId);
        $budget = null;
        if ($dto->budgetId !== null) {
            /** @var EventBudget|null $budget */
            $budget = $this->em->find(EventBudget::class, $dto->budgetId);
            if ($budget === null || (int) $budget->getSocietyAccount()->getSociety()->getId() !== $dto->societyId) {
                throw WebException::forbidden('Selected event budget does not belong to this society.');
            }
        }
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

    public function logSponsorshipTranche(
        int $sponsorshipId,
        string $amount,
        int $actorId,
        ?int $expectedSocietyId = null,
    ): Sponsorship {
        $tranche = MoneyMath::normalize($amount);
        if (MoneyMath::cmp($tranche, '0.00') <= 0) {
            throw WebException::unprocessable('Sponsorship tranche must be greater than RM 0.00.');
        }

        return $this->em->wrapInTransaction(function () use ($sponsorshipId, $tranche, $actorId, $expectedSocietyId): Sponsorship {
            /** @var Sponsorship|null $s */
            $s = $this->em->find(Sponsorship::class, $sponsorshipId, LockMode::PESSIMISTIC_WRITE);
            /** @var User|null $actor */
            $actor = $this->em->find(User::class, $actorId);
            if ($s === null || $actor === null || $s->getSponsorshipType() !== 'cash') {
                throw WebException::notFound('Cash sponsorship not found.');
            }
            $acc = $s->getSocietyAccount();
            $this->em->refresh($acc, LockMode::PESSIMISTIC_WRITE);
            if ($expectedSocietyId !== null && (int) $acc->getSociety()->getId() !== $expectedSocietyId) {
                throw WebException::forbidden('Cross-society sponsorship modification is forbidden.');
            }
            if ($s->getStatus() === 'cancelled') {
                throw WebException::conflict('Cannot log cash tranches on a cancelled sponsorship.');
            }

            $newTotal = MoneyMath::add($s->getReceivedAmount(), $tranche);
            if (MoneyMath::cmp($newTotal, $s->getPledgedAmount()) > 0) {
                throw WebException::conflict('Cumulative sponsorship inflows cannot exceed pledged amount.');
            }

            $s->setReceivedAmount($newTotal);
            $s->setStatus(MoneyMath::cmp($newTotal, $s->getPledgedAmount()) === 0 ? 'paid' : 'partial');

            $this->em->persist(new TreasuryTransaction(
                $acc,
                $s->getEventBudget(),
                $s,
                null,
                $actor,
                'sponsorship_inflow',
                'bank',
                'inflow',
                $tranche,
                "Sponsorship tranche from {$s->getSponsorName()}"
            ));
            $this->em->flush();
            return $s;
        });
    }

    /**
     * Society-Owner-only AES-256-GCM decryption with record-bound AAD.
     *
     * @return array{email: string, bankAccount: string}
     */
    public function decryptSponsorship(int $sponsorshipId, int $actorId, ?int $expectedSocietyId = null): array
    {
        /** @var Sponsorship|null $s */
        $s = $this->em->find(Sponsorship::class, $sponsorshipId);
        if ($s === null) {
            throw WebException::notFound('Sponsorship not found.');
        }

        $socId = (int) $s->getSocietyAccount()->getSociety()->getId();
        if ($expectedSocietyId !== null && $socId !== $expectedSocietyId) {
            throw WebException::forbidden('Cross-society sponsorship decryption is forbidden.');
        }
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
    public function decryptClaimPayout(int $claimId, int $actorId, ?int $expectedSocietyId = null): string
    {
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, $claimId);
        if ($claim === null || $claim->getPayoutBankEncrypted() === null) {
            throw WebException::notFound('Encrypted claimant payout bank record not found.');
        }

        $socId = (int) $claim->getEventBudget()->getSocietyAccount()->getSociety()->getId();
        if ($expectedSocietyId !== null && $socId !== $expectedSocietyId) {
            throw WebException::forbidden('Cross-society payout decryption is forbidden.');
        }
        (new TreasuryLedgerService($this->em, $this->apiClient))->verifyOwnerViaModule1($actorId, $socId);

        return $this->cipher->decrypt($claim->getPayoutBankEncrypted(), 'expense_claim:' . $claim->getClaimCode());
    }

    /**
     * @param array<string, mixed>|null $receiptFile
     */
    public function submitClaim(
        SubmitClaimRequestDTO $dto,
        ?array $receiptFile,
        string $receiptDir,
        ?int $expectedSocietyId = null,
    ): ExpenseClaim {
        $guard = $this->guard();
        $storedFilename = null;
        try {
            return $this->em->wrapInTransaction(function () use ($dto, $receiptFile, $receiptDir, $expectedSocietyId, $guard, &$storedFilename): ExpenseClaim {
                /** @var EventBudgetRepository $budgetRepo */
                $budgetRepo = $this->em->getRepository(EventBudget::class);
                /** @var ExpenseClaimRepository $claimRepo */
                $claimRepo = $this->em->getRepository(ExpenseClaim::class);

                $budget = $budgetRepo->findForUpdate($dto->budgetId);
                /** @var User|null $claimant */
                $claimant = $this->em->find(User::class, $dto->claimantId);
                if ($budget === null || $claimant === null || $budget->getStatus() !== 'active') {
                    throw WebException::conflict('Claims require an active Event Budget.');
                }

                $society = $budget->getSocietyAccount()->getSociety();
                if ($expectedSocietyId !== null && (int) $society->getId() !== $expectedSocietyId) {
                    throw WebException::forbidden('Selected event budget does not belong to this society.');
                }
                $guard->assertActiveMember($claimant, $society);

                $existingClaims = $claimRepo->sumNonRejectedForBudget($budget);
                if (MoneyMath::cmp(MoneyMath::add($existingClaims, $dto->amount), $budget->getCeilingAmount()) > 0) {
                    throw WebException::conflict("Cumulative claims (RM {$existingClaims} + RM {$dto->amount}) exceed budget ceiling (RM {$budget->getCeilingAmount()}).");
                }

                $lineItem = $guard->resolveValidatedLineItem($dto->lineItemId, $budget);
                $claim = $guard->buildExpenseClaim($dto, $budget, $lineItem, $claimant);
                $this->em->persist($claim);

                if ($receiptFile !== null && ($receiptFile['error'] ?? UPLOAD_ERR_NO_FILE) === UPLOAD_ERR_OK) {
                    $meta = FileUploadGuard::storeReceipt($receiptFile, $receiptDir);
                    $storedFilename = $meta['storedFilename'];
                    $this->em->persist($guard->buildClaimReceipt($claim, $meta));
                }

                $this->em->persist(new ClaimStatusHistory($claim, $claimant, 'new', 'submitted', 'Claim submitted.'));
                $this->em->flush();
                return $claim;
            });
        } catch (Throwable $e) {
            $guard->unlinkStoredReceipt($receiptDir, $storedFilename);
            throw $e;
        }
    }

    /**
     * @param array<string, mixed> $receiptFile
     */
    public function attachReceipt(
        int $claimId,
        int $actorId,
        array $receiptFile,
        string $receiptDir,
        ?int $expectedSocietyId = null,
    ): ClaimReceipt {
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, $claimId);
        if ($claim === null) {
            throw WebException::notFound('Expense claim not found.');
        }

        $guard = $this->guard();
        $socId = (int) $claim->getEventBudget()->getSocietyAccount()->getSociety()->getId();
        if ($expectedSocietyId !== null && $socId !== $expectedSocietyId) {
            throw WebException::forbidden('Cross-society receipt attachment is forbidden.');
        }
        $guard->assertReceiptAttachmentAccess($claim, $actorId, $socId);

        if (in_array($claim->getStatus(), ['rejected', 'reimbursed'], true)) {
            throw WebException::conflict('Cannot attach additional receipts to a rejected or reimbursed claim.');
        }

        $meta = FileUploadGuard::storeReceipt($receiptFile, $receiptDir);
        try {
            $receipt = $guard->buildClaimReceipt($claim, $meta);
            $this->em->persist($receipt);
            $this->em->flush();
            return $receipt;
        } catch (Throwable $e) {
            $guard->unlinkStoredReceipt($receiptDir, $meta['storedFilename']);
            throw $e;
        }
    }

    public function transitionClaim(
        int $claimId,
        string $targetStatus,
        int $actorId,
        string $remarks = '',
        ?int $expectedSocietyId = null,
    ): ExpenseClaim {
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        /** @var ExpenseClaim|null $ref */
        $ref = $this->em->find(ExpenseClaim::class, $claimId);
        if ($actor === null) {
            throw WebException::unauthorized();
        }
        if ($ref === null) {
            throw WebException::notFound('Expense claim not found.');
        }

        $guard = $this->guard();
        $accId = (int) $ref->getEventBudget()->getSocietyAccount()->getId();
        $budgetId = (int) $ref->getEventBudget()->getId();
        $claim = $this->em->wrapInTransaction(function () use ($claimId, $accId, $budgetId, $targetStatus, $actor, $actorId, $remarks, $expectedSocietyId, $guard): ExpenseClaim {
            /** @var SocietyAccountRepository $accRepo */
            $accRepo = $this->em->getRepository(SocietyAccount::class);
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            /** @var ExpenseClaimRepository $claimRepo */
            $claimRepo = $this->em->getRepository(ExpenseClaim::class);

            $acc = $accRepo->findForUpdate($accId);
            $budget = $budgetRepo->findForUpdate($budgetId);
            $locked = $claimRepo->findForUpdate($claimId);
            if ($acc === null || $budget === null || $locked === null) {
                throw WebException::notFound('Expense claim not found.');
            }
            if ($expectedSocietyId !== null && (int) $acc->getSociety()->getId() !== $expectedSocietyId) {
                throw WebException::forbidden('Cross-society claim transition is forbidden.');
            }

            $guard->guardTransitionRules($acc, $budget, $locked, $targetStatus, $actorId, $claimRepo);
            $fromStatus = $locked->getStatus();
            $locked->applyStateTransition(ClaimStateFactory::forStatus($fromStatus), $targetStatus, $actorId, $remarks);
            $this->em->persist(new ClaimStatusHistory($locked, $actor, $fromStatus, $targetStatus, $remarks !== '' ? $remarks : "Transitioned to {$targetStatus}."));

            if ($targetStatus === 'reimbursed') {
                $this->em->persist(new TreasuryTransaction(
                    $acc,
                    $budget,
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

    public function deleteClaim(int $claimId, int $userId, string $receiptDir): void
    {
        /** @var ExpenseClaim|null $claim */
        $claim = $this->em->find(ExpenseClaim::class, $claimId);
        if ($claim === null) {
            throw WebException::notFound('Expense claim not found.');
        }
        if ((int) $claim->getClaimant()->getId() !== $userId) {
            throw WebException::forbidden('You can only delete your own expense claims.');
        }
        if (!in_array($claim->getStatus(), ['submitted', 'amendment_requested'], true)) {
            throw WebException::conflict('Only submitted or amendment-requested claims can be deleted.');
        }

        /** @var list<ClaimReceipt> $receipts */
        $receipts = $this->em->getRepository(ClaimReceipt::class)->findBy(['expenseClaim' => $claim]);
        $baseDir = rtrim($receiptDir, '/\\') . DIRECTORY_SEPARATOR;
        foreach ($receipts as $rc) {
            $path = $baseDir . basename($rc->getStoredFilename());
            if (is_file($path)) {
                @unlink($path);
            }
            $this->em->remove($rc);
        }
        foreach ($this->em->getRepository(ClaimStatusHistory::class)->findBy(['expenseClaim' => $claim]) as $hist) {
            $this->em->remove($hist);
        }
        $this->em->remove($claim);
        $this->em->flush();
    }

    private function guard(): ClaimWorkflowGuard
    {
        return new ClaimWorkflowGuard($this->em, $this->cipher);
    }
}
