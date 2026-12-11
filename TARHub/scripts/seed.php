<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Database Seeder — v2 2-Account Model & 10-Entity Module 5)
 */

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Discovery\ChatMessage;
use App\Entity\Discovery\EventComment;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Ticketing\PromoCode;
use App\Entity\Treasury\BudgetLineItem;
use App\Entity\Treasury\EventBudget;
use App\Entity\Treasury\SocietyAccount;
use App\Entity\Treasury\Sponsorship;
use App\Entity\Treasury\TreasuryTransaction;
use App\Security\AesGcmCipher;
use App\Security\Argon2Hasher;
use App\Utils\DataMasker;

$container = require dirname(__DIR__) . '/config/bootstrap.php';
$em = $container['em'];

// 1. Users (Strictly 2 account types: 'user' and 'admin'; password: "password")
$hash = Argon2Hasher::hash('password');
$owner = new User('Lim Sin Yung', 'owner@student.tarc.edu.my', '25WMR09850', $hash, 'user');
$owner->setInterestTags(['Technology', 'Design']);
$coOrg = new User('Lee Kai Sheng', 'coorg@student.tarc.edu.my', '25WMR09834', $hash, 'user');
$coOrg->setInterestTags(['Technology', 'Career']);
$student = new User('Moo Tai Seng', 'student@student.tarc.edu.my', '25WMR09853', $hash, 'user');
$student->setInterestTags(['Technology', 'Music']);
$newbie = new User('Lee Jun Hong', 'newbie@student.tarc.edu.my', '25WMR09833', $hash, 'user');
$newbie->setInterestTags(['Sports', 'Music']);
$admin = new User('TAR UMT Admin', 'admin@tarc.edu.my', 'STF1001', $hash, 'admin');

foreach ([$owner, $coOrg, $student, $newbie, $admin] as $u) {
    $em->persist($u);
}

// 2. Categories & Campus Venues
$cats = [];
foreach (['Technology', 'Music', 'Sports', 'Career', 'Cultural', 'Design'] as $name) {
    $c = new Category($name, strtolower($name));
    $em->persist($c);
    $cats[$name] = $c;
}
$aud = new Venue('Dewan Tunku Abdul Rahman (DTAR)', 'Main Campus, Setapak', 600, 'TARUMT, Setapak, Kuala Lumpur');
$dk = new Venue('DK ABA Lecture Hall', 'Block B, Main Campus', 250, 'TARUMT, Setapak, Kuala Lumpur');
$lab = new Venue('FOCS Innovation Lab 302', 'Block K, FOCS', 60, 'TARUMT, Setapak, Kuala Lumpur');
foreach ([$aud, $dk, $lab] as $v) {
    $em->persist($v);
}

// 3. Societies (2 approved + 1 pending_approval draft)
$csSoc = new Society($owner, 'TAR UMT Computer Science Society', 'cs-society', 'Building campus software, hackathons, and cloud workshops for TAR UMT students.', 'Technology', 'approved');
$musicSoc = new Society($student, 'TAR UMT Acoustic & Music Club', 'music-club', 'Weekly acoustic jam sessions, open mics, and live campus concerts.', 'Music', 'approved');
$pendingSoc = new Society($newbie, 'TAR UMT Drone & Robotics Club', 'drone-robotics', 'Student-led autonomous drone and robotics makerspace.', 'Technology', 'pending_approval');
foreach ([$csSoc, $musicSoc, $pendingSoc] as $s) {
    $em->persist($s);
}

// 4. Memberships (Owner, Co-Organizer, Approved Member, Pending Applicant)
$em->persist(new SocietyMembership($owner, $csSoc, 'owner', 'active'));
$em->persist(new SocietyMembership($coOrg, $csSoc, 'co_organizer', 'active'));
$em->persist(new SocietyMembership($student, $csSoc, 'member', 'active'));
$em->persist(new SocietyMembership($student, $musicSoc, 'owner', 'active'));
$em->persist(new SocietyMembership($owner, $musicSoc, 'member', 'pending'));
$em->persist(new SocietyMembership($newbie, $pendingSoc, 'owner', 'active'));

// 5. Society Treasury Accounts (Module 5)
$csAcc = new SocietyAccount($csSoc, '2026-S2', '2500.00', '8000.00');
$musicAcc = new SocietyAccount($musicSoc, '2026-S2', '1200.00', '5000.00');
$em->persist($csAcc);
$em->persist($musicAcc);

// 6. Published Events (Public, Members-Only, Paid, Free, Online)
$now = Clock::now();
$hack = new Event(
    $csSoc, $aud, $cats['Technology'], $owner,
    'TAR UMT Cloud & AI Hackathon 2026',
    'A 24-hour campus buildathon with industry mentors, live demos, and RM 3,000 in prizes.',
    'on-campus', 'public', $now->modify('+7 days 09:00'), $now->modify('+7 days 18:00'),
    120, '25.00', '2200.00'
);
$hack->setEarlyBird('18.00', $now->modify('+4 days'));
$hack->setStatus('published');
$hack->setFeatured(true);

$membersWorkshop = new Event(
    $csSoc, $lab, $cats['Technology'], $coOrg,
    'CSS Members-Only System Design Lab',
    'Exclusive hands-on architecture clinic strictly for approved Computer Science Society members.',
    'on-campus', 'members_only', $now->modify('+11 days 14:00'), $now->modify('+11 days 17:00'),
    40, '0.00', '350.00'
);
$membersWorkshop->setStatus('published');

$jam = new Event(
    $musicSoc, $dk, $cats['Music'], $student,
    'Sunset Acoustic Jam Night',
    'Unwind after lectures with live student acoustic performances and open mic slots.',
    'on-campus', 'public', $now->modify('+10 days 18:30'), $now->modify('+10 days 21:30'),
    180, '0.00', '600.00'
);
$jam->setStatus('published');

$webinar = new Event(
    $csSoc, $lab, $cats['Career'], $owner,
    'Tech Internship & Resume Review Online AMA',
    'Live online Q&A with TAR UMT alumni working in software engineering and cloud roles.',
    'online', 'public', $now->modify('+5 days 20:00'), $now->modify('+5 days 21:30'),
    200, '0.00', '0.00'
);
$webinar->setStatus('published');

foreach ([$hack, $membersWorkshop, $jam, $webinar] as $ev) {
    $em->persist($ev);
}

// 7. Promo Code, Event Comment, Group Chat Messages
$em->persist(new PromoCode($hack, 'TARUMT20', 20, 50, $now->modify('+6 days')));
$em->persist(new EventComment($hack, $owner, 'Welcome! Bring your laptop and student ID for QR check-in.', true));
$em->persist(new ChatMessage($csSoc, $owner, 'Welcome to the Computer Science Society group chat! Feel free to form hackathon teams here.', true));
$em->persist(new ChatMessage($csSoc, $student, 'Hey everyone! Looking for 1 backend teammate for Cloud & AI Hackathon 2026.'));
$em->persist(new ChatMessage($musicSoc, $student, 'Acoustic Jam Night setlist signups are now open!'));

// 8. Module 5 Event Budget, Line Items, Encrypted Sponsorship (with AAD) & Settled Ledger
$hackBudget = new EventBudget($csAcc, $hack, '2200.00');
$em->persist($hackBudget);
$em->persist(new BudgetLineItem($hackBudget, 'Catering & Refreshments', '1000.00'));
$em->persist(new BudgetLineItem($hackBudget, 'Prizes & Certificates', '1200.00'));

$cipher = AesGcmCipher::fromKeyFile((string) $container['securityConfig']['key_file']);
$spCode = 'SPN-2026-001';
$spAad = 'sponsorship:' . $spCode;
$sp = new Sponsorship(
    $csAcc, $hackBudget, $spCode, 'CloudNova Malaysia Sdn Bhd', 'cash', '1500.00',
    DataMasker::maskEmail('partners@cloudnova.my'), $cipher->encrypt('partners@cloudnova.my', $spAad),
    DataMasker::maskBankAccount('514011229988'), $cipher->encrypt('514011229988', $spAad)
);
$sp->setReceivedAmount('1000.00');
$sp->setStatus('partial');
$em->persist($sp);

$em->persist(new TreasuryTransaction($csAcc, $hackBudget, $sp, null, $owner, 'sponsorship_inflow', 'bank', 'inflow', '1000.00', 'Initial tranche from CloudNova Malaysia Sdn Bhd'));

$em->flush();
echo "TARHub v2 database seeded successfully!\n";
