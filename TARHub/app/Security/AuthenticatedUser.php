<?php
/**
 * AuthenticatedUser
 *
 * Immutable identity representation supplied by Module 1 (via IdentityProviderInterface).
 * Encapsulates external user ID, TARHub society role, and optional society scope
 * without inventing local user accounts or password tables inside Module 5.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class AuthenticatedUser
{
    public const ROLE_TREASURER = 'treasurer';
    public const ROLE_PRESIDENT = 'president';
    public const ROLE_STAFF_ADVISOR = 'staff_advisor';
    public const ROLE_COMMITTEE = 'committee';
    public const ROLE_MEMBER = 'member';
    public const ROLE_STUDENT = 'student';
    public const ROLE_FINANCE_OFFICER = 'finance_officer';
    public const ROLE_STUDENT_AFFAIRS = 'student_affairs';
    public const ROLE_HEP_OFFICER = 'hep_officer';

    public const VALID_ROLES = [
        self::ROLE_TREASURER,
        self::ROLE_PRESIDENT,
        self::ROLE_STAFF_ADVISOR,
        self::ROLE_COMMITTEE,
        self::ROLE_MEMBER,
        self::ROLE_STUDENT,
        self::ROLE_FINANCE_OFFICER,
        self::ROLE_STUDENT_AFFAIRS,
        self::ROLE_HEP_OFFICER,
    ];

    public const FINANCE_OVERSIGHT_ROLES = [
        self::ROLE_TREASURER,
        self::ROLE_PRESIDENT,
        self::ROLE_STAFF_ADVISOR,
    ];

    private int $userId;
    private string $role;
    private string $displayName;
    private ?int $societyId;

    public function __construct(int $userId, string $role, string $displayName = '', ?int $societyId = null)
    {
        if ($userId <= 0) {
            throw new InvalidArgumentException('Authenticated user ID must be a positive integer.');
        }

        $normalizedRole = strtolower(trim($role));
        if (!in_array($normalizedRole, self::VALID_ROLES, true)) {
            throw new InvalidArgumentException('Unsupported TARHub user role: ' . $role);
        }

        $this->userId = $userId;
        $this->role = $normalizedRole;
        $this->displayName = trim($displayName) !== '' ? trim($displayName) : 'User #' . $userId;
        $this->societyId = $societyId !== null && $societyId > 0 ? $societyId : null;
    }

    public function getUserId(): int
    {
        return $this->userId;
    }

    public function getRole(): string
    {
        return $this->role;
    }

    public function getDisplayName(): string
    {
        return $this->displayName;
    }

    public function getSocietyId(): ?int
    {
        return $this->societyId;
    }

    public function hasRole(string ...$roles): bool
    {
        return in_array($this->role, $roles, true);
    }

    public function isTreasurer(): bool
    {
        return $this->role === self::ROLE_TREASURER;
    }

    public function isFinanceOversightOfficer(): bool
    {
        return in_array($this->role, self::FINANCE_OVERSIGHT_ROLES, true);
    }
}
