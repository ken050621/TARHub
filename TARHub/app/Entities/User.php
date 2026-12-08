<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

declare(strict_types=1);

namespace app\Entities;

use Core\BaseEntity;
use InvalidArgumentException;

/**
 * Description of User
 *
 * @author Loh Sin Yung
 */
if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class User extends BaseEntity {

    public const TYPE_STUDENT = 'student';
    public const TYPE_DSA_OFFICER = 'dsa_officer';
    public const TYPE_FACILITY_ADMIN = 'facility_admin';
    public const TYPE_FINANCE_STAFF = 'finance_staff';

    private string $studentStaffId = '';
    private string $fullName = '';
    private string $email = '';
    private string $passwordHash = '';
    private string $accountType = self::TYPE_STUDENT;

    /** @var array<int, Member>|null */
    private ?array $memberships = null;

    public function getStudentStaffId(): string {
        return $this->studentStaffId;
    }

    public function setStudentStaffId(string $studentStaffId): void {
        $clean = strtoupper(trim($studentStaffId));
        if ($clean === '') {
            throw new InvalidArgumentException('Student/Staff ID cannot be empty.');
        }
        $this->studentStaffId = $clean;
    }

    public function getFullName(): string {
        return $this->fullName;
    }

    public function setFullName(string $fullName): void {
        $clean = trim($fullName);
        if ($clean === '') {
            throw new InvalidArgumentException('Full name cannot be empty.');
        }
        $this->fullName = $clean;
    }

    public function getEmail(): string {
        return $this->email;
    }

    public function setEmail(string $email): void {
        $clean = strtolower(trim($email));
        if (!filter_var($clean, FILTER_VALIDATE_EMAIL)) {
            throw new InvalidArgumentException('Invalid email format.');
        }
        $this->email = $clean;
    }

    public function getPasswordHash(): string {
        return $this->passwordHash;
    }

    public function setPasswordHash(string $passwordHash): void {
        $this->passwordHash = $passwordHash;
    }

    public function getAccountType(): string {
        return $this->accountType;
    }

    public function setAccountType(string $accountType): void {
        $allowed = [
            self::TYPE_STUDENT,
            self::TYPE_DSA_OFFICER,
            self::TYPE_FACILITY_ADMIN,
            self::TYPE_FINANCE_STAFF,
        ];
        if (!in_array($accountType, $allowed, true)) {
            throw new InvalidArgumentException('Invalid account type.');
        }
        $this->accountType = $accountType;
    }

    /** @return array<int, Member>|null */
    public function getMemberships(): ?array {
        return $this->memberships;
    }

    /** @param array<int, Member> $memberships */
    public function setMemberships(array $memberships): void {
        $this->memberships = $memberships;
    }
}
