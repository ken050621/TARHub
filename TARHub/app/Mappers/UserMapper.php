<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

declare(strict_types=1);

namespace app\Mappers;

use App\Entities\User;
use Core\BaseEntity;
use Core\BaseMapper;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class UserMapper extends BaseMapper {

    protected function getTableName(): string {
        return 'users';
    }

    protected function hydrate(array $row): BaseEntity {
        $user = new User();
        $this->hydrateBaseFields($user, $row);
        $user->setStudentStaffId((string) $row['student_staff_id']);
        $user->setFullName((string) $row['full_name']);
        $user->setEmail((string) $row['email']);
        $user->setPasswordHash((string) $row['password_hash']);
        $user->setAccountType((string) $row['account_type']);
        return $user;
    }

    protected function extract(BaseEntity $entity): array {
        if (!$entity instanceof User) {
            throw new InvalidArgumentException('Expected instance of User.');
        }

        return [
            'student_staff_id' => $entity->getStudentStaffId(),
            'full_name' => $entity->getFullName(),
            'email' => $entity->getEmail(),
            'password_hash' => $entity->getPasswordHash(),
            'account_type' => $entity->getAccountType(),
        ];
    }

    public function findByEmail(string $email): ?User {
        $entity = $this->findOneWhere('`email` = :email', [
            'email' => strtolower(trim($email)),
        ]);
        return $entity instanceof User ? $entity : null;
    }

    public function findByStudentStaffId(string $studentStaffId): ?User {
        $entity = $this->findOneWhere('`student_staff_id` = :sid', [
            'sid' => strtoupper(trim($studentStaffId)),
        ]);
        return $entity instanceof User ? $entity : null;
    }
}
