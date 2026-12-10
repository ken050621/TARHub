<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Open Redirect Mitigation)
 */

namespace App\Security;

final class LocalRedirect
{
    /**
     * Allows only safe relative local paths; falls back to $fallback for external,
     * protocol-relative, backslash, CRLF, or percent-encoded slash/backslash payloads.
     */
    public static function sanitize(string $target, string $fallback = '/home'): string
    {
        $target = trim($target);
        if ($target === '' || $target === '/' || !str_starts_with($target, '/')) {
            return $fallback;
        }
        if (preg_match('/[\x00-\x1F\x7F\\\\]/', $target) === 1) {
            return $fallback;
        }

        $decoded = rawurldecode($target);
        if (str_starts_with($decoded, '//') || str_contains($decoded, '\\') || preg_match('#^/+/#', $decoded) === 1) {
            return $fallback;
        }

        $parts = parse_url($target);
        if ($parts === false || isset($parts['scheme']) || isset($parts['host']) || isset($parts['user']) || isset($parts['pass'])) {
            return $fallback;
        }

        $path = $parts['path'] ?? '';
        if ($path === '' || $path === '/' || !str_starts_with($path, '/') || str_starts_with($path, '//')) {
            return $fallback;
        }

        return $target;
    }
}
