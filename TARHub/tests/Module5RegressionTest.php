<?php

declare(strict_types=1);

/** Author: Lee Kai Sheng (Module 5 — Security & Financial Regression Suite) */

namespace Tests;

use App\Core\Clock;
use App\Core\InternalApiClient;
use App\DTO\Request\CreateSponsorshipRequestDTO;
use App\DTO\Request\FinancialClearanceRequestDTO;
use App\DTO\Request\SubmitClaimRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\ClaimReceipt;
use App\Entity\Treasury\ClaimStatusHistory;
use App\Entity\Treasury\ClearanceApiLog;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\ReconciliationSignoff;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\Sponsorship;
use App\Entity\Treasury\TreasuryTransaction;
use App\Exception\WebException;
use App\Security\AesGcmCipher;
use App\Service\Treasury\BudgetAllocationService;
use App\Service\Treasury\SponsorshipClaimService;
use App\Service\Treasury\TreasuryLedgerService;
use App\Utils\DataMasker;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\Events;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class Module5RegressionTest extends TestCase
{
    private function createSqliteEm(): EntityManager
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('pdo_sqlite is required.');
        }
        $config = ORMSetup::createAttributeMetadataConfiguration([dirname(__DIR__) . '/src/Entity'], true);
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        }
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $em = new EntityManager($db, $config);
        $classes = [
            User::class, Society::class, SocietyMembership::class, Category::class, Venue::class, Event::class,
            SocietyAccount::class, EventBudget::class, BudgetLineItem::class, Sponsorship::class,
            ExpenseClaim::class, ClaimReceipt::class, ClaimStatusHistory::class,
            TreasuryTransaction::class, ReconciliationSignoff::class, ClearanceApiLog::class,
        ];
        (new SchemaTool($em))->createSchema(array_map(static fn (string $c) => $em->getClassMetadata($c), $classes));
        return $em;
    }

    /** @return array{owner: User, org: User, outsider: User, admin: User, soc1: Society, soc2: Society, acc1: SocietyAccount, b1: EventBudget, l1: BudgetLineItem, ev1: Event, ev2: Event} */
    private function seedFixture(EntityManager $em): array
    {
        $now = Clock::now();
        $owner = new User('Owner', 'own@student.tarc.edu.my', '25WMR01', 'h', 'user');
        $org = new User('CoOrg', 'co@student.tarc.edu.my', '25WMR02', 'h', 'user');
        $outsider = new User('Out', 'out@student.tarc.edu.my', '25WMR03', 'h', 'user');
        $admin = new User('Admin', 'adm@tarc.edu.my', 'STF01', 'h', 'admin');
        foreach ([$owner, $org, $outsider, $admin] as $u) {
            $em->persist($u);
        }

        $cat = new Category('Tech', 'tech');
        $venue = new Venue('DK', 'Blk B', 100);
        $em->persist($cat);
        $em->persist($venue);

        $soc1 = new Society($owner, 'CS Soc', 'cs-soc', 'CS', 'Tech', 'approved');
        $soc2 = new Society($outsider, 'Music Soc', 'music-soc', 'Music', 'Tech', 'approved');
        $em->persist($soc1);
        $em->persist($soc2);

        $em->persist(new SocietyMembership($owner, $soc1, 'owner', 'active'));
        $em->persist(new SocietyMembership($org, $soc1, 'co_organizer', 'active'));
        $em->persist(new SocietyMembership($outsider, $soc2, 'owner', 'active'));

        $acc1 = new SocietyAccount($soc1, '2026-S2', '500.00', '8000.00');
        $acc2 = new SocietyAccount($soc2, '2026-S2', '500.00', '5000.00');
        $em->persist($acc1);
        $em->persist($acc2);

        $ev1 = new Event($soc1, $venue, $cat, $owner, 'Hack', 'D', 'on-campus', 'public', $now->modify('+5 days'), $now->modify('+6 days'), 80, '20.00', '2200.00');
        $ev1->setStatus('published');
        $ev2 = new Event($soc2, $venue, $cat, $outsider, 'Jam', 'D', 'on-campus', 'public', $now->modify('+7 days'), $now->modify('+8 days'), 80, '10.00', '600.00');
        $ev2->setStatus('published');
        $em->persist($ev1);
        $em->persist($ev2);

        $b1 = new EventBudget($acc1, $ev1, '2200.00');
        $b2 = new EventBudget($acc2, $ev2, '600.00');
        $em->persist($b1);
        $em->persist($b2);

        $l1 = new BudgetLineItem($b1, 'Catering', '1000.00');
        $em->persist($l1);
        $em->flush();

        return compact('owner', 'org', 'outsider', 'admin', 'soc1', 'soc2', 'acc1', 'b1', 'l1', 'ev1', 'ev2');
    }

    private function makePngFile(): string
    {
        $path = tempnam(sys_get_temp_dir(), 'm5rec_') . '.png';
        $im = imagecreatetruecolor(8, 8);
        imagefilledrectangle($im, 0, 0, 7, 7, imagecolorallocate($im, 10, 90, 200));
        imagepng($im, $path);
        imagedestroy($im);
        return $path;
    }

    /** @return array{url: string, proc: resource, script: string} */
    private function startMockApi(): array
    {
        $script = tempnam(sys_get_temp_dir(), 'm5api_') . '.php';
        file_put_contents($script, <<<'PHP'
<?php
$uri = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
header('Content-Type: application/json');
$reqId = $_GET['requestID'] ?? 'TEST-REQ';
if (str_contains($uri, '/membership-check')) {
    $uid = (int) ($_GET['userId'] ?? 0);
    echo json_encode(['status' => 'S', 'requestID' => $reqId, 'timeStamp' => '2026-12-12 00:00:00', 'message' => 'OK', 'data' => ['isOwner' => $uid === 1]]);
    exit;
}
if (str_contains($uri, '/tickets/revenue/')) {
    echo json_encode(['status' => 'S', 'requestID' => $reqId, 'timeStamp' => '2026-12-12 00:00:00', 'message' => 'OK', 'data' => ['eventId' => 1, 'grossTicketRevenue' => '120.00', 'paidTicketsCount' => 6]]);
    exit;
}
if (str_contains($uri, '/tickets/society-earnings/')) {
    echo json_encode(['status' => 'S', 'requestID' => $reqId, 'timeStamp' => '2026-12-12 00:00:00', 'message' => 'OK', 'data' => ['societyId' => 1, 'totalEarnings' => '120.00', 'paidTicketsCount' => 6]]);
    exit;
}
echo json_encode(['status' => 'S', 'requestID' => $reqId, 'timeStamp' => '2026-12-12 00:00:00', 'message' => 'OK', 'data' => []]);
PHP);
        $port = random_int(19100, 19900);
        $proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:{$port}", $script], [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']], $pipes);
        usleep(180000);
        return ['url' => "http://127.0.0.1:{$port}", 'proc' => $proc, 'script' => $script];
    }

    private function assertThrowsWeb(int $expectedStatus, callable $fn, EntityManager &$em): void
    {
        try {
            $fn();
            self::fail("Expected WebException HTTP {$expectedStatus}.");
        } catch (WebException $e) {
            self::assertSame($expectedStatus, $e->statusCode);
        } finally {
            if (!$em->isOpen()) {
                $em = new EntityManager($em->getConnection(), $em->getConfiguration());
            }
        }
    }

    public function testBudgetAllocationIdorLineItemValidationAndCeilingFloor(): void
    {
        $em = $this->createSqliteEm();
        $fx = $this->seedFixture($em);

        $this->assertThrowsWeb(403, static fn () => (new BudgetAllocationService($em))->addLineItem((int) $fx['b1']->getId(), 'IDOR', '100.00', (int) $fx['soc2']->getId()), $em);

        foreach ([['', '50.00'], ['Neg', '-10.00'], ['Zero', '0.00']] as [$cat, $amt]) {
            $this->assertThrowsWeb(422, static fn () => (new BudgetAllocationService($em))->addLineItem((int) $fx['b1']->getId(), $cat, $amt, (int) $fx['soc1']->getId()), $em);
        }

        $this->assertThrowsWeb(409, static fn () => (new BudgetAllocationService($em))->allocateOrUpdateCeiling((int) $fx['soc1']->getId(), (int) $fx['ev1']->getId(), '500.00'), $em);
        $this->assertThrowsWeb(409, static fn () => (new BudgetAllocationService($em))->updateSemesterPoolCap((int) $fx['acc1']->getId(), '1000.00'), $em);
        $this->assertThrowsWeb(422, static fn () => (new BudgetAllocationService($em))->updateSemesterPoolCap((int) $fx['acc1']->getId(), '-10.00'), $em);

        $updated = (new BudgetAllocationService($em))->updateSemesterPoolCap((int) $fx['acc1']->getId(), '9000.00');
        self::assertSame('9000.00', $updated->getSemesterPoolCap());
        $em->close();
    }

    public function testSponsorshipOwnershipTrancheGuardsAndCancelledStatus(): void
    {
        $em = $this->createSqliteEm();
        $fx = $this->seedFixture($em);
        $cipher = new AesGcmCipher(random_bytes(32));
        $client = new InternalApiClient('http://127.0.0.1', 'k');

        $this->assertThrowsWeb(403, static fn () => (new SponsorshipClaimService($em, $client, $cipher))->createSponsorship(
            new CreateSponsorshipRequestDTO((int) $fx['soc2']->getId(), (int) $fx['b1']->getId(), 'X', 'cash', '500.00', 'x@a.my', '123456')
        ), $em);

        $sp = (new SponsorshipClaimService($em, $client, $cipher))->createSponsorship(
            new CreateSponsorshipRequestDTO((int) $fx['soc1']->getId(), (int) $fx['b1']->getId(), 'CloudNova', 'cash', '500.00', 'c@a.my', '51401122')
        );
        $this->assertThrowsWeb(403, static fn () => (new SponsorshipClaimService($em, $client, $cipher))->logSponsorshipTranche((int) $sp->getId(), '100.00', (int) $fx['owner']->getId(), (int) $fx['soc2']->getId()), $em);
        $this->assertThrowsWeb(422, static fn () => (new SponsorshipClaimService($em, $client, $cipher))->logSponsorshipTranche((int) $sp->getId(), '-25.00', (int) $fx['owner']->getId(), (int) $fx['soc1']->getId()), $em);

        $sp = (new SponsorshipClaimService($em, $client, $cipher))->logSponsorshipTranche((int) $sp->getId(), '500.00', (int) $fx['owner']->getId(), (int) $fx['soc1']->getId());
        self::assertSame('paid', $sp->getStatus());

        $spCancel = (new SponsorshipClaimService($em, $client, $cipher))->createSponsorship(
            new CreateSponsorshipRequestDTO((int) $fx['soc1']->getId(), null, 'CancelCo', 'cash', '200.00', 'y@a.my', '88887777')
        );
        $spCancel->setStatus('cancelled');
        $em->flush();
        $this->assertThrowsWeb(409, static fn () => (new SponsorshipClaimService($em, $client, $cipher))->logSponsorshipTranche((int) $spCancel->getId(), '50.00', (int) $fx['owner']->getId(), (int) $fx['soc1']->getId()), $em);
        $em->close();
    }

    public function testClaimMembershipCumulativeCeilingsBalanceAndCleanup(): void
    {
        $em = $this->createSqliteEm();
        $fx = $this->seedFixture($em);
        $cipher = new AesGcmCipher(random_bytes(32));
        $api = $this->startMockApi();
        $recDir = sys_get_temp_dir() . '/m5_unit_rec_' . bin2hex(random_bytes(3));
        mkdir($recDir, 0777, true);
        try {
            $client = new InternalApiClient($api['url'], 'k');
            $svc = static function () use (&$em, $client, $cipher): SponsorshipClaimService {
                return new SponsorshipClaimService($em, $client, $cipher);
            };

            $this->assertThrowsWeb(403, static fn () => $svc()->submitClaim(
                new SubmitClaimRequestDTO((int) $fx['b1']->getId(), (int) $fx['outsider']->getId(), 'Food', '50.00', 'Non-member', ''),
                null,
                $recDir
            ), $em);

            $c1 = $svc()->submitClaim(new SubmitClaimRequestDTO((int) $fx['b1']->getId(), (int) $fx['owner']->getId(), 'Food', '1500.00', 'C1', '123456'), null, $recDir, (int) $fx['soc1']->getId());
            $this->assertThrowsWeb(409, static fn () => $svc()->submitClaim(
                new SubmitClaimRequestDTO((int) $fx['b1']->getId(), (int) $fx['owner']->getId(), 'Food', '800.00', 'OverCum', ''),
                null,
                $recDir,
                (int) $fx['soc1']->getId()
            ), $em);

            // Cross-society transition & claimant-only resubmission guard
            $svc()->transitionClaim((int) $c1->getId(), 'amendment_requested', (int) $fx['org']->getId(), 'Fix receipt', (int) $fx['soc1']->getId());
            $this->assertThrowsWeb(403, static fn () => $svc()->transitionClaim((int) $c1->getId(), 'submitted', (int) $fx['org']->getId(), 'Forge submit', (int) $fx['soc1']->getId()), $em);
            $svc()->transitionClaim((int) $c1->getId(), 'submitted', (int) $fx['owner']->getId(), 'Resubmitted');
            $svc()->transitionClaim((int) $c1->getId(), 'approved', (int) $fx['org']->getId(), 'OK', (int) $fx['soc1']->getId());

            // Account only has RM 500 cash, so RM 1500 reimbursement must fail cleanly
            $this->assertThrowsWeb(409, static fn () => $svc()->transitionClaim((int) $c1->getId(), 'reimbursed', (int) $fx['org']->getId(), 'Pay', (int) $fx['soc1']->getId()), $em);

            // Reject another claim & verify terminal receipt attachment is blocked
            $c2 = $svc()->submitClaim(new SubmitClaimRequestDTO((int) $fx['b1']->getId(), (int) $fx['owner']->getId(), 'Misc', '200.00', 'C2', ''), null, $recDir, (int) $fx['soc1']->getId());
            $svc()->transitionClaim((int) $c2->getId(), 'rejected', (int) $fx['org']->getId(), 'Nope', (int) $fx['soc1']->getId());
            $png = $this->makePngFile();
            $this->assertThrowsWeb(409, static fn () => $svc()->attachReceipt((int) $c2->getId(), (int) $fx['owner']->getId(), ['name' => 'r.png', 'tmp_name' => $png, 'error' => UPLOAD_ERR_OK, 'size' => filesize($png)], $recDir), $em);

            // Force DB flush error and confirm uploaded file is cleaned up
            $em->getEventManager()->addEventListener(Events::onFlush, new class {
                public function onFlush(): void { throw new RuntimeException('DB flush failure'); }
            });
            $before = count(glob($recDir . '/*') ?: []);
            try {
                $svc()->submitClaim(
                    new SubmitClaimRequestDTO((int) $fx['b1']->getId(), (int) $fx['owner']->getId(), 'Misc', '100.00', 'FailFlush', ''),
                    ['name' => 'r.png', 'tmp_name' => $png, 'error' => UPLOAD_ERR_OK, 'size' => filesize($png)],
                    $recDir
                );
            } catch (RuntimeException) {
            }
            @unlink($png);
            self::assertSame($before, count(glob($recDir . '/*') ?: []), 'Failed flush must remove uploaded receipt file.');
        } finally {
            proc_terminate($api['proc']);
            @unlink($api['script']);
            array_map('unlink', glob($recDir . '/*') ?: []);
            @rmdir($recDir);
            $em->close();
        }
    }

    public function testTicketSettlementCapSignoffSnapshotAndClearanceCompliance(): void
    {
        $em = $this->createSqliteEm();
        $fx = $this->seedFixture($em);
        $api = $this->startMockApi();
        try {
            $client = new InternalApiClient($api['url'], 'k');
            $ledger = static function () use (&$em, $client): TreasuryLedgerService {
                return new TreasuryLedgerService($em, $client);
            };

            $this->assertThrowsWeb(404, static fn () => $ledger()->recordTicketSettlement((int) $fx['soc1']->getId(), (int) $fx['ev2']->getId(), '50.00', (int) $fx['owner']->getId()), $em);
            $this->assertThrowsWeb(409, static fn () => $ledger()->recordTicketSettlement((int) $fx['soc1']->getId(), (int) $fx['ev1']->getId(), '150.00', (int) $fx['owner']->getId()), $em);

            $ledger()->recordTicketSettlement((int) $fx['soc1']->getId(), (int) $fx['ev1']->getId(), '70.00', (int) $fx['owner']->getId());
            $signoff = $ledger()->signOff((int) $fx['soc1']->getId(), (int) $fx['owner']->getId(), 'owner');
            self::assertNotNull($signoff->getSnapshotHash());

            // Mutate underlying ledger after Owner sign-off -> Stage 2 Admin sign-off must reject stale snapshot
            $ledger()->recordTicketSettlement((int) $fx['soc1']->getId(), (int) $fx['ev1']->getId(), '50.00', (int) $fx['owner']->getId());
            $this->assertThrowsWeb(409, static fn () => $ledger()->signOff((int) $fx['soc1']->getId(), (int) $fx['admin']->getId(), 'admin'), $em);

            $ledger()->signOff((int) $fx['soc1']->getId(), (int) $fx['owner']->getId(), 'owner');
            $finalSignoff = $ledger()->signOff((int) $fx['soc1']->getId(), (int) $fx['admin']->getId(), 'admin');
            self::assertNotNull($finalSignoff->getAdminSignedAt());

            // Financial clearance checks uncommitted pool & CSV full-ledger + PHP 8.4 fputcsv escape
            $clr = (new BudgetAllocationService($em))->evaluateFinancialClearance(new FinancialClearanceRequestDTO('M5-REG-1', (int) $fx['soc1']->getId(), null, '5000.00'));
            self::assertSame('approved', $clr->decisionStatus);
            self::assertCount(2, $ledger()->getLedgerTransactions((int) $fx['soc1']->getId(), (int) $fx['ev1']->getId()));
            self::assertSame('=cmd', ltrim(DataMasker::safeCsvCell('=cmd'), "'"));
        } finally {
            proc_terminate($api['proc']);
            @unlink($api['script']);
            $em->close();
        }
    }

    public function testBudgetCategoryDeletionProtectsUsedCategoriesAndDeletesUnused(): void
    {
        $em = $this->createSqliteEm();
        $fx = $this->seedFixture($em);
        $cipher = new AesGcmCipher(random_bytes(32));
        $api = $this->startMockApi();
        $recDir = sys_get_temp_dir() . '/m5_catdel_' . bin2hex(random_bytes(3));
        mkdir($recDir, 0777, true);
        try {
            $budgetSvc = static function () use (&$em): BudgetAllocationService {
                return new BudgetAllocationService($em);
            };
            $unused = $budgetSvc()->addLineItem((int) $fx['b1']->getId(), 'Stage Audio', '300.00', (int) $fx['soc1']->getId());
            $unusedId = (int) $unused->getId();

            // Cross-society IDOR delete is forbidden
            $this->assertThrowsWeb(403, static fn () => $budgetSvc()->deleteLineItem((int) $fx['b1']->getId(), $unusedId, (int) $fx['soc2']->getId()), $em);

            // Unused category deletes cleanly without changing parent ceiling
            $budgetSvc()->deleteLineItem((int) $fx['b1']->getId(), $unusedId, (int) $fx['soc1']->getId());
            $em->clear();
            self::assertNull($em->find(BudgetLineItem::class, $unusedId));
            self::assertSame('2200.00', \App\Utils\MoneyMath::normalize($em->find(EventBudget::class, (int) $fx['b1']->getId())?->getCeilingAmount()));

            // Category matched only by claim categoryName (lineItemId = null, as in web UI) must block deletion
            $client = new InternalApiClient($api['url'], 'k');
            $claimSvc = static function () use (&$em, $client, $cipher): SponsorshipClaimService {
                return new SponsorshipClaimService($em, $client, $cipher);
            };
            $claimSvc()->createSponsorship(new CreateSponsorshipRequestDTO((int) $fx['soc1']->getId(), (int) $fx['b1']->getId(), 'CashCo', 'cash', '1000.00', 'cash@co.my', '514011229988'));
            $spList = $em->getRepository(Sponsorship::class)->findAll();
            $claimSvc()->logSponsorshipTranche((int) $spList[0]->getId(), '1000.00', (int) $fx['owner']->getId(), (int) $fx['soc1']->getId());

            $claim = $claimSvc()->submitClaim(
                new SubmitClaimRequestDTO((int) $fx['b1']->getId(), (int) $fx['owner']->getId(), 'catering', '150.00', 'Snacks', '514011229988'),
                null,
                $recDir,
                (int) $fx['soc1']->getId()
            );
            $this->assertThrowsWeb(409, static fn () => $budgetSvc()->deleteLineItem((int) $fx['b1']->getId(), (int) $fx['l1']->getId(), (int) $fx['soc1']->getId()), $em);

            // Approved and reimbursed category must still remain protected (claims + ledger transactions)
            $claimSvc()->transitionClaim((int) $claim->getId(), 'approved', (int) $fx['org']->getId(), 'OK', (int) $fx['soc1']->getId());
            $claimSvc()->transitionClaim((int) $claim->getId(), 'reimbursed', (int) $fx['org']->getId(), 'Paid', (int) $fx['soc1']->getId());
            $this->assertThrowsWeb(409, static fn () => $budgetSvc()->deleteLineItem((int) $fx['b1']->getId(), (int) $fx['l1']->getId(), (int) $fx['soc1']->getId()), $em);
            self::assertNotNull($em->find(BudgetLineItem::class, (int) $fx['l1']->getId()));
        } finally {
            proc_terminate($api['proc']);
            @unlink($api['script']);
            array_map('unlink', glob($recDir . '/*') ?: []);
            @rmdir($recDir);
            $em->close();
        }
    }

    public function testBankAccountDigitsOnlyValidationAndEncryption(): void
    {
        $em = $this->createSqliteEm();
        $fx = $this->seedFixture($em);
        $cipher = new AesGcmCipher(random_bytes(32));
        $client = new InternalApiClient('http://127.0.0.1', 'k');
        $svc = new SponsorshipClaimService($em, $client, $cipher);

        $invalidInputs = ['CIMB 880011223344', 'Maybank123', '5140-1122-9988', ' 514011229988', '514011229988 ', '123.45', 'abcdef', '   '];
        foreach ($invalidInputs as $bad) {
            $this->assertThrowsWeb(422, static fn () => CreateSponsorshipRequestDTO::fromPost([
                'sponsor_name'     => 'Valid Sponsor Co.',
                'sponsorship_type' => 'cash',
                'pledged_amount'   => '500.00',
                'liaison_email'    => 'finance@partner.com.my',
                'bank_account'     => $bad,
            ], (int) $fx['soc1']->getId()), $em);

            $this->assertThrowsWeb(422, static fn () => SubmitClaimRequestDTO::fromPost([
                'budget_id'     => (string) $fx['b1']->getId(),
                'category_name' => 'Catering & Refreshments',
                'amount'        => '50.00',
                'description'   => 'Coffee & tea, RM 50.00.',
                'payout_bank'   => $bad,
            ], (int) $fx['owner']->getId()), $em);

            $this->assertThrowsWeb(422, static fn () => $svc->createSponsorship(
                new CreateSponsorshipRequestDTO((int) $fx['soc1']->getId(), null, 'Direct', 'cash', '100.00', 'a@b.my', $bad)
            ), $em);
        }

        $spDto = CreateSponsorshipRequestDTO::fromPost([
            'sponsor_name'     => 'Digits Partner Sdn Bhd',
            'sponsorship_type' => 'cash',
            'pledged_amount'   => '750.00',
            'liaison_email'    => 'finance@digits.com.my',
            'bank_account'     => '880011223344',
        ], (int) $fx['soc1']->getId());
        $sp = $svc->createSponsorship($spDto);
        self::assertSame('********3344', $sp->getBankAccountMasked());
        self::assertSame('880011223344', $cipher->decrypt($sp->getBankAccountEncrypted(), 'sponsorship:' . $sp->getSponsorCode()));

        $clDto = SubmitClaimRequestDTO::fromPost([
            'budget_id'     => (string) $fx['b1']->getId(),
            'category_name' => 'Prizes & Certificates',
            'amount'        => '80.00',
            'description'   => 'Trophies & printed certs!',
            'payout_bank'   => '514011223344',
        ], (int) $fx['owner']->getId());
        $cl = $svc->submitClaim($clDto, null, sys_get_temp_dir(), (int) $fx['soc1']->getId());
        self::assertSame('********3344', $cl->getPayoutBankMasked());
        self::assertSame('514011223344', $cipher->decrypt((string) $cl->getPayoutBankEncrypted(), 'expense_claim:' . $cl->getClaimCode()));
        $em->close();
    }
}
