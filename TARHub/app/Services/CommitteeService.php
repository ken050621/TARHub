<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of CommitteeService
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Services;

use App\Entities\Member;
use App\Mappers\MemberMapper;
use App\Mappers\SocietyMapper;
use App\Patterns\SocietyState\SocietyStateContext;
use Core\Database;
use DomainException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class CommitteeService {

    private MemberMapper $memberMapper;
    private SocietyMapper $societyMapper;

    public function __construct(Database $db) {
        $this->memberMapper = new MemberMapper($db);
        $this->societyMapper = new SocietyMapper($db);
    }

    /** @return array<string, array<int, string>> */
    public function getRolePermissionMatrix(): array {
        return [
            Member::ROLE_PRESIDENT => ['Submit Event Proposals (Module 2)', 'Assign/Revoke Committee Roles', 'Approve Members', 'Submit Society Renewal'],
            Member::ROLE_VICE_PRESIDENT => ['Approve Members', 'Co-Manage Society Roster', 'Book Campus Venues (Module 3)'],
            Member::ROLE_SECRETARY => ['Manage Member Roster', 'Record Meeting Minutes', 'Verify Attendance (Module 4)'],
            Member::ROLE_TREASURER => ['Manage Treasury & Budgets (Module 5)', 'Approve Expense Claims (Module 5)', 'Track Sponsorships'],
            Member::ROLE_COMMITTEE => ['Coordinate Event Operations', 'Scan Event Tickets (Module 4)'],
            Member::ROLE_ORDINARY => ['View Society Announcements', 'Register for Events (Module 4)'],
        ];
    }

    public function assignRole(int $actorUserId, string $actorAccountType, int $societyId, int $targetMemberId, string $newRole): void {
        $society = $this->societyMapper->findById($societyId);
        if ($society === null) {
            throw new RuntimeException('Society not found.');
        }

        $stateCtx = new SocietyStateContext($society);
        if (!$stateCtx->canManageCommitteeAndMembers()) {
            throw new DomainException('Society must be ACTIVE before committee roles can be modified.');
        }

        // Authorization check: only DSA Officer or current Society President may assign roles
        if ($actorAccountType !== 'dsa_officer') {
            $actorMember = $this->memberMapper->findByUserAndSociety($actorUserId, $societyId);
            if ($actorMember === null || $actorMember->getStatus() !== Member::STATUS_ACTIVE || $actorMember->getCommitteeRole() !== Member::ROLE_PRESIDENT) {
                throw new DomainException('Only the Society President or a DSA Officer can modify committee roles.');
            }
        }

        $target = $this->memberMapper->findById($targetMemberId);
        if ($target === null || $target->getSociety()?->getId() !== $societyId) {
            throw new RuntimeException('Target member does not belong to this society.');
        }
        if ($target->getStatus() !== Member::STATUS_ACTIVE) {
            throw new DomainException('Approve the student membership before assigning a committee role.');
        }

        $target->setCommitteeRole($newRole);
        $this->memberMapper->updateRoleAndStatus($targetMemberId, $target->getCommitteeRole(), $target->getStatus());
    }

    /**
     * Used by Module 1's Committee Verification REST API for Module 2.
     *
     * @return array{isAuthorized: bool, committeeRole: string, societyStatus: string, permissions: array<int, string>}
     */
    public function verifyCommitteeAuthority(int $userId, int $societyId, ?string $requiredRole = null): array {
        $society = $this->societyMapper->findById($societyId);
        if ($society === null) {
            return [
                'isAuthorized' => false,
                'committeeRole' => 'none',
                'societyStatus' => 'NOT_FOUND',
                'permissions' => [],
            ];
        }

        $member = $this->memberMapper->findByUserAndSociety($userId, $societyId);
        if ($member === null || $member->getStatus() !== Member::STATUS_ACTIVE || $society->getStatus() !== 'ACTIVE') {
            return [
                'isAuthorized' => false,
                'committeeRole' => $member?->getCommitteeRole() ?? 'none',
                'societyStatus' => $society->getStatus(),
                'permissions' => [],
            ];
        }

        $role = $member->getCommitteeRole();
        $isAuthorized = $requiredRole !== null && $requiredRole !== '' ? ($role === strtolower($requiredRole)) : $member->isExecutiveCommittee();

        $matrix = $this->getRolePermissionMatrix();

        return [
            'isAuthorized' => $isAuthorized,
            'committeeRole' => $role,
            'societyStatus' => $society->getStatus(),
            'permissions' => $matrix[$role] ?? [],
        ];
    }
}
