<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Service\Treasury;

use App\Core\Clock;
use App\Core\InternalApiClient;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\ReconciliationSignoff;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Repository\EventBudgetRepository;
use App\Repository\ExpenseClaimRepository;
use App\Repository\SocietyAccountRepository;
use App\Utils\MoneyMath;
use Doctrine\DBAL\LockMode;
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
            ['createdAt' => 'DESC', 'id' => 'DESC']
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

        $pool = $budgetSvc->getPoolAvailability($societyId);
        $perEventMatrix = $this->buildPerEventMatrix($acc, $txs);
        $receiptRate = $this->computeReceiptRate($acc);
        $metrics = [
            'account'                 => $acc,
            'liveBalance'             => $liveBalance,
            'bankBalance'             => $bankNet,
            'pettyBalance'            => $pettyNet,
            'totalInflows'            => $inflows,
            'totalOutflows'           => $outflows,
            'liveEarnings'            => $liveEarnings,
            'approvedUnpaid'          => $approvedUnpaid,
            'pool'                    => $pool,
            'allLedger'               => $txs,
            'recentLedger'            => array_slice($txs, 0, 8),
            'perEventMatrix'          => $perEventMatrix,
            'receiptVerificationRate' => $receiptRate,
        ];
        $metrics['reconciliationSnapshotHash'] = $this->computeSnapshotHash($metrics);
        return $metrics;
    }

    /**
     * @return list<TreasuryTransaction>
     */
    public function getLedgerTransactions(int $societyId, ?int $eventId = null): array
    {
        $acc = (new BudgetAllocationService($this->em))->getActiveAccount($societyId);
        /** @var list<TreasuryTransaction> $txs */
        $txs = $this->em->getRepository(TreasuryTransaction::class)->findBy(
            ['societyAccount' => $acc],
            ['createdAt' => 'DESC', 'id' => 'DESC']
        );
        if ($eventId === null || $eventId <= 0) {
            return $txs;
        }
        return array_values(array_filter(
            $txs,
            fn (TreasuryTransaction $tx): bool => $this->transactionBelongsToEvent($tx, $eventId)
        ));
    }

    /**
     * @param list<TreasuryTransaction> $txs
     * @return list<array<string, string>>
     */
    private function buildPerEventMatrix(SocietyAccount $acc, array $txs): array
    {
        /** @var EventBudgetRepository $budgetRepo */
        $budgetRepo = $this->em->getRepository(EventBudget::class);
        $budgets = $budgetRepo->findByAccount($acc);
        $rows = [];
        foreach ($budgets as $b) {
            $eid = (int) $b->getEvent()->getId();
            $revResp = $this->apiClient->get("/api/v1/tickets/revenue/{$eid}");
            $ticketRev = MoneyMath::normalize($revResp['data']['grossTicketRevenue'] ?? '0.00');

            [$cashIn, $sponsorCash, $ticketSettled] = $this->summarizeEventInflows($txs, $eid);
            [$reimbursed, $unpaid] = $this->summarizeBudgetClaims($b);

            $committed = MoneyMath::add($reimbursed, $unpaid);
            $rows[] = [
                'budgetId'      => (string) $b->getId(),
                'eventId'       => (string) $eid,
                'eventTitle'    => $b->getEvent()->getTitle(),
                'startDate'     => $b->getEvent()->getStartTime()->format('Y-m-d'),
                'venueName'     => $b->getEvent()->getVenueName(),
                'ceiling'       => $b->getCeilingAmount(),
                'ticketRev'     => $ticketRev,
                'cashIn'        => $cashIn,
                'sponsorCash'   => $sponsorCash,
                'ticketSettled' => $ticketSettled,
                'settledOut'    => $reimbursed,
                'unpaidAppr'    => $unpaid,
                'committed'     => $committed,
                'remaining'     => MoneyMath::sub($b->getCeilingAmount(), $committed),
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

        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        if ($event === null || (int) $event->getSociety()->getId() !== $societyId) {
            throw WebException::notFound('Event not found for this society.');
        }

        $revResp = $this->apiClient->get("/api/v1/tickets/revenue/{$eventId}");
        if (($revResp['status'] ?? 'E') !== 'S') {
            throw WebException::conflict('Unable to verify Module 4 ticket revenue before settlement.');
        }
        $grossRevenue = MoneyMath::normalize($revResp['data']['grossTicketRevenue'] ?? '0.00');

        $accRef = (new BudgetAllocationService($this->em))->getActiveAccount($societyId);
        $accId = (int) $accRef->getId();
        return $this->em->wrapInTransaction(function () use ($accId, $eventId, $clean, $actorId, $grossRevenue): TreasuryTransaction {
            /** @var SocietyAccountRepository $accRepo */
            $accRepo = $this->em->getRepository(SocietyAccount::class);
            $acc = $accRepo->findForUpdate($accId);
            /** @var User|null $actor */
            $actor = $this->em->find(User::class, $actorId);
            if ($acc === null || $actor === null) {
                throw WebException::unauthorized();
            }

            $settled = $this->sumSettledTicketRevenueForEvent($acc, $eventId);
            $unsettled = MoneyMath::sub($grossRevenue, $settled);
            if (MoneyMath::cmp($clean, $unsettled) > 0) {
                $avail = MoneyMath::cmp($unsettled, '0.00') > 0 ? $unsettled : '0.00';
                throw WebException::conflict("Ticket settlement RM {$clean} exceeds unsettled Module 4 revenue (RM {$avail} available of RM {$grossRevenue}).");
            }

            /** @var EventBudget|null $budget */
            $budget = $this->em->getRepository(EventBudget::class)->findOneBy(['event' => $eventId, 'societyAccount' => $acc]);
            $tx = new TreasuryTransaction($acc, $budget, null, null, $actor, 'ticket_settlement', 'bank', 'inflow', $clean, "Ticket revenue bank settlement (Event #{$eventId})");
            $this->em->persist($tx);
            $this->em->flush();
            return $tx;
        });
    }

    /**
     * 2-Stage Financial Reconciliation Sign-Off:
     * Stage 1: Society Owner -> Stage 2: Admin (re-verified via Module 1 API, snapshot-bound).
     */
    public function signOff(int $societyId, int $actorId, string $stage): ReconciliationSignoff
    {
        $metrics = $this->getDashboardMetrics($societyId);
        /** @var SocietyAccount $acc */
        $acc = $metrics['account'];
        $snapshotHash = (string) $metrics['reconciliationSnapshotHash'];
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
            $signoff->signOwner($actor, $now, $snapshotHash);
        } elseif ($stage === 'admin') {
            $this->assertAdminSignoffReady($actor, $signoff, $snapshotHash);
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

    private function assertAdminSignoffReady(User $actor, ReconciliationSignoff $signoff, string $currentHash): void
    {
        if (!$actor->isAdmin()) {
            throw WebException::forbidden('Stage 2 Final Sign-Off requires Admin privileges.');
        }
        if ($signoff->getOwnerSignedAt() === null) {
            throw WebException::conflict('Society Owner must complete Stage 1 sign-off before Admin final approval.');
        }
        $signedHash = $signoff->getSnapshotHash();
        if ($signedHash === null || !hash_equals($signedHash, $currentHash)) {
            throw WebException::conflict('Report figures changed after Society Owner sign-off; fresh Stage 1 sign-off is required.');
        }
    }

    /**
     * @param list<TreasuryTransaction> $txs
     * @return array{0: string, 1: string, 2: string}
     */
    private function summarizeEventInflows(array $txs, int $eventId): array
    {
        $cashIn = '0.00';
        $sponsorCash = '0.00';
        $ticketSettled = '0.00';
        foreach ($txs as $tx) {
            if ($tx->getDirection() !== 'inflow' || !$this->transactionBelongsToEvent($tx, $eventId)) {
                continue;
            }
            $amt = MoneyMath::normalize($tx->getAmount());
            $cashIn = MoneyMath::add($cashIn, $amt);
            if ($tx->getType() === 'sponsorship_inflow') {
                $sponsorCash = MoneyMath::add($sponsorCash, $amt);
            } elseif ($tx->getType() === 'ticket_settlement') {
                $ticketSettled = MoneyMath::add($ticketSettled, $amt);
            }
        }
        return [$cashIn, $sponsorCash, $ticketSettled];
    }

    /** @return array{0: string, 1: string} */
    private function summarizeBudgetClaims(EventBudget $budget): array
    {
        /** @var list<ExpenseClaim> $claims */
        $claims = $this->em->getRepository(ExpenseClaim::class)->findBy(['eventBudget' => $budget]);
        $reimbursed = '0.00';
        $unpaid = '0.00';
        foreach ($claims as $c) {
            if ($c->getStatus() === 'reimbursed') {
                $reimbursed = MoneyMath::add($reimbursed, $c->getAmount());
            } elseif ($c->getStatus() === 'approved') {
                $unpaid = MoneyMath::add($unpaid, $c->getAmount());
            }
        }
        return [$reimbursed, $unpaid];
    }

    private function sumSettledTicketRevenueForEvent(SocietyAccount $acc, int $eventId): string
    {
        /** @var list<TreasuryTransaction> $txs */
        $txs = $this->em->getRepository(TreasuryTransaction::class)->findBy(['societyAccount' => $acc, 'type' => 'ticket_settlement']);
        $total = '0.00';
        foreach ($txs as $tx) {
            if ($this->transactionBelongsToEvent($tx, $eventId)) {
                $total = MoneyMath::add($total, $tx->getAmount());
            }
        }
        return $total;
    }

    private function transactionBelongsToEvent(TreasuryTransaction $tx, int $eventId): bool
    {
        $txEventId = $tx->getEventBudget()?->getEvent()->getId();
        if ($txEventId !== null) {
            return (int) $txEventId === $eventId;
        }
        return str_contains($tx->getDescription(), "(Event #{$eventId})");
    }

    /** @param array<string, mixed> $metrics */
    private function computeSnapshotHash(array $metrics): string
    {
        $payload = [
            'liveBalance'   => (string) $metrics['liveBalance'],
            'totalInflows'  => (string) $metrics['totalInflows'],
            'totalOutflows' => (string) $metrics['totalOutflows'],
            'approvedUnpaid'=> (string) $metrics['approvedUnpaid'],
            'liveEarnings'  => (string) $metrics['liveEarnings'],
            'allocatedTotal'=> (string) ($metrics['pool']['allocatedTotal'] ?? '0.00'),
            'receiptRate'   => (int) $metrics['receiptVerificationRate'],
            'matrix'        => $metrics['perEventMatrix'],
        ];
        return hash('sha256', (string) json_encode($payload));
    }
}
