<?php

declare(strict_types=1);

namespace App\Security;

final class SessionManager
{
    public static function start(): void
    {
        if (session_status() === PHP_SESSION_ACTIVE) {
            return;
        }

        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
        ]);
        session_start();
    }

    /**
     * @param array{id: int, name: string, email: string, student_id: string, account_role: string} $user
     */
    public static function login(array $user): void
    {
        self::start();
        session_regenerate_id(true);
        $_SESSION['tarhub_user'] = $user;
        CsrfGuard::rotate();
    }

    public static function updateUserName(string $name): void
    {
        self::start();
        if (isset($_SESSION['tarhub_user']) && is_array($_SESSION['tarhub_user'])) {
            $_SESSION['tarhub_user']['name'] = $name;
        }
    }

    public static function logout(): void
    {
        self::start();
        $_SESSION = [];
        session_regenerate_id(true);
    }

    /**
     * @return array{id: int, name: string, email: string, student_id: string, account_role: string}|null
     */
    public static function user(): ?array
    {
        self::start();
        $user = $_SESSION['tarhub_user'] ?? null;
        return is_array($user) ? $user : null;
    }

    public static function flash(string $type, string $message): void
    {
        self::start();
        $_SESSION['tarhub_flashes'][] = ['type' => $type, 'message' => $message];
    }

    /**
     * @return list<array{type: string, message: string}>
     */
    public static function consumeFlashes(): array
    {
        self::start();
        $flashes = $_SESSION['tarhub_flashes'] ?? [];
        unset($_SESSION['tarhub_flashes']);
        return is_array($flashes) ? $flashes : [];
    }
}
