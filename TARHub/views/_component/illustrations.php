<?php

declare(strict_types=1);

/**
 * TARHub Hybrid Illustration System:
 * - Studio-grade AI-generated Meetup-style editorial spot illustrations (/static/images/illustrations/*.jpg)
 * - Crisp vector inline emblems for tiny 24px hero headline accents
 */
if (!function_exists('tarhub_inline_illust')) {
    function tarhub_inline_illust(string $name): string
    {
        return match ($name) {
            'people' => '<svg class="inline-illust" viewBox="0 0 36 36" aria-hidden="true">'
                . '<rect x="2" y="4" width="32" height="28" rx="10" fill="#EEF3FA"/>'
                . '<circle cx="14" cy="15" r="4.2" fill="#335C9E"/>'
                . '<path d="M7.5 26.5c0-3.6 2.9-6 6.5-6s6.5 2.4 6.5 6" fill="#335C9E"/>'
                . '<circle cx="24" cy="16" r="3.4" fill="#F64060"/>'
                . '<path d="M19.5 26.5c.3-2.9 2.3-4.8 4.8-4.8 2.6 0 4.5 1.9 4.7 4.8" fill="#F64060"/>'
                . '</svg>',
            'heart' => '<svg class="inline-illust" viewBox="0 0 36 36" aria-hidden="true">'
                . '<rect x="2" y="4" width="32" height="28" rx="10" fill="#FFF0F3"/>'
                . '<path d="M18 27.2l-1.3-1.2C11.6 21.4 8.5 18.6 8.5 15.1c0-2.8 2.2-5 5-5 1.6 0 3.2.8 4.5 2.1 1.3-1.3 2.9-2.1 4.5-2.1 2.8 0 5 2.2 5 5 0 3.5-3.1 6.3-8.2 10.9L18 27.2z" fill="#F64060"/>'
                . '<circle cx="26.5" cy="9.5" r="2" fill="#F59E0B"/>'
                . '</svg>',
            default => '<svg class="inline-illust" viewBox="0 0 28 28" aria-hidden="true">'
                . '<path d="M14 2l2.6 7.4L24 12l-7.4 2.6L14 22l-2.6-7.4L4 12l7.4-2.6L14 2z" fill="#F59E0B"/>'
                . '</svg>',
        };
    }
}

if (!function_exists('tarhub_category_illust')) {
    /** @return array{svg: string, accent: string} */
    function tarhub_category_illust(string $category): array
    {
        $accents = [
            'social activities'       => '#F59E0B',
            'hobbies & passions'      => '#06B6D4',
            'sports & fitness'        => '#F97316',
            'sports'                  => '#F97316',
            'travel & outdoor'        => '#10B981',
            'career & business'       => '#8B5CF6',
            'career'                  => '#8B5CF6',
            'technology'              => '#F59E0B',
            'community & environment' => '#F64060',
            'identity & language'     => '#10B981',
            'games'                   => '#06B6D4',
            'dancing'                 => '#8B5CF6',
            'support & coaching'      => '#F64060',
            'music'                   => '#F97316',
            'health & wellbeing'      => '#8B5CF6',
            'art & culture'           => '#10B981',
            'cultural'                => '#10B981',
            'design'                  => '#10B981',
            'science & education'     => '#06B6D4',
            'pets & animals'          => '#F97316',
            'religion & spirituality' => '#8B5CF6',
            'writing'                 => '#10B981',
            'parents & family'        => '#8B5CF6',
            'movements & politics'    => '#F64060',
        ];
        $key = strtolower(trim($category));
        $src = tarhub_category_icon($category);
        $accent = $accents[$key] ?? '#335C9E';
        return [
            'accent' => $accent,
            'svg'    => '<img class="illust-art illust-cat" src="' . $src . '" alt="" width="52" height="52" loading="lazy" decoding="async">',
        ];
    }
}

if (!function_exists('tarhub_step_illust')) {
    function tarhub_step_illust(string $step): string
    {
        $file = match ($step) {
            'discover' => 'step_discover.jpg',
            'people'   => 'step_people.jpg',
            default    => 'step_society.jpg',
        };
        return '<img class="illust-art illust-step" src="/static/images/illustrations/' . $file . '" alt="" width="68" height="68" loading="lazy" decoding="async">';
    }
}

if (!function_exists('tarhub_category_icon')) {
    function tarhub_category_icon(string $category): string
    {
        $slug = strtolower(trim((string) preg_replace('/[^a-zA-Z0-9]+/', '-', $category), '-'));
        if ($slug !== '') {
            $customDir = dirname(__DIR__, 2) . '/public/static/images/icons/custom';
            foreach (['png', 'jpg', 'webp'] as $ext) {
                $customFile = $customDir . '/' . $slug . '.' . $ext;
                if (is_file($customFile)) {
                    return '/static/images/icons/custom/' . $slug . '.' . $ext . '?v=' . filemtime($customFile);
                }
            }
        }

        $map = [
            'academic & computing'     => 'academic.svg',
            'arts & culture'           => 'art_culture.png',
            'business & entrepreneurship'=> 'career_business.png',
            'community service'        => 'community_environment.png',
            'esports & gaming'         => 'games.png',
            'music & performing arts'  => 'performance.svg',
            'science & engineering'    => 'science_education.png',
            'sports & recreation'      => 'sports_fitness.png',
            'cultural & language'      => 'identity_language.png',
            'special interest'         => 'hobbies_passions.png',
            'all_societies'            => 'new_groups.png',
            'all'                      => 'all_events.png',
            'new_groups'               => 'new_groups.png',
            'from_your_groups'         => 'from_your_groups.png',
            'social activities'        => 'social_activities.png',
            'hobbies & passions'       => 'hobbies_passions.png',
            'sports & fitness'         => 'sports_fitness.png',
            'sports'                   => 'sports_fitness.png',
            'travel & outdoor'         => 'travel_outdoor.png',
            'career & business'        => 'career_business.png',
            'career'                   => 'career_business.png',
            'technology'               => 'technology.png',
            'community & environment'  => 'community_environment.png',
            'identity & language'      => 'identity_language.png',
            'games'                    => 'games.png',
            'dancing'                  => 'dancing.png',
            'support & coaching'       => 'support_coaching.png',
            'music'                    => 'music.png',
            'health & wellbeing'       => 'health_wellbeing.png',
            'art & culture'            => 'art_culture.png',
            'cultural'                 => 'art_culture.png',
            'design'                   => 'art_culture.png',
            'science & education'      => 'science_education.png',
            'pets & animals'           => 'pets_animals.png',
            'religion & spirituality'  => 'religion_spirituality.png',
            'writing'                  => 'writing.png',
            'parents & family'         => 'parents_family.png',
            'movements & politics'     => 'movements_politics.png',
        ];
        $file = $map[strtolower(trim($category))] ?? 'all_events.png';
        return '/static/images/icons/' . $file;
    }
}

if (!function_exists('tarhub_empty_illust')) {
    function tarhub_empty_illust(): string
    {
        return '<img class="illust-art illust-empty" src="/static/images/illustrations/empty_quiet.jpg" alt="" width="120" height="120" loading="lazy" decoding="async" style="margin:0 auto;">';
    }
}
