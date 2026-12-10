<?php

declare(strict_types=1);

namespace App\Security;

use App\Exception\WebException;

/**
 * Module 1 Mitigation: Brute-force / credential stuffing login rate limiter.
 */
final class LoginRateLimiter
{
    private const MAX_ATTEMPTS = 5;
    private const WINDOW_SECONDS = 300;

    public static function assertAllowed(string $key): void
    {
        SessionManager::start();
        $bucket = self::prune($key);
        if (count($bucket) >= self::MAX_ATTEMPTS) {
            throw WebException::tooManyRequests('Too many failed login attempts. Please wait 5 minutes.');
        }
    }

    public static function recordFailure(string $key): void
    {
        SessionManager::start();
        $bucket = self::prune($key);
        $bucket[] = time();
        $_SESSION['tarhub_login_attempts'][$key] = $bucket;
    }

    public static function clear(string $key): void
    {
        SessionManager::start();
        unset($_SESSION['tarhub_login_attempts'][$key]);
    }

    /**
     * @return list<int>
     */
    private static function prune(string $key): array
    {
        $raw = $_SESSION['tarhub_login_attempts'][$key] ?? [];
        if (!is_array($raw)) {
            return [];
        }

        $cutoff = time() - self::WINDOW_SECONDS;
        return array_values(array_filter($raw, static fn (mixed $ts): bool => is_int($ts) && $ts >= $cutoff));
    }
}
