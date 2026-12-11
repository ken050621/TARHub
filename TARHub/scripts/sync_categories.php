<?php

declare(strict_types=1);

/**
 * Idempotently syncs all 20 Meetup-style topic categories into the database.
 */
$container = require dirname(__DIR__) . '/config/bootstrap.php';
$em = $container['em'];
$repo = $em->getRepository(\App\Entity\Discovery\Category::class);

$meetupCats = [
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

$added = 0;
foreach ($meetupCats as [$name, $slug]) {
    if ($repo->findOneBy(['slug' => $slug]) === null && $repo->findOneBy(['name' => $name]) === null) {
        $em->persist(new \App\Entity\Discovery\Category($name, $slug));
        $added++;
    }
}
$em->flush();

echo "Added {$added} Meetup categories. Total categories: " . count($repo->findAll()) . PHP_EOL;
