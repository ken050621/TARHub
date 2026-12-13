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
use Doctrine\DBAL\LockMode;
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

    public function updateSemesterPoolCap(int $accountId, string $rawCap): SocietyAccount
    {
        $cap = MoneyMath::normalize($rawCap);
        if (MoneyMath::cmp($cap, '0.00') <= 0) {
            throw WebException::unprocessable('Semester pool cap must be greater than RM 0.00.');
        }

        return $this->em->wrapInTransaction(function () use ($accountId, $cap): SocietyAccount {
            /** @var SocietyAccountRepository $accRepo */
            $accRepo = $this->em->getRepository(SocietyAccount::class);
            $acc = $accRepo->findForUpdate($accountId);
            if ($acc === null) {
                throw WebException::notFound('Society treasury account not found.');
            }
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            $reserved = $budgetRepo->sumReservedCeilings($acc);
            if (MoneyMath::cmp($cap, $reserved) < 0) {
                throw WebException::conflict("Semester pool cap (RM {$cap}) cannot be below reserved event budgets (RM {$reserved}).");
            }
            $acc->setSemesterPoolCap($cap);
            $this->em->flush();
            return $acc;
        });
    }

    /**
     * @return array{societyId: int, semesterPoolCap: string, allocatedTotal: string, remainingPool: string}
     */
    public function getPoolAvailability(int $societyId): array
    {
        $acc = $this->getActiveAccount($societyId);
        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $allocated = $budgetRepo->sumReservedCeilings($acc);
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
        $account = $this->getActiveAccount($dto->societyId);
        return $this->em->wrapInTransaction(function () use ($dto, $account): ClearanceResultResponseDTO {
            $this->em->refresh($account, LockMode::PESSIMISTIC_WRITE);
            $existing = $this->em->getRepository(ClearanceApiLog::class)->findOneBy(['requestId' => $dto->requestId]);
            if ($existing !== null) {
                return $this->replayClearance($existing, $dto);
            }

            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            $current = $dto->eventId === null ? null : $budgetRepo->findOneBy(['event' => $dto->eventId, 'societyAccount' => $account]);
            $reserved = $budgetRepo->sumReservedCeilings($account, $current?->getId());
            $available = MoneyMath::sub($account->getSemesterPoolCap(), $reserved);

            $approved = MoneyMath::cmp($available, $dto->requestedAmount) >= 0;
            $decision = $approved ? 'approved' : 'insufficient_funds';
            $remarks = $approved
                ? 'Sufficient uncommitted funds in the semester budget pool.'
                : "Requested RM {$dto->requestedAmount} exceeds available RM {$available}.";

            $log = new ClearanceApiLog($account, $dto->requestId, $dto->eventId, $dto->requestedAmount, $available, $decision, $remarks);
            $this->em->persist($log);
            $this->em->flush();

            return new ClearanceResultResponseDTO(false, $decision, $available, $remarks);
        });
    }

    private function replayClearance(ClearanceApiLog $existing, FinancialClearanceRequestDTO $dto): ClearanceResultResponseDTO
    {
        if ($existing->getSocietyAccount()->getSociety()->getId() !== $dto->societyId
            || $existing->getExternalEventId() !== $dto->eventId
            || MoneyMath::cmp($existing->getRequestedAmount(), $dto->requestedAmount) !== 0) {
            throw WebException::conflict('Idempotency conflict: request ID already used with a different payload.');
        }
        return new ClearanceResultResponseDTO(true, $existing->getDecisionStatus(), $existing->getAvailableBalanceSnapshot(), $existing->getRemarks());
    }

    public function allocateOrUpdateCeiling(int $societyId, int $eventId, string $ceilingAmount): EventBudget
    {
        $ceiling = MoneyMath::normalize($ceilingAmount);
        if (MoneyMath::cmp($ceiling, '0.00') <= 0) {
            throw WebException::unprocessable('Event budget ceiling must be greater than RM 0.00.');
        }

        $account = $this->getActiveAccount($societyId);
        return $this->em->wrapInTransaction(function () use ($societyId, $eventId, $ceiling, $account): EventBudget {
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            /** @var ExpenseClaimRepository $claimRepo */
            $claimRepo = $this->em->getRepository(ExpenseClaim::class);

            $this->em->refresh($account, LockMode::PESSIMISTIC_WRITE);
            /** @var Event|null $event */
            $event = $this->em->find(Event::class, $eventId);
            if ($event === null || (int) $event->getSociety()->getId() !== $societyId) {
                throw WebException::notFound('Event not found for this society.');
            }
            if ($event->getStatus() === 'cancelled') {
                throw WebException::conflict('Budgets cannot be allocated to cancelled events.');
            }

            /** @var EventBudget|null $existing */
            $existing = $budgetRepo->findOneBy(['event' => $event]);
            if ($existing !== null) {
                $this->em->refresh($existing, LockMode::PESSIMISTIC_WRITE);
            }
            $others = $budgetRepo->sumReservedCeilings($account, $existing?->getId());
            if (MoneyMath::cmp(MoneyMath::add($others, $ceiling), MoneyMath::normalize($account->getSemesterPoolCap())) > 0) {
                throw WebException::conflict('Total active event ceilings would exceed society semester pool cap.');
            }

            $committed = $existing !== null ? $claimRepo->sumCommittedForBudget($existing) : '0.00';
            if (MoneyMath::cmp($ceiling, $committed) < 0) {
                throw WebException::conflict("Ceiling (RM {$ceiling}) cannot be below committed spend (RM {$committed}).");
            }
            if ($existing !== null) {
                $lineSum = $this->sumLineItemAllocations($existing);
                if (MoneyMath::cmp($ceiling, $lineSum) < 0) {
                    throw WebException::conflict("Ceiling (RM {$ceiling}) cannot be below existing category allocations (RM {$lineSum}).");
                }
            }

            if ($existing === null) {
                $existing = new EventBudget($account, $event, $ceiling);
                $this->em->persist($existing);
            } else {
                $existing->setCeilingAmount($ceiling);
                $existing->setStatus('active');
            }

            $this->em->flush();
            return $existing;
        });
    }

    public function addLineItem(int $budgetId, string $categoryName, string $amount, ?int $expectedSocietyId = null): BudgetLineItem
    {
        $cat = trim($categoryName);
        if ($cat === '' || mb_strlen($cat, 'UTF-8') > 80) {
            throw WebException::unprocessable('Category name must be between 1 and 80 characters.');
        }
        $cleanAmt = MoneyMath::normalize($amount);
        if (MoneyMath::cmp($cleanAmt, '0.00') <= 0) {
            throw WebException::unprocessable('Line item allocation must be greater than RM 0.00.');
        }

        return $this->em->wrapInTransaction(function () use ($budgetId, $cat, $cleanAmt, $expectedSocietyId): BudgetLineItem {
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            $budget = $budgetRepo->findForUpdate($budgetId);
            if ($budget === null) {
                throw WebException::notFound('Event budget not found.');
            }
            if ($expectedSocietyId !== null && (int) $budget->getSocietyAccount()->getSociety()->getId() !== $expectedSocietyId) {
                throw WebException::forbidden('Cross-society budget modification is forbidden.');
            }
            if ($budget->getStatus() === 'released') {
                throw WebException::conflict('Cannot add line items to a released event budget.');
            }

            /** @var list<BudgetLineItem> $lines */
            $lines = $this->em->getRepository(BudgetLineItem::class)->findBy(['eventBudget' => $budget]);
            $sum = '0.00';
            foreach ($lines as $l) {
                if (strcasecmp($l->getCategoryName(), $cat) === 0) {
                    throw WebException::conflict("Line item category '{$cat}' already exists.");
                }
                $sum = MoneyMath::add($sum, $l->getAllocatedAmount());
            }

            if (MoneyMath::cmp(MoneyMath::add($sum, $cleanAmt), $budget->getCeilingAmount()) > 0) {
                throw WebException::conflict('Line item total exceeds parent event budget ceiling.');
            }

            $item = new BudgetLineItem($budget, $cat, $cleanAmt);
            $this->em->persist($item);
            $this->em->flush();
            return $item;
        });
    }

    public function deleteLineItem(int $budgetId, int $lineItemId, ?int $expectedSocietyId = null): void
    {
        $this->em->wrapInTransaction(function () use ($budgetId, $lineItemId, $expectedSocietyId): void {
            /** @var EventBudgetRepository $budgetRepo */
            $budgetRepo = $this->em->getRepository(EventBudget::class);
            $budget = $budgetRepo->findForUpdate($budgetId);
            if ($budget === null) {
                throw WebException::notFound('Event budget not found.');
            }
            if ($expectedSocietyId !== null && (int) $budget->getSocietyAccount()->getSociety()->getId() !== $expectedSocietyId) {
                throw WebException::forbidden('Cross-society budget modification is forbidden.');
            }
            if ($budget->getStatus() === 'released') {
                throw WebException::conflict('Cannot delete categories from a released event budget.');
            }

            $item = $this->em->find(BudgetLineItem::class, $lineItemId);
            if (!$item instanceof BudgetLineItem || (int) $item->getEventBudget()->getId() !== (int) $budget->getId()) {
                throw WebException::notFound('Expense category line item not found for this budget.');
            }

            $this->assertLineItemDeletable($budget, $item);
            $this->em->remove($item);
            $this->em->flush();
        });
    }

    private function assertLineItemDeletable(EventBudget $budget, BudgetLineItem $item): void
    {
        $cat = $item->getCategoryName();
        $claimCount = (int) $this->em->createQueryBuilder()
            ->select('COUNT(c.id)')
            ->from(ExpenseClaim::class, 'c')
            ->where('c.eventBudget = :budget')
            ->andWhere('c.budgetLineItem = :item OR LOWER(c.categoryName) = :catLower')
            ->setParameter('budget', $budget)
            ->setParameter('item', $item)
            ->setParameter('catLower', mb_strtolower($cat, 'UTF-8'))
            ->getQuery()
            ->getSingleScalarResult();

        $txCount = $this->countMatchingCategoryTransactions($budget, $cat);
        if ($claimCount > 0 || $txCount > 0) {
            throw WebException::conflict(
                "Cannot delete category '{$cat}' because it is referenced by {$claimCount} existing expense claim(s) and {$txCount} ledger transaction(s). Keeping it preserves historical financial records."
            );
        }
    }

    private function countMatchingCategoryTransactions(EventBudget $budget, string $categoryName): int
    {
        /** @var list<TreasuryTransaction> $txs */
        $txs = $this->em->getRepository(TreasuryTransaction::class)->findBy(['eventBudget' => $budget]);
        $needle = '(' . mb_strtolower($categoryName, 'UTF-8') . ')';
        $count = 0;
        foreach ($txs as $tx) {
            $claimCat = $tx->getType() === 'claim_reimbursement'
                && str_contains(mb_strtolower($tx->getDescription(), 'UTF-8'), $needle);
            if ($claimCat) {
                $count++;
            }
        }
        return $count;
    }

    private function sumLineItemAllocations(EventBudget $budget): string
    {
        /** @var list<BudgetLineItem> $lines */
        $lines = $this->em->getRepository(BudgetLineItem::class)->findBy(['eventBudget' => $budget]);
        $sum = '0.00';
        foreach ($lines as $l) {
            $sum = MoneyMath::add($sum, $l->getAllocatedAmount());
        }
        return $sum;
    }

    /**
     * @return array{eventId: int, releasedAmount: string, status: string}
     */
    public function releaseEventBudget(int $eventId): array
    {
        $event = $this->em->find(Event::class, $eventId);
        if ($event === null || $event->getStatus() !== 'cancelled') {
            throw WebException::conflict('Only a cancelled event can release its budget.');
        }
        /** @var EventBudget|null $budget */
        $budget = $this->em->getRepository(EventBudget::class)->findOneBy(['event' => $eventId]);
        if ($budget === null) {
            return ['eventId' => $eventId, 'releasedAmount' => '0.00', 'status' => 'no_active_budget'];
        }

        return $this->em->wrapInTransaction(function () use ($eventId, $budget): array {
            $this->em->refresh($budget->getSocietyAccount(), LockMode::PESSIMISTIC_WRITE);
            $this->em->refresh($budget, LockMode::PESSIMISTIC_WRITE);
            if ($budget->getStatus() === 'released') {
                return ['eventId' => $eventId, 'releasedAmount' => '0.00', 'status' => 'no_active_budget'];
            }
            /** @var ExpenseClaimRepository $claimRepo */
            $claimRepo = $this->em->getRepository(ExpenseClaim::class);
            $committed = $claimRepo->sumCommittedForBudget($budget);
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
}
