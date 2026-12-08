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
 * Description of Society
 *
 * @author Loh Sin Yung
 */
class Society extends BaseEntity {

    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_RENEWAL_PENDING = 'RENEWAL_PENDING';
    public const STATUS_SUSPENDED = 'SUSPENDED';

    private string $societyCode = '';
    private string $societyName = '';
    private string $description = '';
    private string $category = 'General';
    private string $status = self::STATUS_PENDING;
    private string $academicYear = '2026/2027';
    private ?SocietyAccount $societyAccount = null;

    /** @var array<int, Member>|null */
    private ?array $members = null;

    public function getSocietyCode(): string {
        return $this->societyCode;
    }

    public function setSocietyCode(string $societyCode): void {
        $clean = strtoupper(trim($societyCode));
        if ($clean === '') {
            throw new InvalidArgumentException('Society code is required.');
        }
        $this->societyCode = $clean;
    }

    public function getSocietyName(): string {
        return $this->societyName;
    }

    public function setSocietyName(string $societyName): void {
        $clean = trim($societyName);
        if ($clean === '') {
            throw new InvalidArgumentException('Society name is required.');
        }
        $this->societyName = $clean;
    }

    public function getDescription(): string {
        return $this->description;
    }

    public function setDescription(string $description): void {
        $this->description = trim($description);
    }

    public function getCategory(): string {
        return $this->category;
    }

    public function setCategory(string $category): void {
        $this->category = trim($category) !== '' ? trim($category) : 'General';
    }

    public function getStatus(): string {
        return $this->status;
    }

    public function setStatus(string $status): void {
        $allowed = [
            self::STATUS_PENDING,
            self::STATUS_ACTIVE,
            self::STATUS_RENEWAL_PENDING,
            self::STATUS_SUSPENDED,
        ];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid society status: ' . $status);
        }
        $this->status = $status;
    }

    public function getAcademicYear(): string {
        return $this->academicYear;
    }

    public function setAcademicYear(string $academicYear): void {
        $this->academicYear = trim($academicYear);
    }

    public function getSocietyAccount(): ?SocietyAccount {
        return $this->societyAccount;
    }

    public function setSocietyAccount(?SocietyAccount $societyAccount): void {
        $this->societyAccount = $societyAccount;
    }

    /** @return array<int, Member>|null */
    public function getMembers(): ?array {
        return $this->members;
    }

    /** @param array<int, Member> $members */
    public function setMembers(array $members): void {
        $this->members = $members;
    }
}
