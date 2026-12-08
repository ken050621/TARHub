<?php

/**
 * Society Registration & Annual Renewal Service (Uses State Pattern)
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Services;

use App\Entities\Member;
use App\Entities\Society;
use App\Mappers\MemberMapper;
use App\Mappers\SocietyMapper;
use App\Mappers\UserMapper;
use App\Patterns\SocietyState\SocietyStateContext;
use Core\Database;
use InvalidArgumentException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SocietyService {

    private SocietyMapper $societyMapper;
    private MemberMapper $memberMapper;
    private UserMapper $userMapper;

    public function __construct(Database $db) {
        $this->societyMapper = new SocietyMapper($db);
        $this->memberMapper = new MemberMapper($db);
        $this->userMapper = new UserMapper($db);
    }

    /** @return array<int, Society> */
    public function listDirectory(?string $search = null, ?string $status = null): array {
        return $this->societyMapper->findAllFiltered($search, $status);
    }

    public function getSociety(int $id): Society {
        $society = $this->societyMapper->findById($id);
        if (!$society instanceof Society) {
            throw new RuntimeException('Society not found.');
        }
        return $society;
    }

    public function submitRegistration(
            int $applicantUserId,
            string $code,
            string $name,
            string $category,
            string $description,
            string $academicYear
    ): Society {
        $user = $this->userMapper->findById($applicantUserId);
        if (!$user instanceof \App\Entities\User) {
            throw new RuntimeException('Applicant user record not found.');
        }

        $society = new Society();
        $society->setSocietyCode($code);
        $society->setSocietyName($name);
        $society->setCategory($category);
        $society->setDescription($description);
        $society->setAcademicYear($academicYear);
        $society->setStatus(Society::STATUS_PENDING);

        // insert() returns int ID and populates $society->setId($newId)
        $this->societyMapper->insert($society);

        // Assign applicant as founding President (pending DSA society approval)
        $founder = new Member();
        $founder->setUser($user);
        $founder->setSociety($society);
        $founder->setCommitteeRole(Member::ROLE_PRESIDENT);
        $founder->setStatus(Member::STATUS_ACTIVE);
        $founder->setJoinedAt(date('Y-m-d H:i:s'));
        $this->memberMapper->insert($founder);

        return $society;
    }

    public function submitRenewal(int $societyId, string $nextAcademicYear): void {
        if (trim($nextAcademicYear) === '') {
            throw new InvalidArgumentException('Next academic year is required.');
        }
        $society = $this->getSociety($societyId);
        $context = new SocietyStateContext($society);
        $context->requestRenewal($nextAcademicYear);

        $this->societyMapper->updateStatusAndYear($societyId, $society->getStatus(), $society->getAcademicYear());
    }

    public function approveByDsa(int $societyId): void {
        $society = $this->getSociety($societyId);
        $context = new SocietyStateContext($society);
        $context->approve();

        $this->societyMapper->updateStatusAndYear($societyId, $society->getStatus(), $society->getAcademicYear());
    }

    public function suspendByDsa(int $societyId): void {
        $society = $this->getSociety($societyId);
        $context = new SocietyStateContext($society);
        $context->suspend();

        $this->societyMapper->updateStatusAndYear($societyId, $society->getStatus(), $society->getAcademicYear());
    }
}
