<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Idempotent Seeder — Module 5 Treasury, Clearances, Sponsorships, Claims & Sign-Offs)
 */

use App\Core\InternalApiClient;
use App\DTO\Request\CreateSponsorshipRequestDTO;
use App\DTO\Request\FinancialClearanceRequestDTO;
use App\DTO\Request\SubmitClaimRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClearanceApiLog;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\ReconciliationSignoff;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\Sponsorship;
use App\Entity\Treasury\TreasuryTransaction;
use App\Repository\ExpenseClaimRepository;
use App\Security\AesGcmCipher;
use App\Service\Treasury\BudgetAllocationService;
use App\Service\Treasury\SponsorshipClaimService;
use App\Service\Treasury\TreasuryLedgerService;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @param array{users: array<string, User>, societies: array<string, Society>} $core
 * @param array<string, Event> $events
 */
function seedModule5(
    EntityManagerInterface $em,
    InternalApiClient $apiClient,
    AesGcmCipher $cipher,
    string $receiptDir,
    array $core,
    array $events,
): void {
    $u = $core['users'];
    $s = $core['societies'];
    $budgetSvc = new BudgetAllocationService($em);
    $claimSvc = new SponsorshipClaimService($em, $apiClient, $cipher);
    $ledgerSvc = new TreasuryLedgerService($em, $apiClient);

    // 1. Society Treasury Accounts (2026-S2)
    $csAcc = seedEnsureSocietyAccount($em, $s['cs'], '2026-S2', '2500.00', '8000.00');
    $musicAcc = seedEnsureSocietyAccount($em, $s['music'], '2026-S2', '1200.00', '5000.00');
    $em->flush();

    $csSocId = (int) $s['cs']->getId();
    $musicSocId = (int) $s['music']->getId();

    // 2. Event Budgets & Category Splits
    $hackBudget = seedEnsureBudgetWithLines($em, $budgetSvc, $csSocId, $events['hack'], '2200.00', [
        'Catering & Refreshments' => '1000.00',
        'Prizes & Certificates'   => '1200.00',
    ]);
    $careerBudget = seedEnsureBudgetWithLines($em, $budgetSvc, $csSocId, $events['careerNight'], '1800.00', [
        'Venue AV & Streaming' => '600.00',
        'Speaker Honorarium'   => '700.00',
        'Printing & Badges'    => '300.00',
        'Signage & Misc'       => '200.00', // Deliberately unreferenced for unused-category deletion demo
    ]);
    $showcaseBudget = seedEnsureBudgetWithLines($em, $budgetSvc, $csSocId, $events['showcase'], '1000.00', [
        'Refreshments & Booths' => '600.00',
        'Showcase Awards'       => '400.00',
    ]);
    $labBudget = seedEnsureBudgetWithLines($em, $budgetSvc, $csSocId, $events['membersWorkshop'], '350.00', [
        'Workshop Refreshments' => '350.00',
    ]);
    $jamBudget = seedEnsureBudgetWithLines($em, $budgetSvc, $musicSocId, $events['jam'], '600.00', [
        'Sound Equipment Rental' => '400.00',
        'Stage Lighting & Decor' => '200.00',
    ]);

    // Seed one released budget for the cancelled event via real releaseEventBudget()
    $gameJam = $events['gameJam'];
    if ($em->getRepository(EventBudget::class)->findOneBy(['event' => $gameJam]) === null) {
        $prevStatus = $gameJam->getStatus();
        $gameJam->setStatus('published');
        $em->flush();
        $budgetSvc->allocateOrUpdateCeiling($csSocId, (int) $gameJam->getId(), '500.00');
        $gameJam->setStatus($prevStatus === 'cancelled' ? 'cancelled' : 'cancelled');
        $em->flush();
        $budgetSvc->releaseEventBudget((int) $gameJam->getId());
    }

    // 3. Idempotent Financial Clearance API Log sample
    if ($em->getRepository(ClearanceApiLog::class)->findOneBy(['requestId' => 'M5-DEMO-CLR-001']) === null) {
        $budgetSvc->evaluateFinancialClearance(new FinancialClearanceRequestDTO(
            'M5-DEMO-CLR-001',
            $csSocId,
            (int) $events['hack']->getId(),
            '2200.00',
        ));
    }

    // 4. Sponsorships covering partial, paid, pledged, in_kind, and cancelled + leading-zero bank digits
    $csSponsors = [
        [$hackBudget, 'CloudNova Malaysia Sdn Bhd', 'cash', '1500.00', 'partners@cloudnova.example', '014011229988', '1000.00', 'partial'],
        [$careerBudget, 'Apex Fintech Berhad', 'cash', '2000.00', 'csr@apexfintech.example', '008811223344', '2000.00', 'paid'],
        [$labBudget, 'Alumni Tech Endowment', 'cash', '800.00', 'alumni@techclub.example', '051299887766', '0.00', 'pledged'],
        [$hackBudget, 'Campus Beverage Hub', 'in_kind', '600.00', 'events@beveragehub.example', '032100445566', '0.00', 'pledged'],
        [null, 'Legacy Hardware Partner (Withdrawn)', 'cash', '500.00', 'ops@legacyhw.example', '077788990011', '0.00', 'cancelled'],
    ];
    foreach ($csSponsors as [$spBudget, $name, $type, $pledged, $email, $bank, $tranche, $targetStatus]) {
        seedEnsureSponsorship($em, $claimSvc, $csAcc, $csSocId, $spBudget, $name, $type, $pledged, $email, $bank, $tranche, $targetStatus, (int) $u['owner']->getId());
    }
    seedEnsureSponsorship(
        $em,
        $claimSvc,
        $musicAcc,
        $musicSocId,
        $jamBudget,
        'Harmony Instruments Sdn Bhd',
        'cash',
        '500.00',
        'support@harmonyinst.example',
        '020033445566',
        '500.00',
        'paid',
        (int) $u['student']->getId(),
    );

    // 5. Partial Ticket Revenue Settlements from Module 4 into Treasury Ledger
    seedEnsureTicketSettlement($em, $ledgerSvc, $csAcc, $csSocId, $events['showcase'], '20.00', (int) $u['owner']->getId());
    seedEnsureTicketSettlement($em, $ledgerSvc, $csAcc, $csSocId, $events['careerNight'], '30.00', (int) $u['owner']->getId());
    if ($events['jam']->isPaid()) {
        seedEnsureTicketSettlement($em, $ledgerSvc, $musicAcc, $musicSocId, $events['jam'], '24.00', (int) $u['student']->getId());
    }

    // 6. Post-Event Expense Claims across ALL 5 State Pattern stages + real PDF/JPG/PNG receipts
    $claimDefs = [
        [
            $hackBudget, $csSocId, 'Catering & Refreshments', '650.00',
            '[SAMPLE] Hackathon Day-1 catering buffet & bottled water', '011223344556',
            $u['student'], 'pdf', 'sample_catering_invoice.pdf',
            [['approved', $u['coOrg'], 'Verified invoice matches catering quotation.'], ['reimbursed', $u['owner'], 'Bank EFT payout settled to claimant.']],
        ],
        [
            $showcaseBudget, $csSocId, 'Refreshments & Booths', '320.00',
            '[SAMPLE] Alumni showcase booth banners & refreshments', '005544332211',
            $u['member2'], 'png', 'sample_booth_receipt.png',
            [['approved', $u['coOrg'], 'Receipts verified for past showcase event.'], ['reimbursed', $u['owner'], 'Reimbursed via society bank account.']],
        ],
        [
            $careerBudget, $csSocId, 'Venue AV & Streaming', '420.00',
            '[SAMPLE] DK ABA wireless microphone & livestream mixer rental', '009988776655',
            $u['member2'], 'jpg', 'sample_av_rental.jpg',
            [['approved', $u['coOrg'], 'Approved for payment; ready for Treasurer reimbursement.']],
        ],
        [
            $careerBudget, $csSocId, 'Speaker Honorarium', '300.00',
            '[SAMPLE] Guest industry speaker appreciation token & travel claim', '014567890123',
            $u['student'], 'png', 'sample_speaker_voucher.png',
            [], // Remains in 'submitted' state
        ],
        [
            $careerBudget, $csSocId, 'Printing & Badges', '180.00',
            '[SAMPLE] Event name badges & programme flyers batch', '019876543210',
            $u['student'], 'pdf', 'sample_printing_slip.pdf',
            [['amendment_requested', $u['coOrg'], 'Please attach itemized vendor tax invoice before approval.']],
        ],
        [
            $hackBudget, $csSocId, 'Prizes & Certificates', '250.00',
            '[SAMPLE] Duplicate trophy receipt (already sponsor-funded)', '004455667788',
            $u['member2'], 'jpg', 'sample_duplicate_voucher.jpg',
            [['rejected', $u['owner'], 'Duplicate submission; hackathon trophies funded directly by sponsor.']],
        ],
        [
            $jamBudget, $musicSocId, 'Sound Equipment Rental', '280.00',
            '[SAMPLE] Acoustic amplifier & stage monitor rental', '013344556677',
            $u['coOrg'], 'png', 'sample_audio_receipt.png',
            [['approved', $u['member2'], 'Approved by Music Club Co-Organizer.'], ['reimbursed', $u['student'], 'Paid out by Music Club Owner.']],
        ],
    ];
    foreach ($claimDefs as [$budget, $sid, $catName, $amt, $desc, $bank, $claimant, $fmt, $fname, $transitions]) {
        seedEnsureClaim($em, $claimSvc, $receiptDir, $budget, $sid, $catName, $amt, $desc, $bank, $claimant, $fmt, $fname, $transitions);
    }

    // 7. Reconciliation Sign-Offs (Stage 1 Owner signed on CS Society; Full 2-Stage signed on Music Club)
    if ($em->getRepository(ReconciliationSignoff::class)->findOneBy(['societyAccount' => $csAcc, 'eventBudget' => null]) === null) {
        $ledgerSvc->signOff($csSocId, (int) $u['owner']->getId(), 'owner');
    }
    if ($em->getRepository(ReconciliationSignoff::class)->findOneBy(['societyAccount' => $musicAcc, 'eventBudget' => null]) === null) {
        $ledgerSvc->signOff($musicSocId, (int) $u['student']->getId(), 'owner');
        $ledgerSvc->signOff($musicSocId, (int) $u['admin']->getId(), 'admin');
    }
}

function seedEnsureSocietyAccount(
    EntityManagerInterface $em,
    Society $society,
    string $term,
    string $opening,
    string $poolCap,
): SocietyAccount {
    $existing = $em->getRepository(SocietyAccount::class)->findOneBy([
        'society'      => $society,
        'academicTerm' => $term,
    ]);
    if ($existing instanceof SocietyAccount) {
        return $existing;
    }

    $acc = new SocietyAccount($society, $term, $opening, $poolCap);
    $em->persist($acc);
    return $acc;
}

/** @param array<string, string> $lines */
function seedEnsureBudgetWithLines(
    EntityManagerInterface $em,
    BudgetAllocationService $budgetSvc,
    int $societyId,
    Event $event,
    string $ceiling,
    array $lines,
): EventBudget {
    $budget = $em->getRepository(EventBudget::class)->findOneBy(['event' => $event]);
    if (!$budget instanceof EventBudget) {
        $budget = $budgetSvc->allocateOrUpdateCeiling($societyId, (int) $event->getId(), $ceiling);
    }
    foreach ($lines as $catName => $amt) {
        $existing = $em->getRepository(BudgetLineItem::class)->findOneBy([
            'eventBudget'  => $budget,
            'categoryName' => $catName,
        ]);
        if ($existing === null) {
            $budgetSvc->addLineItem((int) $budget->getId(), $catName, $amt, $societyId);
        }
    }
    return $budget;
}

function seedEnsureSponsorship(
    EntityManagerInterface $em,
    SponsorshipClaimService $claimSvc,
    SocietyAccount $acc,
    int $societyId,
    ?EventBudget $budget,
    string $name,
    string $type,
    string $pledged,
    string $email,
    string $bankDigits,
    string $tranche,
    string $targetStatus,
    int $actorId,
): void {
    $existing = $em->getRepository(Sponsorship::class)->findOneBy([
        'societyAccount' => $acc,
        'sponsorName'    => $name,
    ]);
    if ($existing instanceof Sponsorship) {
        return;
    }

    $dto = new CreateSponsorshipRequestDTO(
        $societyId,
        $budget?->getId(),
        $name,
        $type,
        $pledged,
        $email,
        $bankDigits,
    );
    $sp = $claimSvc->createSponsorship($dto);

    if (MoneyMath::cmp($tranche, '0.00') > 0 && $type === 'cash') {
        $claimSvc->logSponsorshipTranche((int) $sp->getId(), $tranche, $actorId, $societyId);
    } elseif ($targetStatus === 'cancelled') {
        $sp->setStatus('cancelled');
        $em->flush();
    }
}

function seedEnsureTicketSettlement(
    EntityManagerInterface $em,
    TreasuryLedgerService $ledgerSvc,
    SocietyAccount $acc,
    int $societyId,
    Event $event,
    string $amount,
    int $actorId,
): void {
    $existing = $em->getRepository(TreasuryTransaction::class)->findBy([
        'societyAccount' => $acc,
        'type'           => 'ticket_settlement',
    ]);
    $eid = (int) $event->getId();
    foreach ($existing as $tx) {
        if ($tx->getEventBudget()?->getEvent()->getId() === $eid || str_contains($tx->getDescription(), "(Event #{$eid})")) {
            return;
        }
    }

    $ledgerSvc->recordTicketSettlement($societyId, $eid, $amount, $actorId);
}

/** @param list<array{0: string, 1: User, 2: string}> $transitions */
function seedEnsureClaim(
    EntityManagerInterface $em,
    SponsorshipClaimService $claimSvc,
    string $receiptDir,
    EventBudget $budget,
    int $societyId,
    string $catName,
    string $amount,
    string $description,
    string $payoutBank,
    User $claimant,
    string $receiptFormat,
    string $receiptFilename,
    array $transitions,
): void {
    $existing = $em->getRepository(ExpenseClaim::class)->findOneBy([
        'eventBudget' => $budget,
        'description' => $description,
    ]);
    if ($existing instanceof ExpenseClaim) {
        return;
    }

    /** @var ExpenseClaimRepository $claimRepo */
    $claimRepo = $em->getRepository(ExpenseClaim::class);
    $usedHeadroom = $claimRepo->sumNonRejectedForBudget($budget);
    if (MoneyMath::cmp(MoneyMath::add($usedHeadroom, $amount), $budget->getCeilingAmount()) > 0) {
        return;
    }

    $line = $em->getRepository(BudgetLineItem::class)->findOneBy([
        'eventBudget'  => $budget,
        'categoryName' => $catName,
    ]);

    $upload = seedCreateSampleReceiptUpload($receiptFormat, $receiptFilename, "{$catName} — RM {$amount}");
    $dto = new SubmitClaimRequestDTO(
        (int) $budget->getId(),
        (int) $claimant->getId(),
        $catName,
        $amount,
        $description,
        $payoutBank,
        $line?->getId(),
    );

    $claim = $claimSvc->submitClaim($dto, $upload, $receiptDir, $societyId);
    foreach ($em->getRepository(ClaimReceipt::class)->findBy(['expenseClaim' => $claim]) as $rec) {
        $path = rtrim($receiptDir, '/\\') . DIRECTORY_SEPARATOR . basename($rec->getStoredFilename());
        if (is_file($path)) {
            @chmod($path, 0644);
        }
    }

    foreach ($transitions as [$targetStatus, $actor, $remarks]) {
        $claimSvc->transitionClaim((int) $claim->getId(), $targetStatus, (int) $actor->getId(), $remarks, $societyId);
    }
}
