<?php

declare(strict_types=1);

namespace App\Security;

use App\Exception\WebException;

/**
 * Module 3 Mitigation: Synchronizer Anti-CSRF Token guard.
 */
final class CsrfGuard
{
    public static function token(): string
    {
        SessionManager::start();
        if (empty($_SESSION['_csrf_token']) || !is_string($_SESSION['_csrf_token'])) {
            $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
        }

        return $_SESSION['_csrf_token'];
    }

    public static function rotate(): void
    {
        SessionManager::start();
        $_SESSION['_csrf_token'] = bin2hex(random_bytes(32));
    }

    public static function verify(string $submitted): void
    {
        $expected = self::token();
        if ($submitted === '' || !hash_equals($expected, $submitted)) {
            throw WebException::forbidden('Invalid or expired CSRF token. Please refresh and try again.');
        }
    }
}
