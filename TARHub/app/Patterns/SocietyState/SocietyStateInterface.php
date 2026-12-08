<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPInterface.php to edit this template
 */

/**
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Patterns\SocietyState;

use App\Entities\Society;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

interface SocietyStateInterface {

    public function getStatusCode(): string;

    public function approve(Society $society): void;

    public function requestRenewal(Society $society, string $nextAcademicYear): void;

    public function suspend(Society $society): void;

    public function canManageCommitteeAndMembers(): bool;
}
