<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Module 2 Mitigation: Strict Content Security Policy & security headers against XSS.
 */
final class CspHeaders
{
    public static function send(): void
    {
        if (headers_sent()) {
            return;
        }

        header("Content-Security-Policy: default-src 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src 'self' https://fonts.gstatic.com; script-src 'self' 'unsafe-inline'; frame-ancestors 'none'; base-uri 'self'; form-action 'self'");
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
