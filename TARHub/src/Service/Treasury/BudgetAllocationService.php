<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Service\Treasury;

use App\DTO\Request\FinancialClearanceRequestDTO;
use App\DTO\Response\ClearanceResultResponseDTO;
use App\Entity\Proposal\Event;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClearanceApiLog;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Repository\EventBudgetRepository;
use App\Repository\ExpenseClaimRepository;
use App\Repository\SocietyAccountRepository;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;

final readonly class BudgetAllocationService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function getActiveAccount(int $societyId, string $term = '2026-S2'): SocietyAccount
    {
        /** @var SocietyAccountRepository $repo */
        $repo = $this->em->getRepository(SocietyAccount::class);
        $acc = $repo->findActiveForSociety($societyId, $term);
        if ($acc === null) {
            throw WebException::notFound('Active society treasury account not found.');
        }
        return $acc;
    }

    /**
     * @return array{societyId: int, semesterPoolCap: string, allocatedTotal: string, remainingPool: string}
     */
    public function getPoolAvailability(int $societyId): array
    {
        $acc = $this->getActiveAccount($societyId);
        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $allocated = $budgetRepo->sumActiveCeilings($acc);
        $cap = MoneyMath::normalize($acc->getSemesterPoolCap());
        return [
            'societyId'       => $societyId,
            'semesterPoolCap' => $cap,
            'allocatedTotal'  => $allocated,
            'remainingPool'   => MoneyMath::sub($cap, $allocated),
        ];
    }

    public function evaluateFinancialClearance(FinancialClearanceRequestDTO $dto): ClearanceResultResponseDTO
    {
        /** @var ClearanceApiLog|null $existing */
        $existing = $this->em->getRepository(ClearanceApiLog::class)->findOneBy(['requestId' => $dto->requestId]);
        if ($existing !== null) {
            if ((int) $existing->getSocietyAccount()->getSociety()->getId() !== $dto->societyId || MoneyMath::cmp($existing->getRequestedAmount(), $dto->requestedAmount) !== 0) {
                throw WebException::conflict('Idempotency conflict: request_id already used with different payload.');
            }
            return new ClearanceResultResponseDTO(
                true,
                $existing->getDecisionStatus(),
                $existing->getAvailableBalanceSnapshot(),
                $existing->getRemarks(),
            );
        }

        return $this->em->wrapInTransaction(function () use ($dto): ClearanceResultResponseDTO {
            $acc = $this->getActiveAccount($dto->societyId);
            /** @var SocietyAccountRepository $accRepo */
            $accRepo = $this->em->getRepository(SocietyAccount::class);
            /** @var SocietyAccount $locked */
            $locked = $accRepo->findForUpdate((int) $acc->getId());
            $available = $this->computeAvailablePoolAndLiquid($locked);

            $approved = MoneyMath::cmp($available, $dto->requestedAmount) >= 0;
            $decision = $approved ? 'approved' : 'insufficient_funds';
            $remarks = $approved
                ? 'Sufficient uncommitted society pool & liquid balance.'
                : "Requested RM {$dto->requestedAmount} exceeds available RM {$available}.";

            $log = new ClearanceApiLog($locked, $dto->requestId, $dto->eventId, $dto->requestedAmount, $available, $decision, $remarks);
            $this->em->persist($log);
            $this->em->flush();

            return new ClearanceResultResponseDTO(false, $decision, $available, $remarks);
        });
    }

    public function allocateOrUpdateCeiling(int $societyId, int $eventId, string $ceilingAmount): EventBudget
    {
        $ceiling = MoneyMath::normalize($ceilingAmount);
        if (MoneyMath::cmp($ceiling, '0.00') <= 0) {
            throw WebException::unprocessable('Event budget ceiling must be greater than RM 0.00.');
        }

        return $this->em->wrapInTransaction(function () use ($societyId, $eventId, $ceiling): EventBudget {
            $acc = $this->getActiveAccount($societyId);
            /** @var SocietyAccountRepository $accRepo */
            $accRepo = $this->em->getRepository(SocietyAccount::class);
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            /** @var ExpenseClaimRepository $claimRepo */
            $claimRepo = $this->em->getRepository(ExpenseClaim::class);

            /** @var SocietyAccount $locked */
            $locked = $accRepo->findForUpdate((int) $acc->getId());
            /** @var Event|null $event */
            $event = $this->em->find(Event::class, $eventId);
            if ($event === null || (int) $event->getSociety()->getId() !== $societyId) {
                throw WebException::notFound('Event not found for this society.');
            }

            /** @var EventBudget|null $existing */
            $existing = $budgetRepo->findOneBy(['event' => $event]);
            $others = $budgetRepo->sumActiveCeilings($locked, $existing?->getId());
            if (MoneyMath::cmp(MoneyMath::add($others, $ceiling), MoneyMath::normalize($locked->getSemesterPoolCap())) > 0) {
                throw WebException::conflict('Total active event ceilings would exceed society semester pool cap.');
            }

            $committed = $existing !== null ? $claimRepo->sumCommittedForBudget($existing) : '0.00';
            if (MoneyMath::cmp($ceiling, $committed) < 0) {
                throw WebException::conflict("Ceiling (RM {$ceiling}) cannot be below committed spend (RM {$committed}).");
            }

            if ($existing === null) {
                $existing = new EventBudget($locked, $event, $ceiling);
                $this->em->persist($existing);
            } else {
                $existing->setCeilingAmount($ceiling);
                $existing->setStatus('active');
            }

            $this->em->flush();
            return $existing;
        });
    }

    public function addLineItem(int $budgetId, string $categoryName, string $amount): BudgetLineItem
    {
        $cleanAmt = MoneyMath::normalize($amount);
        return $this->em->wrapInTransaction(function () use ($budgetId, $categoryName, $cleanAmt): BudgetLineItem {
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            $budget = $budgetRepo->findForUpdate($budgetId);
            if ($budget === null) {
                throw WebException::notFound('Event budget not found.');
            }

            /** @var list<BudgetLineItem> $lines */
            $lines = $this->em->getRepository(BudgetLineItem::class)->findBy(['eventBudget' => $budget]);
            $sum = '0.00';
            foreach ($lines as $l) {
                if (strcasecmp($l->getCategoryName(), trim($categoryName)) === 0) {
                    throw WebException::conflict("Line item category '{$categoryName}' already exists.");
                }
                $sum = MoneyMath::add($sum, $l->getAllocatedAmount());
            }

            if (MoneyMath::cmp(MoneyMath::add($sum, $cleanAmt), $budget->getCeilingAmount()) > 0) {
                throw WebException::conflict('Line item total exceeds parent event budget ceiling.');
            }

            $item = new BudgetLineItem($budget, $categoryName, $cleanAmt);
            $this->em->persist($item);
            $this->em->flush();
            return $item;
        });
    }

    /**
     * @return array{eventId: int, releasedAmount: string, status: string}
     */
    public function releaseEventBudget(int $eventId): array
    {
        return $this->em->wrapInTransaction(function () use ($eventId): array {
            /** @var EventBudget|null $budget */
            $budget = $this->em->getRepository(EventBudget::class)->findOneBy(['event' => $eventId]);
            if ($budget === null || $budget->getStatus() === 'released') {
                return ['eventId' => $eventId, 'releasedAmount' => '0.00', 'status' => 'no_active_budget'];
            }

            $committed = $this->sumCommittedSpend($budget);
            $released = MoneyMath::sub($budget->getCeilingAmount(), $committed);
            if (MoneyMath::cmp($released, '0.00') < 0) {
                $released = '0.00';
            }

            $budget->setCeilingAmount($committed);
            $budget->setStatus('released');
            $this->em->flush();
            return ['eventId' => $eventId, 'releasedAmount' => $released, 'status' => 'released'];
        });
    }

    private function sumActiveCeilings(SocietyAccount $acc, ?int $excludeId = null): string
    {
        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        return $budgetRepo->sumActiveCeilings($acc, $excludeId);
    }

    private function sumCommittedSpend(EventBudget $budget): string
    {
        /** @var ExpenseClaimRepository $claimRepo */
        $claimRepo = $this->em->getRepository(ExpenseClaim::class);
        return $claimRepo->sumCommittedForBudget($budget);
    }

    private function computeAvailablePoolAndLiquid(SocietyAccount $acc): string
    {
        $remainingPool = MoneyMath::sub(MoneyMath::normalize($acc->getSemesterPoolCap()), $this->sumActiveCeilings($acc));
        /** @var list<TreasuryTransaction> $txs */
        $txs = $this->em->getRepository(TreasuryTransaction::class)->findBy(['societyAccount' => $acc]);
        $cash = MoneyMath::normalize($acc->getOpeningBalance());
        foreach ($txs as $tx) {
            $cash = $tx->getDirection() === 'inflow'
                ? MoneyMath::add($cash, $tx->getAmount())
                : MoneyMath::sub($cash, $tx->getAmount());
        }
        return MoneyMath::cmp($remainingPool, '0.00') >= 0 ? $remainingPool : $cash;
    }
}
