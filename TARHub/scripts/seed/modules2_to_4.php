<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Idempotent Seeder — Modules 2, 3 & 4)
 */

use App\Core\Clock;
use App\Core\InternalApiClient;
use App\DTO\Request\ScanQrRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Bookmark;
use App\Entity\Discovery\Category;
use App\Entity\Discovery\ChatMessage;
use App\Entity\Discovery\EventComment;
use App\Entity\Discovery\Notification;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\EventAuditLog;
use App\Entity\Proposal\Venue;
use App\Entity\Ticketing\AttendanceLog;
use App\Entity\Ticketing\Payment;
use App\Entity\Ticketing\PromoCode;
use App\Entity\Ticketing\Registration;
use App\Entity\Ticketing\Ticket;
use App\Security\QrHmacSigner;
use App\Service\Discovery\DiscoveryService;
use App\Service\Ticketing\TicketingService;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @param array{users: array<string, User>, categories: array<string, Category>, venues: array<string, Venue>, societies: array<string, Society>} $core
 * @return array<string, Event>
 */
function seedModules2To4(
    EntityManagerInterface $em,
    InternalApiClient $apiClient,
    QrHmacSigner $qrSigner,
    array $core,
): array {
    $now = Clock::now();
    $u = $core['users'];
    $c = $core['categories'];
    $v = $core['venues'];
    $s = $core['societies'];

    $careerCat = $em->getRepository(Category::class)->findOneBy(['name' => 'Career & Business'])
        ?? $em->getRepository(Category::class)->findOneBy(['name' => 'Career'])
        ?? $c['Technology'];
    $gamesCat = $em->getRepository(Category::class)->findOneBy(['name' => 'Games']) ?? $c['Technology'];

    // Module 3 Events spanning published (upcoming, past, members-only, online), draft, and cancelled
    $hack = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        $v['dtar'],
        $c['Technology'],
        $u['owner'],
        'TAR UMT Cloud & AI Hackathon 2026',
        'A 24-hour campus buildathon with industry mentors, live demos, and RM 3,000 in prizes.',
        'on-campus',
        'public',
        $now->modify('+7 days 09:00'),
        $now->modify('+7 days 18:00'),
        120,
        '25.00',
        '2200.00',
        'published',
        '18.00',
        $now->modify('+4 days'),
        true,
    );

    $membersWorkshop = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        $v['lab'],
        $c['Technology'],
        $u['coOrg'],
        'CSS Members-Only System Design Lab',
        'Exclusive hands-on architecture clinic strictly for approved Computer Science Society members.',
        'on-campus',
        'members_only',
        $now->modify('+11 days 14:00'),
        $now->modify('+11 days 17:00'),
        40,
        '0.00',
        '350.00',
        'published',
    );

    $webinar = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        null,
        $careerCat,
        $u['owner'],
        'Tech Internship & Resume Review Online AMA',
        'Live online Q&A with TAR UMT alumni working in software engineering and cloud roles.',
        'online',
        'public',
        $now->modify('+5 days 20:00'),
        $now->modify('+5 days 21:30'),
        200,
        '0.00',
        '0.00',
        'published',
    );

    $careerNight = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        $v['dk'],
        $careerCat,
        $u['owner'],
        'Industry Tech Career Night 2026',
        'Employer networking evening, mock interviews, and engineering career panel at DK ABA.',
        'on-campus',
        'public',
        $now->modify('+12 days 18:30'),
        $now->modify('+12 days 21:30'),
        150,
        '15.00',
        '1800.00',
        'published',
    );

    $showcase = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        $v['dk'],
        $c['Technology'],
        $u['coOrg'],
        'FOCS Tech Showcase & Alumni Mixer',
        'Completed showcase of student capstone prototypes with alumni mentoring and lightning talks.',
        'on-campus',
        'public',
        $now->modify('-5 days 14:00'),
        $now->modify('-5 days 18:00'),
        100,
        '10.00',
        '1000.00',
        'published',
    );

    $gameJam = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        $v['lab'],
        $gamesCat,
        $u['coOrg'],
        'Mid-Term Retro Game Jam (Cancelled)',
        'Rescheduled student game jam; remaining budget ceiling released back to pool.',
        'on-campus',
        'public',
        $now->modify('+18 days 10:00'),
        $now->modify('+18 days 18:00'),
        50,
        '0.00',
        '500.00',
        'cancelled',
    );

    $draftWorkshop = seedFindOrCreateEvent(
        $em,
        $s['cs'],
        $v['dk'],
        $c['Technology'],
        $u['owner'],
        'Campus DevOps Bootcamp Workshop',
        'Draft event proposal ready to demonstrate Module 3 publish checks & Module 5 Financial Clearance.',
        'on-campus',
        'public',
        $now->modify('+21 days 09:30'),
        $now->modify('+21 days 17:00'),
        80,
        '10.00',
        '1200.00',
        'draft',
    );

    $jam = seedFindOrCreateEvent(
        $em,
        $s['music'],
        $v['dk'],
        $c['Music'],
        $u['student'],
        'Sunset Acoustic Jam Night',
        'Unwind after lectures with live student acoustic performances and open mic slots.',
        'on-campus',
        'public',
        $now->modify('+10 days 18:30'),
        $now->modify('+10 days 21:30'),
        180,
        '12.00',
        '600.00',
        'published',
    );

    $em->flush();

    // Module 3 Audit Logs (idempotent per event+action)
    $auditEntries = [
        [$hack, $u['owner'], 'published', 'Sample hackathon published with Financial Clearance approved.'],
        [$careerNight, $u['owner'], 'published', 'Sample career night published under semester pool cap.'],
        [$gameJam, $u['coOrg'], 'cancelled', 'Sample cancelled event to demonstrate uncommitted budget release.'],
        [$draftWorkshop, $u['owner'], 'draft_created', 'Sample draft proposal awaiting publish verification.'],
    ];
    foreach ($auditEntries as [$ev, $actor, $action, $remarks]) {
        if ($em->getRepository(EventAuditLog::class)->findOneBy(['event' => $ev, 'action' => $action]) === null) {
            $em->persist(new EventAuditLog($ev, $actor, $action, $remarks));
        }
    }

    // Module 4 Promo Codes
    if ($em->getRepository(PromoCode::class)->findOneBy(['event' => $hack, 'code' => 'TARUMT20']) === null) {
        $em->persist(new PromoCode($hack, 'TARUMT20', 20, 50, $now->modify('+6 days')));
    }
    if ($em->getRepository(PromoCode::class)->findOneBy(['event' => $careerNight, 'code' => 'CAREER10']) === null) {
        $em->persist(new PromoCode($careerNight, 'CAREER10', 10, 30, $now->modify('+10 days')));
    }

    // Module 2 Comments, Bookmarks & Group Chat
    if ($em->getRepository(EventComment::class)->findOneBy(['event' => $hack, 'author' => $u['owner']]) === null) {
        $em->persist(new EventComment($hack, $u['owner'], 'Welcome! Bring your laptop and student ID for QR check-in.', true));
    }
    if ($em->getRepository(Bookmark::class)->findOneBy(['user' => $u['newbie'], 'event' => $hack]) === null) {
        $em->persist(new Bookmark($u['newbie'], $hack));
    }
    if ($em->getRepository(ChatMessage::class)->findOneBy(['society' => $s['cs'], 'sender' => $u['owner']]) === null) {
        $em->persist(new ChatMessage($s['cs'], $u['owner'], 'Welcome to the Computer Science Society group chat! Feel free to form hackathon teams here.', true));
        $em->persist(new ChatMessage($s['cs'], $u['student'], 'Hey everyone! Looking for 1 backend teammate for Cloud & AI Hackathon 2026.'));
    }
    if ($em->getRepository(ChatMessage::class)->findOneBy(['society' => $s['music'], 'sender' => $u['student']]) === null) {
        $em->persist(new ChatMessage($s['music'], $u['student'], 'Acoustic Jam Night setlist signups are now open!'));
    }

    $em->flush();

    // Module 4 Registrations, Paid Stripe-Test Payments, Signed QR Tickets & Check-ins
    $ticketing = new TicketingService($em, $apiClient, $qrSigner);
    $discovery = new DiscoveryService($em, $apiClient);

    $seedPaidTicket = static function (
        Event $ev,
        User $buyer,
        string $promoCode,
        string $suffix,
        ?User $checkInScanner,
    ) use ($em, $ticketing): void {
        if ($em->getRepository(Registration::class)->findOneBy(['event' => $ev, 'user' => $buyer]) !== null) {
            return;
        }
        $reg = $ticketing->rsvpOrBuy((int) $ev->getId(), (int) $buyer->getId(), $promoCode);
        if ($ev->isPaid()) {
            $payment = new Payment($reg, 'cs_test_demo_' . $suffix, $reg->getAmountPaid(), 'myr', 'test');
            $payment->markPaid('pi_test_demo_' . $suffix, $reg->getAmountPaid());
            $em->persist($payment);
            $em->flush();
            $ticketing->confirmPaidRegistration($reg);
        }
        if ($checkInScanner !== null) {
            $ticket = $em->getRepository(Ticket::class)->findOneBy(['registration' => $reg]);
            if ($ticket instanceof Ticket && $em->getRepository(AttendanceLog::class)->findOneBy(['ticket' => $ticket]) === null) {
                $ticketing->scanQrCheckIn(new ScanQrRequestDTO((int) $ev->getId(), $ticket->getSignedPayload(), (int) $checkInScanner->getId()));
            }
        }
    };

    // Hackathon paid tickets: RM 14.40 (promo TARUMT20 on RM 18 early bird) + RM 18.00 + RM 18.00 = RM 50.40
    $seedPaidTicket($hack, $u['student'], 'TARUMT20', 'hack_std', $u['owner']);
    $seedPaidTicket($hack, $u['member2'], '', 'hack_mem2', $u['owner']);
    $seedPaidTicket($hack, $u['newbie'], '', 'hack_newb', null); // Ready for live QR Scanner test

    // Career Night paid tickets: 3 x RM 15.00 = RM 45.00
    $seedPaidTicket($careerNight, $u['student'], '', 'car_std', $u['owner']);
    $seedPaidTicket($careerNight, $u['member2'], '', 'car_mem2', $u['owner']);
    $seedPaidTicket($careerNight, $u['coOrg'], '', 'car_co', null);

    // Past FOCS Tech Showcase paid tickets: 2 x RM 10.00 = RM 20.00 + Verified Reviews
    $seedPaidTicket($showcase, $u['student'], '', 'shw_std', $u['coOrg']);
    $seedPaidTicket($showcase, $u['member2'], '', 'shw_mem2', $u['coOrg']);
    foreach ([[$u['student'], 5, 'Well-organized showcase and useful alumni feedback on architectures!'], [$u['member2'], 4, 'Great project demos and smooth QR entry.']] as [$revUser, $stars, $text]) {
        if ($em->getRepository(\App\Entity\Discovery\EventReview::class)->findOneBy(['event' => $showcase, 'reviewer' => $revUser]) === null) {
            $discovery->submitVerifiedReview((int) $showcase->getId(), (int) $revUser->getId(), $stars, $text);
        }
    }

    // Free Members-Only Workshop RSVP tickets
    $seedPaidTicket($membersWorkshop, $u['student'], '', 'lab_std', null);
    $seedPaidTicket($membersWorkshop, $u['member2'], '', 'lab_mem2', null);

    // Music Club Jam Night paid tickets: 2 x RM 12.00 = RM 24.00
    if ($jam->isPaid()) {
        $seedPaidTicket($jam, $u['coOrg'], '', 'jam_co', $u['student']);
        $seedPaidTicket($jam, $u['member2'], '', 'jam_mem2', null);
    }

    // Module 2 Notification sample
    if ($em->getRepository(Notification::class)->findOneBy(['recipient' => $u['owner'], 'title' => 'TARHub Demo Environment Ready']) === null) {
        $em->persist(new Notification($u['owner'], 'in_app', 'TARHub Demo Environment Ready', 'Sample data across Modules 1-5 has been initialized for review.'));
    }
    $em->flush();

    return [
        'hack'            => $hack,
        'membersWorkshop' => $membersWorkshop,
        'webinar'         => $webinar,
        'careerNight'     => $careerNight,
        'showcase'        => $showcase,
        'gameJam'         => $gameJam,
        'draftWorkshop'   => $draftWorkshop,
        'jam'             => $jam,
    ];
}
