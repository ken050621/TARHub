<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Doctrine Repository)
 */

namespace App\Repository;

use App\Entity\Auth\User;
use Doctrine\ORM\EntityRepository;

/**
 * @extends EntityRepository<User>
 */
final class UserRepository extends EntityRepository
{
    public function findByEmail(string $email): ?User
    {
        return $this->findOneBy(['email' => strtolower(trim($email))]);
    }

    public function findByStudentId(string $studentId): ?User
    {
        return $this->findOneBy(['studentId' => strtoupper(trim($studentId))]);
    }

    /** @return list<User> */
    public function findAllOrdered(): array
    {
        /** @var list<User> $rows */
        $rows = $this->findBy([], ['id' => 'ASC']);
        return $rows;
    }
}
