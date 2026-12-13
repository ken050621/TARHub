<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Idempotent Seeder — Core Categories, Venues & Module 1)
 */

use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Venue;
use App\Security\Argon2Hasher;
use Doctrine\ORM\EntityManagerInterface;

/**
 * @return array{
 *   users: array<string, User>,
 *   categories: array<string, Category>,
 *   venues: array<string, Venue>,
 *   societies: array<string, Society>
 * }
 */
function seedCoreAndModule1(EntityManagerInterface $em): array
{
    $hash = Argon2Hasher::hash('password');

    // Fictional demo accounts (default password for all sample accounts: "password")
    $owner = seedFindOrCreateUser($em, 'Loh Sin Yung', 'owner@student.tarc.edu.my', '25WMR09850', $hash, 'user', ['Technology', 'Art & Culture']);

    $coOrg = seedFindOrCreateUser($em, 'Lee Kai Sheng', 'coorg@student.tarc.edu.my', '25WMR09834', $hash, 'user', ['Technology', 'Career & Business']);

    $student = seedFindOrCreateUser($em, 'Moo Tai Seng', 'student@student.tarc.edu.my', '25WMR09853', $hash, 'user', ['Technology', 'Music']);

    $newbie = seedFindOrCreateUser($em, 'Lee Jun Hong', 'newbie@student.tarc.edu.my', '25WMR09833', $hash, 'user', ['Sports & Fitness', 'Music']);

    $member2 = seedFindOrCreateUser($em, 'Mei Ling Tan', 'member2@student.tarc.edu.my', '25WMR09861', $hash, 'user', ['Technology', 'Music', 'Career & Business']);

    $admin = seedFindOrCreateUser($em, 'TAR UMT Admin', 'admin@tarc.edu.my', 'STF1001', $hash, 'admin');

    // Sync the 20 Meetup topic categories cleanly (compatible with sync_categories.php)
    $catDefs = [
        ['Social Activities', 'social-activities'],
        ['Hobbies & Passions', 'hobbies-passions'],
        ['Sports & Fitness', 'sports-fitness'],
        ['Travel & Outdoor', 'travel-outdoor'],
        ['Career & Business', 'career-business'],
        ['Technology', 'technology'],
        ['Community & Environment', 'community-environment'],
        ['Identity & Language', 'identity-language'],
        ['Games', 'games'],
        ['Dancing', 'dancing'],
        ['Support & Coaching', 'support-coaching'],
        ['Music', 'music'],
        ['Health & Wellbeing', 'health-wellbeing'],
        ['Art & Culture', 'art-culture'],
        ['Science & Education', 'science-education'],
        ['Pets & Animals', 'pets-animals'],
        ['Religion & Spirituality', 'religion-spirituality'],
        ['Writing', 'writing'],
        ['Parents & Family', 'parents-family'],
        ['Movements & Politics', 'movements-politics'],
    ];
    $cats = [];
    foreach ($catDefs as [$catName, $slug]) {
        $cats[$catName] = seedFindOrCreateCategory($em, $catName, $slug);
    }

    // Venues
    $venues = [
        'dtar' => seedFindOrCreateVenue($em, 'Dewan Tunku Abdul Rahman (DTAR)', 'Main Campus, Setapak', 600, 'TARUMT, Setapak, Kuala Lumpur'),
        'dk'   => seedFindOrCreateVenue($em, 'DK ABA Lecture Hall', 'Block B, Main Campus', 250, 'TARUMT, Setapak, Kuala Lumpur'),
        'lab'  => seedFindOrCreateVenue($em, 'FOCS Innovation Lab 302', 'Block K, FOCS', 60, 'TARUMT, Setapak, Kuala Lumpur'),
    ];

    $em->flush();

    // Module 1 Societies (2 approved + 1 awaiting admin approval)
    $csSoc = seedFindOrCreateSociety(
        $em,
        $owner,
        'TAR UMT Computer Science Society',
        'cs-society',
        'Building campus software, hackathons, and cloud workshops for TAR UMT students.',
        'Technology',
        'approved',
        $admin,
    );
    $musicSoc = seedFindOrCreateSociety(
        $em,
        $student,
        'TAR UMT Acoustic & Music Club',
        'music-club',
        'Weekly acoustic jam sessions, open mics, and live campus concerts.',
        'Music',
        'approved',
        $admin,
    );
    $pendingSoc = seedFindOrCreateSociety(
        $em,
        $newbie,
        'TAR UMT Drone & Robotics Club',
        'drone-robotics',
        'Student-led autonomous drone and robotics makerspace.',
        'Technology',
        'pending_approval',
        $admin,
    );

    $em->flush();

    // Module 1 Memberships across Owner, Co-Organizer, Active Member, Pending Applicant
    seedEnsureMembership($em, $owner, $csSoc, 'owner', 'active');
    seedEnsureMembership($em, $coOrg, $csSoc, 'co_organizer', 'active');
    seedEnsureMembership($em, $student, $csSoc, 'member', 'active');
    seedEnsureMembership($em, $member2, $csSoc, 'member', 'active');

    seedEnsureMembership($em, $student, $musicSoc, 'owner', 'active');
    seedEnsureMembership($em, $member2, $musicSoc, 'co_organizer', 'active');
    seedEnsureMembership($em, $coOrg, $musicSoc, 'member', 'active');
    seedEnsureMembership($em, $owner, $musicSoc, 'member', 'pending');

    seedEnsureMembership($em, $newbie, $pendingSoc, 'owner', 'active');

    $em->flush();

    return [
        'users' => [
            'owner'   => $owner,
            'coOrg'   => $coOrg,
            'student' => $student,
            'member2' => $member2,
            'newbie'  => $newbie,
            'admin'   => $admin,
        ],
        'categories' => $cats,
        'venues'     => $venues,
        'societies'  => [
            'cs'      => $csSoc,
            'music'   => $musicSoc,
            'pending' => $pendingSoc,
        ],
    ];
}
