<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Module 2 Mitigation: Strict Content Security Policy (per-request cryptographic nonce)
 * and security headers to prevent Stored & Reflected XSS execution.
 */
final class CspHeaders
{
    private static string $nonce = '';

    /**
     * Returns the cryptographically random 128-bit CSP nonce for the current HTTP request.
     */
    public static function nonce(): string
    {
        if (self::$nonce === '') {
            self::$nonce = base64_encode(random_bytes(16));
        }

        return self::$nonce;
    }

    public static function send(bool $isLocal = false): void
    {
        if (headers_sent()) {
            return;
        }

        $nonce = self::nonce();
        $formAction = $isLocal ? "'self' http:" : "'self'";
        header(
            "Content-Security-Policy: default-src 'self'; "
            . "img-src 'self' data: blob:; "
            . "style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; "
            . "font-src 'self' https://fonts.gstatic.com; "
            . "script-src 'self' 'nonce-{$nonce}'; "
            . "object-src 'none'; "
            . "frame-ancestors 'none'; "
            . "base-uri 'self'; "
            . "form-action {$formAction}"
        );
        header('X-Content-Type-Options: nosniff');
        header('X-Frame-Options: DENY');
        header('Referrer-Policy: strict-origin-when-cross-origin');
    }
}
