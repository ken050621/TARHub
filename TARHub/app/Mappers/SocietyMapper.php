<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */

/**
 * Description of SocietyMapper
 *
 * @author Loh Sin Yung
 */
declare(strict_types=1);

namespace app\Mappers;

use App\Entities\Society;
use App\Entities\SocietyAccount;
use Core\BaseEntity;
use Core\BaseMapper;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SocietyMapper extends BaseMapper {

    protected function getTableName(): string {
        return 'societies';
    }

    protected function hydrate(array $row): BaseEntity {
        $society = new Society();
        $this->hydrateBaseFields($society, $row);
        $society->setSocietyCode((string) $row['society_code']);
        $society->setSocietyName((string) $row['society_name']);
        $society->setDescription((string) ($row['description'] ?? ''));
        $society->setCategory((string) ($row['category'] ?? 'General'));
        $society->setStatus((string) $row['status']);
        $society->setAcademicYear((string) ($row['academic_year'] ?? '2026/2027'));

        if (!empty($row['society_account_id'])) {
            $account = new SocietyAccount();
            $account->setId((int) $row['society_account_id']);
            $account->setExternalSocietyId((int) $row['id']);
            $account->setSocietyCode((string) $row['society_code']);
            $account->setSocietyName((string) $row['society_name']);
            $society->setSocietyAccount($account);
        }

        return $society;
    }

    protected function extract(BaseEntity $entity): array {
        if (!$entity instanceof Society) {
            throw new InvalidArgumentException('Expected instance of Society.');
        }

        return [
            'society_account_id' => $entity->getSocietyAccount()?->getId(),
            'society_code' => $entity->getSocietyCode(),
            'society_name' => $entity->getSocietyName(),
            'description' => $entity->getDescription(),
            'category' => $entity->getCategory(),
            'status' => $entity->getStatus(),
            'academic_year' => $entity->getAcademicYear(),
        ];
    }

    /** @return array<int, Society> */
    public function findAllFiltered(?string $search = null, ?string $status = null): array {
        $conditions = ['1 = 1'];
        $params = [];

        if ($status !== null && $status !== '') {
            $conditions[] = '`status` = :status';
            $params['status'] = $status;
        }
        if ($search !== null && trim($search) !== '') {
            $conditions[] = '(`society_name` LIKE :q1 OR `society_code` LIKE :q2 OR `category` LIKE :q3)';
            $term = '%' . trim($search) . '%';
            $params['q1'] = $term;
            $params['q2'] = $term;
            $params['q3'] = $term;
        }

        /** @var array<int, Society> $results */
        $results = $this->findWhere(implode(' AND ', $conditions), $params, 'society_name ASC');
        return $results;
    }

    public function updateStatusAndYear(int $id, string $status, string $academicYear): void {
        $this->execute(
                'UPDATE `societies` SET `status` = :status, `academic_year` = :year WHERE `id` = :id',
                [
                    'status' => $status,
                    'year' => $academicYear,
                    'id' => $id,
                ]
        );
        unset($this->identityMap[$id]);
    }
}
