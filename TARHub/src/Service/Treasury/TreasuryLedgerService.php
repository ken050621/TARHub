<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Service\Treasury;

use App\Core\Clock;
use App\Core\InternalApiClient;
use App\Entity\Auth\User;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\ReconciliationSignoff;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Repository\EventBudgetRepository;
use App\Repository\ExpenseClaimRepository;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TreasuryLedgerService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
    ) {
    }

    /**
     * @return array<string, mixed>
     */
    public function getDashboardMetrics(int $societyId): array
    {
        $budgetSvc = new BudgetAllocationService($this->em);
        $acc = $budgetSvc->getActiveAccount($societyId);

        /** @var list<TreasuryTransaction> $txs */
        $txs = $this->em->getRepository(TreasuryTransaction::class)->findBy(
            ['societyAccount' => $acc],
            ['createdAt' => 'DESC']
        );

        $inflows = '0.00';
        $outflows = '0.00';
        $bankNet = MoneyMath::normalize($acc->getOpeningBalance());
        $pettyNet = '0.00';

        foreach ($txs as $tx) {
            $amt = MoneyMath::normalize($tx->getAmount());
            if ($tx->getDirection() === 'inflow') {
                $inflows = MoneyMath::add($inflows, $amt);
                $tx->getAccountType() === 'bank' ? $bankNet = MoneyMath::add($bankNet, $amt) : $pettyNet = MoneyMath::add($pettyNet, $amt);
            } else {
                $outflows = MoneyMath::add($outflows, $amt);
                $tx->getAccountType() === 'bank' ? $bankNet = MoneyMath::sub($bankNet, $amt) : $pettyNet = MoneyMath::sub($pettyNet, $amt);
            }
        }

        $liveBalance = MoneyMath::sub(MoneyMath::add(MoneyMath::normalize($acc->getOpeningBalance()), $inflows), $outflows);
        $earningsResp = $this->apiClient->get("/api/v1/tickets/society-earnings/{$societyId}");
        $liveEarnings = MoneyMath::normalize($earningsResp['data']['totalEarnings'] ?? '0.00');

        /** @var ExpenseClaimRepository $claimRepo */
        $claimRepo = $this->em->getRepository(ExpenseClaim::class);
        $approvedClaims = $claimRepo->findByAccount($acc, 'approved');

        $approvedUnpaid = '0.00';
        foreach ($approvedClaims as $c) {
            $approvedUnpaid = MoneyMath::add($approvedUnpaid, $c->getAmount());
        }

        return [
            'account'                 => $acc,
            'liveBalance'             => $liveBalance,
            'bankBalance'             => $bankNet,
            'pettyBalance'            => $pettyNet,
            'totalInflows'            => $inflows,
            'totalOutflows'           => $outflows,
            'liveEarnings'            => $liveEarnings,
            'approvedUnpaid'          => $approvedUnpaid,
            'pool'                    => $budgetSvc->getPoolAvailability($societyId),
            'recentLedger'            => array_slice($txs, 0, 8),
            'perEventMatrix'          => $this->buildPerEventMatrix($acc),
            'receiptVerificationRate' => $this->computeReceiptRate($acc),
        ];
    }

    /**
     * @return list<array<string, string>>
     */
    private function buildPerEventMatrix(SocietyAccount $acc): array
    {
        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $budgets = $budgetRepo->findByAccount($acc);
        $rows = [];
        foreach ($budgets as $b) {
            $eid = (int) $b->getEvent()->getId();
            $revResp = $this->apiClient->get("/api/v1/tickets/revenue/{$eid}");
            $ticketRev = MoneyMath::normalize($revResp['data']['grossTicketRevenue'] ?? '0.00');

            /** @var list<ExpenseClaim> $claims */
            $claims = $this->em->getRepository(ExpenseClaim::class)->findBy(['eventBudget' => $b]);
            $reimbursed = '0.00';
            $unpaid = '0.00';
            foreach ($claims as $c) {
                if ($c->getStatus() === 'reimbursed') {
                    $reimbursed = MoneyMath::add($reimbursed, $c->getAmount());
                } elseif ($c->getStatus() === 'approved') {
                    $unpaid = MoneyMath::add($unpaid, $c->getAmount());
                }
            }

            $committed = MoneyMath::add($reimbursed, $unpaid);
            $rows[] = [
                'budgetId'    => (string) $b->getId(),
                'eventId'     => (string) $eid,
                'eventTitle'  => $b->getEvent()->getTitle(),
                'startDate'   => $b->getEvent()->getStartTime()->format('Y-m-d'),
                'venueName'   => $b->getEvent()->getVenue()->getName(),
                'ceiling'     => $b->getCeilingAmount(),
                'ticketRev'   => $ticketRev,
                'settledOut'  => $reimbursed,
                'unpaidAppr'  => $unpaid,
                'committed'   => $committed,
                'remaining'   => MoneyMath::sub($b->getCeilingAmount(), $committed),
            ];
        }
        return $rows;
    }

    private function computeReceiptRate(SocietyAccount $acc): int
    {
        /** @var ExpenseClaimRepository $claimRepo */
        $claimRepo = $this->em->getRepository(ExpenseClaim::class);
        $claims = $claimRepo->findByAccount($acc, null, true);

        if ($claims === []) {
            return 100;
        }

        $withReceipt = 0;
        foreach ($claims as $c) {
            if ($this->em->getRepository(ClaimReceipt::class)->count(['expenseClaim' => $c]) > 0) {
                $withReceipt++;
            }
        }
        return (int) round(($withReceipt / count($claims)) * 100);
    }

    public function recordTicketSettlement(int $societyId, int $eventId, string $amount, int $actorId): TreasuryTransaction
    {
        $clean = MoneyMath::normalize($amount);
        if (MoneyMath::cmp($clean, '0.00') <= 0) {
            throw WebException::unprocessable('Ticket settlement amount must be positive.');
        }

        $acc = (new BudgetAllocationService($this->em))->getActiveAccount($societyId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        /** @var EventBudget|null $budget */
        $budget = $this->em->getRepository(EventBudget::class)->findOneBy(['event' => $eventId]);
        if ($actor === null) {
            throw WebException::unauthorized();
        }

        $tx = new TreasuryTransaction($acc, $budget, null, null, $actor, 'ticket_settlement', 'bank', 'inflow', $clean, "Ticket revenue bank settlement (Event #{$eventId})");
        $this->em->persist($tx);
        $this->em->flush();
        return $tx;
    }

    /**
     * 2-Stage Financial Reconciliation Sign-Off:
     * Stage 1: Society Owner -> Stage 2: Admin (re-verified via Module 1 API).
     */
    public function signOff(int $societyId, int $actorId, string $stage): ReconciliationSignoff
    {
        $acc = (new BudgetAllocationService($this->em))->getActiveAccount($societyId);
        /** @var User|null $actor */
        $actor = $this->em->find(User::class, $actorId);
        if ($actor === null) {
            throw WebException::unauthorized();
        }

        $signoff = $this->em->getRepository(ReconciliationSignoff::class)->findOneBy(['societyAccount' => $acc, 'eventBudget' => null]);
        if ($signoff === null) {
            $signoff = new ReconciliationSignoff($acc, null);
            $this->em->persist($signoff);
        }

        $now = Clock::now();
        if ($stage === 'owner') {
            $this->verifyOwnerViaModule1($actorId, $societyId);
            $signoff->signOwner($actor, $now);
        } elseif ($stage === 'admin') {
            if (!$actor->isAdmin()) {
                throw WebException::forbidden('Stage 2 Final Sign-Off requires Admin privileges.');
            }
            if ($signoff->getOwnerSignedAt() === null) {
                throw WebException::conflict('Society Owner must complete Stage 1 sign-off before Admin final approval.');
            }
            $signoff->signAdmin($actor, $now);
        } else {
            throw WebException::unprocessable('Stage must be owner or admin.');
        }

        $this->em->flush();
        return $signoff;
    }

    public function verifyOwnerViaModule1(int $userId, int $societyId): void
    {
        $resp = $this->apiClient->get("/api/v1/societies/{$societyId}/membership-check", ['userId' => $userId]);
        if (($resp['status'] ?? 'E') !== 'S' || ($resp['data']['isOwner'] ?? false) !== true) {
            throw WebException::forbidden('Strict Society Owner authority required (verified via Module 1). Co-Organizers receive HTTP 403.');
        }
    }
}
