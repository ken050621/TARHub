<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (PHPUnit Core Verification Suite)
 */

namespace Tests;

use App\Core\Clock;
use App\DTO\Request\FinancialClearanceRequestDTO;
use App\DTO\Request\RegisterRequestDTO;
use App\DTO\Request\SubmitClaimRequestDTO;
use App\DTO\Response\ClearanceResultResponseDTO;
use App\DTO\Response\IfaResponseDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Ticketing\PromoCode;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\ExpenseClaim;
use App\Entity\Treasury\SocietyAccount;
use App\Exception\WebException;
use App\Pattern\Factory\AccountContextFactory;
use App\Pattern\Factory\AdminContext;
use App\Pattern\Factory\GuestContext;
use App\Pattern\Factory\MemberContext;
use App\Pattern\Factory\SocietyOwnerContext;
use App\Pattern\Observer\NotificationDispatcher;
use App\Pattern\Observer\NotificationObserverInterface;
use App\Pattern\State\ClaimStateFactory;
use App\Pattern\Strategy\TicketPricingResolver;
use App\Security\AesGcmCipher;
use App\Security\Argon2Hasher;
use App\Security\FileUploadGuard;
use App\Security\LocalRedirect;
use App\Security\QrHmacSigner;
use App\Service\Discovery\DiscoveryService;
use App\Utils\DataMasker;
use App\Utils\MoneyMath;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class TarhubCoreTest extends TestCase
{
    public function testFactoryMethodCreatesTwoAccountContexts(): void
    {
        $user = new User('Lim', 'lim@student.tarc.edu.my', '25WMR1', 'h', 'user');
        $admin = new User('Admin', 'admin@tarc.edu.my', 'STF1', 'h', 'admin');
        $soc = new Society($user, 'CS', 'cs', 'Desc', 'Tech', 'approved');
        $ownerMem = new SocietyMembership($user, $soc, 'owner', 'active');

        $this->assertInstanceOf(GuestContext::class, AccountContextFactory::create(null));
        $this->assertInstanceOf(MemberContext::class, AccountContextFactory::create($user, []));
        $org = AccountContextFactory::create($user, [$ownerMem]);
        $this->assertInstanceOf(SocietyOwnerContext::class, $org);
        $this->assertTrue($org->can('portal.treasury_decrypt'));
        $this->assertInstanceOf(AdminContext::class, AccountContextFactory::create($admin, []));
    }

    public function testObserverPatternDispatchesToAllObservers(): void
    {
        $dispatcher = new NotificationDispatcher();
        $obs = new class implements NotificationObserverInterface {
            public function handle(array $userIds, string $title, string $message): int
            {
                return count($userIds);
            }
        };
        $dispatcher->attach($obs);
        $dispatcher->attach($obs);
        $this->assertSame(6, $dispatcher->dispatch([1, 2, 3], 'Alert', 'Body'));
    }

    public function testStrategyPricingResolvesPromoEarlyBirdAndStandard(): void
    {
        $now = Clock::now();
        $u = new User('U', 'u@student.tarc.edu.my', '25WMR2', 'h', 'user');
        $soc = new Society($u, 'CS', 'cs2', 'Desc', 'Tech', 'approved');
        $venue = new Venue('DK', 'Block B', 100);
        $cat = new Category('Tech', 'tech');
        $event = new Event($soc, $venue, $cat, $u, 'Hack', 'Desc', 'on-campus', 'public', $now->modify('+5 days'), $now->modify('+6 days'), 100, '100.00', '500.00');
        $event->setEarlyBird('80.00', $now->modify('+2 days'));

        $promo = new PromoCode($event, 'SAVE25', 25, 10, $now->modify('+3 days'));
        $this->assertSame('60.00', TicketPricingResolver::resolve($event, $promo)->calculate($event, $promo));
        $this->assertSame('80.00', TicketPricingResolver::resolve($event, null)->calculate($event, null));

        $event->setEarlyBird('80.00', $now->modify('-1 day'));
        $this->assertSame('100.00', TicketPricingResolver::resolve($event, null)->calculate($event, null));
    }

    public function testStatePatternEnforcesLifecycleAndNonSelfReview(): void
    {
        $now = Clock::now();
        $u = new User('Claimant', 'c@student.tarc.edu.my', '25WMR3', 'h', 'user');
        $soc = new Society($u, 'CS', 'cs3', 'Desc', 'Tech', 'approved');
        $acc = new SocietyAccount($soc, '2026-S2', '1000.00', '5000.00');
        $event = new Event($soc, new Venue('V', 'B', 50), new Category('T', 't'), $u, 'Ev', 'D', 'on-campus', 'public', $now->modify('+2 days'), $now->modify('+3 days'), 50, '0.00', '100.00');
        $budget = new EventBudget($acc, $event, '500.00');
        $claim = new ExpenseClaim($budget, null, $u, 'CLM-2026-001', 'Catering', '120.00', 'Lunch');

        $bypassBlocked = false;
        try {
            $claim->setStatus('reimbursed');
        } catch (\LogicException) {
            $bypassBlocked = true;
        }
        $this->assertTrue($bypassBlocked, 'Direct setStatus() bypass must be blocked.');

        $claim->applyStateTransition(ClaimStateFactory::forStatus($claim->getStatus()), 'approved', 999, 'OK');
        $this->assertSame('approved', $claim->getStatus());

        $claim->applyStateTransition(ClaimStateFactory::forStatus($claim->getStatus()), 'reimbursed', 999);
        $this->assertSame('reimbursed', $claim->getStatus());

        $this->expectException(WebException::class);
        $claim->applyStateTransition(ClaimStateFactory::forStatus($claim->getStatus()), 'approved', 999);
    }

    public function testSecurityPrimitivesAndAadAndFilenameSanitization(): void
    {
        $hash = Argon2Hasher::hash('Secret123!');
        $this->assertTrue(Argon2Hasher::verify('Secret123!', $hash));

        $signer = new QrHmacSigner('unit-test-secret');
        $token = $signer->sign(42, 7, 3, 'abc123');
        $this->assertSame(42, $signer->verify($token)['ticket_id'] ?? null);
        $this->assertNull($signer->verify($token . 'tampered'));

        $cipher = new AesGcmCipher(random_bytes(32));
        $enc = $cipher->encrypt('514011229988', 'sponsorship:SPN-1');
        $this->assertSame('514011229988', $cipher->decrypt($enc, 'sponsorship:SPN-1'));

        $aadFailed = false;
        try {
            $cipher->decrypt($enc, 'sponsorship:SPN-OTHER');
        } catch (RuntimeException) {
            $aadFailed = true;
        }
        $this->assertTrue($aadFailed, 'Cross-record AAD transplant must fail decryption.');

        $this->assertSame('********9988', DataMasker::maskBankAccount('514011229988'));
        $this->assertSame("'=SUM(A1:A2)", DataMasker::safeCsvCell('=SUM(A1:A2)'));
        $this->assertSame('150.25', MoneyMath::add('100.10', '50.15'));

        $ifa = IfaResponseDTO::success(['ok' => true])->toArray();
        $this->assertSame('S', $ifa['status']);

        $this->expectException(WebException::class);
        FileUploadGuard::sanitizeOriginalFilename('../../public/shell.php.jpg');
    }

    public function testRequestAndResponseDtosValidateAndSerialize(): void
    {
        $reg = RegisterRequestDTO::fromPost([
            'name'             => '  Tan Wei Ming ',
            'email'            => 'TANWM@gmail.com',
            'password'         => 'StrongPass1!',
            'confirm_password' => 'StrongPass1!',
        ]);
        $this->assertSame('Tan Wei Ming', $reg->name);
        $this->assertSame('tanwm@gmail.com', $reg->email);
        $this->assertStringStartsWith('TAR', $reg->studentId);

        $claim = SubmitClaimRequestDTO::fromPost([
            'budget_id'     => '3',
            'category_name' => 'Catering',
            'amount'        => '125.5',
            'description'   => 'Lunch boxes',
            'payout_bank'   => '514011229988',
        ], 7);
        $this->assertSame('125.50', $claim->amount);
        $this->assertSame(7, $claim->claimantId);

        $clr = FinancialClearanceRequestDTO::fromJson([
            'request_id'          => 'CLR-TEST-1',
            'external_society_id' => 1,
            'external_event_id'   => 2,
            'requested_amount'    => '400',
        ], 'fallback');
        $this->assertSame('400.00', $clr->requestedAmount);

        $res = new ClearanceResultResponseDTO(true, 'approved', '4600.00', 'Idempotent replay.');
        $arr = $res->toArray();
        $this->assertTrue($arr['idempotent_replay']);
        $this->assertSame('approved', $arr['decision_status']);

        $this->expectException(WebException::class);
        RegisterRequestDTO::fromPost([
            'name'             => 'Mismatch User',
            'email'            => 'user@gmail.com',
            'password'         => 'StrongPass1!',
            'confirm_password' => 'DifferentPass1!',
        ]);
    }

    public function testLoginRedirectAllowsOnlySafeLocalPaths(): void
    {
        $this->assertSame('/events?q=music', LocalRedirect::sanitize('/events?q=music'));
        $this->assertSame('/home', LocalRedirect::sanitize('//attacker.example'));
        $this->assertSame('/home', LocalRedirect::sanitize('/\\attacker.example'));
        $this->assertSame('/home', LocalRedirect::sanitize('/%2f%2fattacker.example'));
        $this->assertSame('/home', LocalRedirect::sanitize('/%5c%5cattacker.example'));
        $this->assertSame('/home', LocalRedirect::sanitize('https://attacker.example'));
        $this->assertSame('/home', LocalRedirect::sanitize('/'));
    }

    public function testStrictAndSearchFiltersBothQueryAndLocation(): void
    {
        $events = [
            [
                'id'            => 1,
                'title'         => 'TAR UMT Cloud & AI Hackathon 2026',
                'description'   => 'Build AI apps',
                'category'      => 'Technology',
                'societyName'   => 'Computer Science Society',
                'mode'          => 'on-campus',
                'venueName'     => 'DTAR',
                'venueBuilding' => 'Main Campus, Setapak',
                'venueLocation' => 'TARUMT, Setapak, Kuala Lumpur',
            ],
            [
                'id'            => 2,
                'title'         => 'Acoustic Guitar Night',
                'description'   => 'Live music in KL',
                'category'      => 'Music',
                'societyName'   => 'Music Club',
                'mode'          => 'on-campus',
                'venueName'     => 'DK ABA',
                'venueBuilding' => 'Block B',
                'venueLocation' => 'TARUMT, Setapak, Kuala Lumpur',
            ],
            [
                'id'            => 3,
                'title'         => 'Online AI Career Talk',
                'description'   => 'Virtual AI mentorship',
                'category'      => 'Career',
                'societyName'   => 'CS Society',
                'mode'          => 'online',
                'venueName'     => 'Zoom',
                'venueBuilding' => 'Virtual',
                'venueLocation' => 'Online',
            ],
        ];

        // AI + Kuala Lumpur -> ONLY event 1 (must match BOTH; excludes Music in KL and Online AI)
        $aiKl = DiscoveryService::filterEvents($events, 'AI', '', '', 'Kuala Lumpur');
        $this->assertCount(1, $aiKl);
        $this->assertSame(1, $aiKl[0]['id']);

        // AI + Penang -> 0 results (strict AND, never OR)
        $aiPenang = DiscoveryService::filterEvents($events, 'AI', '', '', 'Penang');
        $this->assertCount(0, $aiPenang);

        // AI + Online Events -> ONLY event 3
        $aiOnline = DiscoveryService::filterEvents($events, 'AI', '', '', 'Online Events');
        $this->assertCount(1, $aiOnline);
        $this->assertSame(3, $aiOnline[0]['id']);

        // AI + All Locations -> events 1 and 3
        $aiAll = DiscoveryService::filterEvents($events, 'AI', '', '', 'All Locations');
        $this->assertCount(2, $aiAll);
    }
}
