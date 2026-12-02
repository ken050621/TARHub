<?php
/**
 * SessionManager
 *
 * Centralizes hardened PHP session startup (HttpOnly, SameSite=Lax, strict mode,
 * cookie-only session IDs, Conditional Secure flag) and ID regeneration helpers.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class SessionManager
{
    public static function isHttpsRequest(): bool
    {
        $https = strtolower((string) ($_SERVER['HTTPS'] ?? ''));
        if ($https !== '' && $https !== 'off') {
            return true;
        }
        return (int) ($_SERVER['SERVER_PORT'] ?? 0) === 443;
    }

    /**
     * Return canonical hardened cookie and ini policy parameters.
     *
     * @return array{
     *     lifetime: int,
     *     path: string,
     *     httponly: bool,
     *     secure: bool,
     *     samesite: string,
     *     use_strict_mode: string,
     *     use_only_cookies: string,
     *     cookie_httponly: string
     * }
     */
    public static function getCookiePolicy(?bool $forceHttps = null): array
    {
        $secure = $forceHttps ?? self::isHttpsRequest();

        return [
            'lifetime'         => 0,
            'path'             => '/',
            'httponly'         => true,
            'secure'           => $secure,
            'samesite'         => 'Lax',
            'use_strict_mode'  => '1',
            'use_only_cookies' => '1',
            'cookie_httponly'  => '1',
        ];
    }

    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        // In CLI unit tests where console output already started, avoid PHP header warnings
        // while keeping strict cookie hardening active for all real HTTP web requests.
        if (PHP_SAPI === 'cli' && headers_sent()) {
            if (!isset($_SESSION) || !is_array($_SESSION)) {
                $_SESSION = [];
            }
            return;
        }

        $policy = self::getCookiePolicy();
        ini_set('session.use_strict_mode', $policy['use_strict_mode']);
        ini_set('session.use_only_cookies', $policy['use_only_cookies']);
        ini_set('session.cookie_httponly', $policy['cookie_httponly']);

        session_set_cookie_params([
            'lifetime' => $policy['lifetime'],
            'path'     => $policy['path'],
            'httponly' => $policy['httponly'],
            'secure'   => $policy['secure'],
            'samesite' => $policy['samesite'],
        ]);

        session_start();
    }

    public static function regenerateId(bool $deleteOldSession = true): void
    {
        self::start();
        session_regenerate_id($deleteOldSession);
    }
}
