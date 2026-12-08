<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */
declare(strict_types=1);

namespace app\Patterns\SocietyState;

/**
 * Description of SocietyStateContext
 *
 * @author Loh Sin Yung
 */
use App\Entities\Society;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SocietyStateContext {

    private Society $society;
    private SocietyStateInterface $state;

    public function __construct(Society $society) {
        $this->society = $society;
        $this->state = self::resolveState($society->getStatus());
    }

    public static function resolveState(string $status): SocietyStateInterface {
        return match ($status) {
            Society::STATUS_ACTIVE => new ActiveState(),
            Society::STATUS_RENEWAL_PENDING => new RenewalPendingState(),
            Society::STATUS_SUSPENDED => new SuspendedState(),
            default => new PendingState(),
        };
    }

    public function approve(): void {
        $this->state->approve($this->society);
        $this->state = self::resolveState($this->society->getStatus());
    }

    public function requestRenewal(string $nextAcademicYear): void {
        $this->state->requestRenewal($this->society, $nextAcademicYear);
        $this->state = self::resolveState($this->society->getStatus());
    }

    public function suspend(): void {
        $this->state->suspend($this->society);
        $this->state = self::resolveState($this->society->getStatus());
    }

    public function canManageCommitteeAndMembers(): bool {
        return $this->state->canManageCommitteeAndMembers();
    }
}
