<?php

declare(strict_types=1);

/**
 * Unified 1.75px-stroke SVG icon system (Impeccable Craft Floor: zero emoji/Unicode icons).
 */
if (!function_exists('tarhub_icon')) {
    function tarhub_icon(string $name, string $class = 'icon'): string
    {
        $paths = [
            'search'      => '<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>',
            'map-pin'     => '<path d="M20 10c0 6-8 12-8 12s-8-6-8-12a8 8 0 0 1 16 0Z"/><circle cx="12" cy="10" r="3"/>',
            'calendar'    => '<rect width="18" height="18" x="3" y="4" rx="2"/><path d="M16 2v4M8 2v4M3 10h18"/>',
            'users'       => '<path d="M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2"/><circle cx="9" cy="7" r="4"/><path d="M22 21v-2a4 4 0 0 0-3-3.87M16 3.13a4 4 0 0 1 0 7.75"/>',
            'photo'       => '<rect x="3" y="4" width="18" height="16" rx="3"/><circle cx="8" cy="9" r="1.5"/><path d="m4 17 5-5 3 3 3-4 5 6"/>',
            'chat'        => '<path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>',
            'bell'        => '<path d="M6 8a6 6 0 0 1 12 0c0 7 3 9 3 9H3s3-2 3-9"/><path d="M10.3 21a1.94 1.94 0 0 0 3.4 0"/>',
            'ticket'      => '<path d="M2 9a3 3 0 0 1 0 6v2a2 2 0 0 0 2 2h16a2 2 0 0 0 2-2v-2a3 3 0 0 1 0-6V7a2 2 0 0 0-2-2H4a2 2 0 0 0-2 2Z"/>',
            'plus'        => '<path d="M5 12h14M12 5v14"/>',
            'shield'      => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
            'lock'        => '<rect width="18" height="11" x="3" y="11" rx="2"/><path d="M7 11V7a5 5 0 0 1 10 0v4"/>',
            'coins'       => '<circle cx="8" cy="8" r="6"/><path d="M18.09 10.37A6 6 0 1 1 10.34 18M7 6h1v4"/>',
            'arrow-right' => '<path d="M5 12h14M12 5l7 7-7 7"/>',
            'heart'       => '<path d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>',
            'check'       => '<path d="M20 6 9 17l-5-5"/>',
            'close'       => '<path d="m6 6 12 12M18 6 6 18"/>',
            'info'        => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5m0-8h.01"/>',
            'error'       => '<circle cx="12" cy="12" r="9"/><path d="M12 7.5v5m0 3.5h.01"/>',
            'warning'     => '<path d="M10.3 4.8 2.8 18a2 2 0 0 0 1.7 3h15a2 2 0 0 0 1.7-3L13.7 4.8a2 2 0 0 0-3.4 0Z"/><path d="M12 9v4m0 4h.01"/>',
            'download'    => '<path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3"/>',
            'chevron'     => '<path d="m6 9 6 6 6-6"/>',
            'logout'      => '<path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4M16 17l5-5-5-5M21 12H9"/>',
            'user'        => '<path d="M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2"/><circle cx="12" cy="7" r="4"/>',
            'send'        => '<path d="m22 2-7 20-4-9-9-4Z"/><path d="M22 2 11 13"/>',
            'building'    => '<rect width="16" height="20" x="4" y="2" rx="2"/><path d="M9 22v-4h6v4M8 6h.01M16 6h.01M12 6h.01M12 10h.01M12 14h.01M16 10h.01M16 14h.01M8 10h.01M8 14h.01"/>',
        ];
        $body = $paths[$name] ?? $paths['calendar'];
        return '<svg class="' . htmlspecialchars($class, ENT_QUOTES) . '" viewBox="0 0 24 24" aria-hidden="true">' . $body . '</svg>';
    }
}

if (!function_exists('tarhub_logo')) {
    function tarhub_logo(bool $onDark = false, int $size = 34): string
    {
        $hubColor = $onDark ? '#ffffff' : 'var(--ink)';
        return '<span style="display:inline-flex;align-items:center;gap:8px;line-height:1;">'
            . '<img src="/static/images/tarhub-mark.svg?v=3" alt="" width="' . $size . '" height="' . $size . '" style="display:block;flex-shrink:0;">'
            . '<span style="display:inline-flex;align-items:center;font-family:var(--font-display);font-weight:800;font-size:1.35rem;line-height:1;letter-spacing:-0.03em;padding-top:2px;">'
            . '<span style="color:var(--brand-primary);">TAR</span><span style="color:' . $hubColor . ';">Hub</span>'
            . '</span>'
            . '</span>';
    }
}

if (!function_exists('tarhub_event_cover')) {
    function tarhub_event_cover(string $category, string $mode = 'on-campus'): string
    {
        if (strtolower($mode) === 'online') {
            return '/static/images/event_career.jpg';
        }
        return match (strtolower($category)) {
            'music', 'cultural' => '/static/images/event_acoustic.jpg',
            'career', 'design'  => '/static/images/event_career.jpg',
            default             => '/static/images/event_hackathon.jpg',
        };
    }
}
