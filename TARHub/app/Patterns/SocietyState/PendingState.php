<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */
declare(strict_types=1);

namespace app\Patterns\SocietyState;

/**
 * Description of PendingState
 *
 * @author Loh Sin Yung
 */
use App\Entities\Society;
use DomainException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class PendingState implements SocietyStateInterface {

    #[\Override]
    public function getStatusCode(): string {
        return Society::STATUS_PENDING;
    }

    #[\Override]
    public function approve(Society $society): void {
        $society->setStatus(Society::STATUS_ACTIVE);
    }

    #[\Override]
    public function requestRenewal(Society $society, string $nextAcademicYear): void {
        throw new DomainException('Cannot renew a society that has not yet been approved.');
    }

    #[\Override]
    public function suspend(Society $society): void {
        $society->setStatus(Society::STATUS_SUSPENDED);
    }

    #[\Override]
    public function canManageCommitteeAndMembers(): bool {
        return false;
    }
}
