<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of MembershipService
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Services;

use App\Entities\Member;
use App\Integrations\ActivityPointsClient;
use App\Mappers\MemberMapper;
use App\Mappers\SocietyMapper;
use App\Mappers\UserMapper;
use App\Patterns\SocietyState\SocietyStateContext;
use Core\Database;
use DomainException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class MembershipService {

    private MemberMapper $memberMapper;
    private SocietyMapper $societyMapper;
    private UserMapper $userMapper;
    private ActivityPointsClient $activityClient;

    public function __construct(Database $db, ?ActivityPointsClient $activityClient = null) {
        $this->memberMapper = new MemberMapper($db);
        $this->societyMapper = new SocietyMapper($db);
        $this->userMapper = new UserMapper($db);
        $this->activityClient = $activityClient ?? new ActivityPointsClient();
    }

    public function applyToJoin(int $userId, int $societyId): Member {
        $user = $this->userMapper->findById($userId);
        $society = $this->societyMapper->findById($societyId);
        if ($user === null || $society === null) {
            throw new RuntimeException('User or society not found.');
        }

        $stateCtx = new SocietyStateContext($society);
        if (!$stateCtx->canManageCommitteeAndMembers()) {
            throw new DomainException('This society is not currently accepting new member applications.');
        }

        if ($this->memberMapper->findByUserAndSociety($userId, $societyId) !== null) {
            throw new DomainException('You already have a membership record or pending application for this society.');
        }

        $member = new Member();
        $member->setUser($user);
        $member->setSociety($society);
        $member->setCommitteeRole(Member::ROLE_ORDINARY);
        $member->setStatus(Member::STATUS_PENDING);

        return $this->memberMapper->insert($member);
    }

    /** @return array<int, Member> */
    public function getRoster(int $societyId, ?string $search = null, ?string $status = null): array {
        return $this->memberMapper->findBySociety($societyId, $search, $status);
    }

    /** @return array<int, Member> */
    public function getUserMemberships(int $userId): array {
        return $this->memberMapper->findActiveMembershipsByUser($userId);
    }

    public function decideApplication(int $actorUserId, int $societyId, int $memberId, bool $approve): void {
        $actor = $this->memberMapper->findByUserAndSociety($actorUserId, $societyId);
        if ($actor === null || !$actor->isExecutiveCommittee()) {
            throw new DomainException('Only active committee members can approve or reject applications.');
        }

        $target = $this->memberMapper->findById($memberId);
        if ($target === null || $target->getSociety()?->getId() !== $societyId) {
            throw new RuntimeException('Membership record not found in this society.');
        }

        $newStatus = $approve ? Member::STATUS_ACTIVE : Member::STATUS_REJECTED;
        $joinedAt = $approve ? date('Y-m-d H:i:s') : null;
        $target->setStatus($newStatus);

        $this->memberMapper->updateRoleAndStatus($memberId, $target->getCommitteeRole(), $newStatus, $joinedAt);
    }

    /** @return array<string, mixed> */
    public function getMemberEngagementProfile(int $memberId): array {
        $member = $this->memberMapper->findById($memberId);
        if ($member === null) {
            throw new RuntimeException('Member record not found.');
        }

        $studentId = $member->getUser()?->getStudentStaffId() ?? '';
        $engagement = $this->activityClient->fetchMemberEngagement($studentId);

        return [
            'member' => $member,
            'engagement' => $engagement,
        ];
    }
}
