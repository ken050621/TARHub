<?php
/**
 * SessionIdentityProvider
 *
 * Default Module 1 session integration adapter. Reads an authenticated identity
 * placed into PHP session (either `$_SESSION['tarhub_auth']` or top-level
 * Module 1 keys `user_id` + `role`) and returns null when unauthenticated.
 * Never fabricates or auto-logs-in a default privileged user.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use Core\SessionManager;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class SessionIdentityProvider implements IdentityProviderInterface
{
    /** @var array<string, mixed>|null */
    private ?array $injectedSession = null;

    /**
     * @param array<string, mixed>|null $sessionStore Optional session array for CLI tests.
     */
    public function __construct(?array &$sessionStore = null)
    {
        if ($sessionStore !== null) {
            $this->injectedSession = &$sessionStore;
        }
    }

    public function getCurrentUser(): ?AuthenticatedUser
    {
        $session = $this->readSession();
        if ($session === null) {
            return null;
        }

        // Support structured array `tarhub_auth` or direct Module 1 keys
        $payload = isset($session['tarhub_auth']) && is_array($session['tarhub_auth'])
            ? $session['tarhub_auth']
            : $session;

        $userId = isset($payload['user_id']) ? (int) $payload['user_id'] : 0;
        $role = isset($payload['role'])
            ? (string) $payload['role']
            : (isset($payload['user_role']) ? (string) $payload['user_role'] : '');

        if ($userId <= 0 || $role === '') {
            return null;
        }

        $displayName = (string) ($payload['display_name'] ?? $payload['full_name'] ?? '');
        $societyId = isset($payload['society_id']) ? (int) $payload['society_id'] : null;

        try {
            return new AuthenticatedUser($userId, $role, $displayName, $societyId);
        } catch (InvalidArgumentException) {
            return null;
        }
    }

    public function requireAuthenticatedUser(): AuthenticatedUser
    {
        $user = $this->getCurrentUser();
        if ($user === null) {
            throw new AuthenticationException('Authentication is required to access financial resources.');
        }

        return $user;
    }

    /**
     * @return array<string, mixed>|null
     */
    private function readSession(): ?array
    {
        if ($this->injectedSession !== null) {
            return $this->injectedSession;
        }

        SessionManager::start();
        return isset($_SESSION) && is_array($_SESSION) ? $_SESSION : [];
    }
}
