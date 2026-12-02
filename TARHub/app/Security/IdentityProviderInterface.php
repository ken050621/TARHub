<?php
/**
 * IdentityProviderInterface
 *
 * Integration contract between Module 5 (Society Finance) and Module 1
 * (Group Authentication & Society Membership).
 *
 * Because the group authentication layer in TARHub/app/Core is currently a
 * placeholder, Module 5 retrieves the current actor exclusively through this
 * interface instead of inventing local login tables or hardcoded default users.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

interface IdentityProviderInterface
{
    /**
     * Return the currently authenticated TARHub user, or null if not logged in.
     */
    public function getCurrentUser(): ?AuthenticatedUser;

    /**
     * Return the current authenticated user or throw AuthenticationException.
     */
    public function requireAuthenticatedUser(): AuthenticatedUser;
}
