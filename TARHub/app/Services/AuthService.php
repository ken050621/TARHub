<?php

/**
 * Authentication & Session Binding Service (Module 1)
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Services;

use App\Entities\User;
use App\Mappers\MemberMapper;
use App\Mappers\UserMapper;
use Core\Database;
use Core\SessionManager;
use InvalidArgumentException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class AuthService {

    private UserMapper $userMapper;
    private MemberMapper $memberMapper;

    public function __construct(Database $db) {
        $this->userMapper = new UserMapper($db);
        $this->memberMapper = new MemberMapper($db);
    }

    public function register(string $studentStaffId, string $fullName, string $email, string $password): User {
        if (strlen($password) < 8) {
            throw new InvalidArgumentException('Password must be at least 8 characters long.');
        }
        if ($this->userMapper->findByEmail($email) !== null) {
            throw new RuntimeException('Email address is already registered.');
        }
        if ($this->userMapper->findByStudentStaffId($studentStaffId) !== null) {
            throw new RuntimeException('Student/Staff ID is already registered.');
        }

        $user = new User();
        $user->setStudentStaffId($studentStaffId);
        $user->setFullName($fullName);
        $user->setEmail($email);
        $user->setPasswordHash(password_hash($password, PASSWORD_DEFAULT));
        $user->setAccountType(User::TYPE_STUDENT);

        // insert() returns int ID and populates $user->setId($newId)
        $this->userMapper->insert($user);
        return $user;
    }

    public function authenticate(string $email, string $password, ?int $preferredSocietyId = null): User {
        $user = $this->userMapper->findByEmail($email);
        if ($user === null || !password_verify($password, $user->getPasswordHash())) {
            throw new RuntimeException('Invalid email or password.');
        }

        SessionManager::start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }

        $memberships = $this->memberMapper->findActiveMembershipsByUser((int) $user->getId());
        $activeMembership = null;

        foreach ($memberships as $m) {
            if ($preferredSocietyId !== null && $m->getSociety()?->getId() === $preferredSocietyId) {
                $activeMembership = $m;
                break;
            }
            if ($activeMembership === null) {
                $activeMembership = $m;
            }
        }

        // Resolve role & society scope compatible with Module 5 Security
        $effectiveRole = $user->getAccountType();
        $module1SocietyId = 0;
        $treasurySocietyId = 1; // Default linked society_account_id for Module 5 compatibility

        if ($activeMembership !== null) {
            $effectiveRole = $activeMembership->getCommitteeRole();
            $module1SocietyId = (int) ($activeMembership->getSociety()?->getId() ?? 0);
            $linkedAccountId = $activeMembership->getSociety()?->getSocietyAccount()?->getId();
            $treasurySocietyId = ($linkedAccountId !== null && $linkedAccountId > 0) ? $linkedAccountId : $module1SocietyId;
        }

        $_SESSION['tarhub_auth'] = [
            'user_id' => (int) $user->getId(),
            'student_id' => $user->getStudentStaffId(),
            'name' => $user->getFullName(),
            'email' => $user->getEmail(),
            'account_type' => $user->getAccountType(),
            'role' => $effectiveRole,
            'society_id' => $treasurySocietyId,
            'module1_society_id' => $module1SocietyId,
        ];

        return $user;
    }

    public function switchActiveSociety(int $userId, int $societyId): void {
        $membership = $this->memberMapper->findByUserAndSociety($userId, $societyId);
        if ($membership === null || $membership->getStatus() !== 'ACTIVE') {
            throw new RuntimeException('You are not an active member of the selected society.');
        }

        SessionManager::start();
        if (!empty($_SESSION['tarhub_auth'])) {
            $linkedAccountId = $membership->getSociety()?->getSocietyAccount()?->getId();
            $_SESSION['tarhub_auth']['role'] = $membership->getCommitteeRole();
            $_SESSION['tarhub_auth']['module1_society_id'] = $societyId;
            $_SESSION['tarhub_auth']['society_id'] = ($linkedAccountId !== null && $linkedAccountId > 0) ? $linkedAccountId : $societyId;
        }
    }

    public function logout(): void {
        SessionManager::start();
        $_SESSION = [];
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_destroy();
        }
    }
}
