<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of MemberMapper
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Mappers;

use App\Entities\Member;
use App\Entities\Society;
use App\Entities\SocietyAccount;
use App\Entities\User;
use Core\BaseEntity;
use Core\BaseMapper;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class MemberMapper extends BaseMapper {

    protected function getTableName(): string {
        return 'society_members';
    }

    protected function hydrate(array $row): BaseEntity {
        $member = new Member();
        $this->hydrateBaseFields($member, $row);
        $member->setCommitteeRole((string) $row['committee_role']);
        $member->setStatus((string) $row['status']);
        $member->setJoinedAt($row['joined_at'] ?? null);

        if (isset($row['u_id'])) {
            $user = new User();
            $user->setId((int) $row['u_id']);
            $user->setStudentStaffId((string) $row['student_staff_id']);
            $user->setFullName((string) $row['full_name']);
            $user->setEmail((string) $row['email']);
            $user->setAccountType((string) $row['account_type']);
            $member->setUser($user);
        }

        if (isset($row['s_id'])) {
            $society = new Society();
            $society->setId((int) $row['s_id']);
            $society->setSocietyCode((string) $row['society_code']);
            $society->setSocietyName((string) $row['society_name']);
            $society->setStatus((string) $row['society_status']);
            $society->setAcademicYear((string) $row['academic_year']);

            if (!empty($row['society_account_id'])) {
                $acc = new SocietyAccount();
                $acc->setId((int) $row['society_account_id']);
                $society->setSocietyAccount($acc);
            }
            $member->setSociety($society);
        }

        return $member;
    }

    protected function extract(BaseEntity $entity): array {
        if (!$entity instanceof Member) {
            throw new InvalidArgumentException('Expected instance of Member.');
        }

        return [
            'user_id' => $entity->getUser()?->getId(),
            'society_id' => $entity->getSociety()?->getId(),
            'committee_role' => $entity->getCommitteeRole(),
            'status' => $entity->getStatus(),
            'joined_at' => $entity->getJoinedAt(),
        ];
    }

    private function baseJoinSql(): string {
        return 'SELECT sm.*,
                       u.id AS u_id, u.student_staff_id, u.full_name, u.email, u.account_type,
                       s.id AS s_id, s.society_account_id, s.society_code, s.society_name,
                       s.status AS society_status, s.academic_year
                FROM `society_members` sm
                INNER JOIN `users` u ON u.id = sm.user_id
                INNER JOIN `societies` s ON s.id = sm.society_id';
    }

    public function findById(int $id): ?BaseEntity {
        if (isset($this->identityMap[$id])) {
            return $this->identityMap[$id];
        }

        $stmt = $this->execute($this->baseJoinSql() . ' WHERE sm.id = :id LIMIT 1', ['id' => $id]);
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        return $this->registerInIdentityMap($this->hydrate($row));
    }

    public function findByUserAndSociety(int $userId, int $societyId): ?Member {
        $stmt = $this->execute(
                $this->baseJoinSql() . ' WHERE sm.user_id = :uid AND sm.society_id = :sid LIMIT 1',
                ['uid' => $userId, 'sid' => $societyId]
        );
        $row = $stmt->fetch();
        if ($row === false) {
            return null;
        }

        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity instanceof Member ? $entity : null;
    }

    /** @return array<int, Member> */
    public function findActiveMembershipsByUser(int $userId): array {
        $stmt = $this->execute(
                $this->baseJoinSql() . ' WHERE sm.user_id = :uid AND sm.status = :status ORDER BY sm.id ASC',
                ['uid' => $userId, 'status' => Member::STATUS_ACTIVE]
        );

        $list = [];
        while (($row = $stmt->fetch()) !== false) {
            $entity = $this->registerInIdentityMap($this->hydrate($row));
            if ($entity instanceof Member) {
                $list[] = $entity;
            }
        }
        return $list;
    }

    /** @return array<int, Member> */
    public function findBySociety(int $societyId, ?string $search = null, ?string $status = null): array {
        $sql = $this->baseJoinSql() . ' WHERE sm.society_id = :sid';
        $params = ['sid' => $societyId];

        if ($status !== null && $status !== '') {
            $sql .= ' AND sm.status = :status';
            $params['status'] = $status;
        }
        if ($search !== null && trim($search) !== '') {
            $sql .= ' AND (u.full_name LIKE :q1 OR u.student_staff_id LIKE :q2 OR sm.committee_role LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }
        $sql .= ' ORDER BY FIELD(sm.committee_role, "president","vice_president","secretary","treasurer","committee","ordinary_member"), u.full_name ASC';

        $stmt = $this->execute($sql, $params);
        $list = [];
        while (($row = $stmt->fetch()) !== false) {
            $entity = $this->registerInIdentityMap($this->hydrate($row));
            if ($entity instanceof Member) {
                $list[] = $entity;
            }
        }
        return $list;
    }

    public function updateRoleAndStatus(int $memberId, string $role, string $status, ?string $joinedAt = null): void {
        $this->execute(
                'UPDATE `society_members`
             SET `committee_role` = :role, `status` = :status, `joined_at` = COALESCE(:joined_at, `joined_at`)
             WHERE `id` = :id',
                [
                    'role' => $role,
                    'status' => $status,
                    'joined_at' => $joinedAt,
                    'id' => $memberId,
                ]
        );
        unset($this->identityMap[$memberId]);
    }
}
