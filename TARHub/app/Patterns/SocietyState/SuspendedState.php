<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */
declare(strict_types=1);

namespace app\Patterns\SocietyState;

/**
 * Description of SuspendedState
 *
 * @author Loh Sin Yung
 */
use App\Entities\Society;
use DomainException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SuspendedState implements SocietyStateInterface {

    public function getStatusCode(): string {
        return Society::STATUS_SUSPENDED;
    }

    public function approve(Society $society): void {
        $society->setStatus(Society::STATUS_ACTIVE);
    }

    public function requestRenewal(Society $society, string $nextAcademicYear): void {
        throw new DomainException('Suspended societies must be reinstated by DSA before renewal.');
    }

    public function suspend(Society $society): void {
        throw new DomainException('Society is already suspended.');
    }

    public function canManageCommitteeAndMembers(): bool {
        return false;
    }
}
