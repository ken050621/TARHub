<?php

declare(strict_types=1);

namespace App\Service\Discovery;

final class DirectoryCategory
{
    private const TOPICS = [
        'academic & computing' => 'technology',
        'arts & culture' => 'art & culture',
        'business & entrepreneurship' => 'career & business',
        'community service' => 'community & environment',
        'esports & gaming' => 'games',
        'music & performing arts' => 'music',
        'science & engineering' => 'science & education',
        'sports & recreation' => 'sports & fitness',
        'cultural & language' => 'identity & language',
        'special interest' => 'hobbies & passions',
        'career' => 'career & business',
        'cultural' => 'art & culture',
        'design' => 'art & culture',
        'sports' => 'sports & fitness',
    ];

    public static function matches(string $selected, string $stored): bool
    {
        $selected = strtolower(trim($selected));
        $stored = strtolower(trim($stored));
        return (self::TOPICS[$selected] ?? $selected) === (self::TOPICS[$stored] ?? $stored);
    }
}
