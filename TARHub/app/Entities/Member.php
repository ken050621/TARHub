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
 * Description of Member
 *
 * @author Loh Sin Yung
 */
if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class Member extends BaseEntity {

    public const ROLE_ORDINARY = 'ordinary_member';
    public const ROLE_PRESIDENT = 'president';
    public const ROLE_VICE_PRESIDENT = 'vice_president';
    public const ROLE_SECRETARY = 'secretary';
    public const ROLE_TREASURER = 'treasurer';
    public const ROLE_COMMITTEE = 'committee';
    public const STATUS_PENDING = 'PENDING';
    public const STATUS_ACTIVE = 'ACTIVE';
    public const STATUS_REJECTED = 'REJECTED';

    private ?User $user = null;
    private ?Society $society = null;
    private string $committeeRole = self::ROLE_ORDINARY;
    private string $status = self::STATUS_PENDING;
    private ?string $joinedAt = null;

    public function getUser(): ?User {
        return $this->user;
    }

    public function setUser(?User $user): void {
        $this->user = $user;
    }

    public function getSociety(): ?Society {
        return $this->society;
    }

    public function setSociety(?Society $society): void {
        $this->society = $society;
    }

    public function getCommitteeRole(): string {
        return $this->committeeRole;
    }

    public function setCommitteeRole(string $committeeRole): void {
        $allowed = [
            self::ROLE_ORDINARY,
            self::ROLE_PRESIDENT,
            self::ROLE_VICE_PRESIDENT,
            self::ROLE_SECRETARY,
            self::ROLE_TREASURER,
            self::ROLE_COMMITTEE,
        ];
        if (!in_array($committeeRole, $allowed, true)) {
            throw new InvalidArgumentException('Invalid committee role: ' . $committeeRole);
        }
        $this->committeeRole = $committeeRole;
    }

    public function getStatus(): string {
        return $this->status;
    }

    public function setStatus(string $status): void {
        $allowed = [self::STATUS_PENDING, self::STATUS_ACTIVE, self::STATUS_REJECTED];
        if (!in_array($status, $allowed, true)) {
            throw new InvalidArgumentException('Invalid membership status: ' . $status);
        }
        $this->status = $status;
    }

    public function getJoinedAt(): ?string {
        return $this->joinedAt;
    }

    public function setJoinedAt(?string $joinedAt): void {
        $this->joinedAt = $joinedAt;
    }

    public function isExecutiveCommittee(): bool {
        return $this->status === self::STATUS_ACTIVE && in_array($this->committeeRole, [
                    self::ROLE_PRESIDENT,
                    self::ROLE_VICE_PRESIDENT,
                    self::ROLE_SECRETARY,
                    self::ROLE_TREASURER,
                    self::ROLE_COMMITTEE,
                        ], true);
    }
}
