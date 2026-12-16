<?php

declare(strict_types=1);

/**
 * Idempotent Catalog Seeder:
 * Ensures every Category has at least 3 approved Societies and
 * every approved Society has at least 6 published Events,
 * using real curated photos in /static/images/samples/{slug}.jpg.
 */

use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Treasury\SocietyAccount;
use Doctrine\ORM\EntityManagerInterface;

$container = require dirname(__DIR__) . '/config/bootstrap.php';
/** @var EntityManagerInterface $em */
$em = $container['em'];

$owners = $em->getRepository(User::class)->findBy(['accountRole' => 'user'], ['id' => 'ASC'], 6);
$venues = $em->getRepository(Venue::class)->findBy(['isActive' => true], ['id' => 'ASC']);
$categories = $em->getRepository(Category::class)->findBy([], ['id' => 'ASC']);
if ($owners === [] || $venues === [] || $categories === []) {
    fwrite(STDERR, "Run scripts/seed.php first so users, venues, and categories exist.\n");
    exit(1);
}

$societySuffixes = ['Club', 'Society', 'Guild'];
$eventTemplates = [
    ['Kickoff & Welcome Mixer', 'Meet committee leaders, connect with fellow TAR UMT students, and explore our semester roadmap.', 'on-campus', '0.00', 120, 3],
    ['Hands-On Skills Workshop', 'Interactive practical workshop guided by senior members and alumni mentors.', 'on-campus', '10.00', 80, 9],
    ['Industry Insights & Online AMA', 'Live virtual Q&A session with guest practitioners sharing real-world career advice.', 'online', '0.00', 180, 15],
    ['Weekend Bootcamp & Clinic', 'Intensive collaborative bootcamp designed to level up your core skills in one afternoon.', 'on-campus', '15.00', 60, 22],
    ['Inter-Faculty Showcase & Challenge', 'Friendly campus-wide showcase and team challenge with prizes and networking.', 'on-campus', '20.00', 140, 31],
    ['Semester Finale & Community Night', 'Celebrate semester highlights with demos, peer sharing, and refreshments.', 'on-campus', '0.00', 150, 42],
];

$createdSocieties = 0;
$createdEvents = 0;
$socRepo = $em->getRepository(Society::class);
$evRepo = $em->getRepository(Event::class);
$accRepo = $em->getRepository(SocietyAccount::class);

foreach ($categories as $catIdx => $cat) {
    $catName = $cat->getName();
    $slug = $cat->getSlug();
    $sampleImg = is_file(dirname(__DIR__) . "/public/static/images/samples/{$slug}.jpg")
        ? "/static/images/samples/{$slug}.jpg"
        : '/static/images/default_society.png';

    /** @var list<Society> $existingSocs */
    $existingSocs = $socRepo->findBy(['category' => $catName, 'status' => 'approved'], ['id' => 'ASC']);
    $needSocs = max(0, 3 - count($existingSocs));

    for ($i = 0; $i < $needSocs; $i++) {
        $owner = $owners[($catIdx + $i) % count($owners)];
        $suffix = $societySuffixes[(count($existingSocs) + $i) % 3];
        $socName = "TAR UMT {$catName} {$suffix}";
        $socSlug = $slug . '-' . strtolower($suffix) . '-' . ($catIdx + 1) . ($i + 1);

        $soc = new Society(
            $owner,
            $socName,
            $socSlug,
            "Official TAR UMT student community dedicated to {$catName}. Join weekly meetups, hands-on workshops, and campus-wide collaborations.",
            $catName,
            'approved',
            null,
            'TAR UMT Setapak, Kuala Lumpur'
        );
        $soc->setCoverUrl($sampleImg);
        $em->persist($soc);
        $em->persist(new SocietyMembership($owner, $soc, 'owner', 'active'));
        $em->persist(new SocietyAccount($soc, '2026-S2', '2500.00', '8000.00'));
        $existingSocs[] = $soc;
        $createdSocieties++;
    }
    $em->flush();

    foreach ($existingSocs as $sIdx => $soc) {
        if ($accRepo->findOneBy(['society' => $soc]) === null) {
            $em->persist(new SocietyAccount($soc, '2026-S2', '2500.00', '8000.00'));
        }
        $existingEvs = $evRepo->findBy(['society' => $soc, 'status' => 'published']);
        $have = count($existingEvs);
        for ($eIdx = $have; $eIdx < 6; $eIdx++) {
            [$tplTitle, $tplDesc, $mode, $price, $cap, $dayOffset] = $eventTemplates[$eIdx % 6];
            $venue = $mode === 'online' ? null : $venues[($catIdx + $sIdx + $eIdx) % count($venues)];
            $actualCap = $venue !== null ? min($cap, $venue->getCapacity()) : $cap;
            $start = (new DateTimeImmutable('2026-12-18 10:00:00'))
                ->modify('+' . ($dayOffset + (($catIdx + $sIdx) % 14)) . ' days')
                ->setTime(9 + (($eIdx * 2 + $sIdx) % 9), 0);
            $end = $start->modify('+2 hours');

            $ev = new Event(
                $soc,
                $venue,
                $cat,
                $soc->getOwner(),
                "{$soc->getName()}: {$tplTitle}",
                "{$tplDesc} Hosted by {$soc->getName()} under {$catName}.",
                $mode,
                'public',
                $start,
                $end,
                $actualCap,
                $price,
                '0.00'
            );
            $ev->setStatus('published');
            $ev->setCoverUrl($sampleImg);
            $em->persist($ev);
            $createdEvents++;
        }
    }
    $em->flush();
}

// Also ensure any pre-existing approved societies with custom category labels have 6 published events
$fallbackCat = $categories[0];
$allApproved = $socRepo->findBy(['status' => 'approved'], ['id' => 'ASC']);
foreach ($allApproved as $sIdx => $soc) {
    $existingEvs = $evRepo->findBy(['society' => $soc, 'status' => 'published']);
    $have = count($existingEvs);
    if ($have >= 6) {
        continue;
    }
    $cat = $em->getRepository(Category::class)->findOneBy(['name' => $soc->getCategory()]) ?? $fallbackCat;
    $slug = $cat->getSlug();
    $sampleImg = is_file(dirname(__DIR__) . "/public/static/images/samples/{$slug}.jpg")
        ? "/static/images/samples/{$slug}.jpg"
        : '/static/images/default_event.png';
    for ($eIdx = $have; $eIdx < 6; $eIdx++) {
        [$tplTitle, $tplDesc, $mode, $price, $cap, $dayOffset] = $eventTemplates[$eIdx % 6];
        $venue = $mode === 'online' ? null : $venues[($sIdx + $eIdx) % count($venues)];
        $actualCap = $venue !== null ? min($cap, $venue->getCapacity()) : $cap;
        $start = (new DateTimeImmutable('2026-12-18 10:00:00'))
            ->modify('+' . ($dayOffset + ($sIdx % 14)) . ' days')
            ->setTime(9 + (($eIdx * 2 + $sIdx) % 9), 0);
        $ev = new Event(
            $soc,
            $venue,
            $cat,
            $soc->getOwner(),
            "{$soc->getName()}: {$tplTitle}",
            "{$tplDesc} Hosted by {$soc->getName()}.",
            $mode,
            'public',
            $start,
            $start->modify('+2 hours'),
            $actualCap,
            $price,
            '0.00'
        );
        $ev->setStatus('published');
        $ev->setCoverUrl($sampleImg);
        $em->persist($ev);
        $createdEvents++;
    }
}
$em->flush();

// Assign distinct cover photos across all societies & events (preserving custom /static/uploads/ covers)
$sampleBase = dirname(__DIR__) . '/public/static/images/samples';
$photoPool = [];
foreach (glob($sampleBase . '/*.jpg') ?: [] as $f) {
    $photoPool[] = '/static/images/samples/' . basename($f);
}
foreach (glob($sampleBase . '/pool/*.jpg') ?: [] as $f) {
    $photoPool[] = '/static/images/samples/pool/' . basename($f);
}
sort($photoPool);
$poolCount = count($photoPool);

if ($poolCount > 0) {
    $socImgMap = [];
    foreach ($allApproved as $sIdx => $soc) {
        $cur = (string) ($soc->getCoverUrl() ?? '');
        if ($cur === '' || str_starts_with($cur, '/static/images/')) {
            $chosen = $photoPool[$sIdx % $poolCount];
            $soc->setCoverUrl($chosen);
            $socImgMap[(int) $soc->getId()] = $chosen;
        }
    }
    $allPubEvents = $evRepo->findBy(['status' => 'published'], ['id' => 'ASC']);
    foreach ($allPubEvents as $eIdx => $ev) {
        $cur = (string) ($ev->getCoverUrl() ?? '');
        if ($cur === '' || str_starts_with($cur, '/static/images/')) {
            $pickIdx = (($eIdx * 7) + 19) % $poolCount;
            $chosen = $photoPool[$pickIdx];
            if (($socImgMap[(int) $ev->getSociety()->getId()] ?? '') === $chosen) {
                $chosen = $photoPool[($pickIdx + 1) % $poolCount];
            }
            $ev->setCoverUrl($chosen);
        }
    }
    $em->flush();
}

echo "Catalog seed complete: +{$createdSocieties} societies, +{$createdEvents} events (pool={$poolCount} unique images).\n";
