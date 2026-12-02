<?php
/**
 * ClaimStatusHistory Data Mapper
 *
 * Maps `claim_status_history` rows to ClaimStatusHistory entities.
 * Audit entries are strictly append-only (updates and deletes blocked).
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\ClaimStatusHistory;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ClaimStatusHistoryMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'claim_status_history';
    }

    protected function hydrate(array $row): ClaimStatusHistory
    {
        $entity = new ClaimStatusHistory();
        $this->hydrateBaseFields($entity, $row);
        $entity->setExpenseClaimId((int) $row['expense_claim_id']);
        $entity->setFromStatus($row['from_status'] !== null ? (string) $row['from_status'] : null);
        $entity->setToStatus((string) $row['to_status']);
        $entity->setChangedByUserId((int) $row['changed_by_user_id']);
        $entity->setActorRole((string) $row['actor_role']);
        $entity->setRemarks($row['remarks'] !== null ? (string) $row['remarks'] : null);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var ClaimStatusHistory $entity */
        return [
            'expense_claim_id'   => $entity->getExpenseClaimId(),
            'from_status'        => $entity->getFromStatus(),
            'to_status'          => $entity->getToStatus(),
            'changed_by_user_id' => $entity->getChangedByUserId(),
            'actor_role'         => $entity->getActorRole(),
            'remarks'            => $entity->getRemarks(),
        ];
    }

    /**
     * @return array<int, ClaimStatusHistory>
     */
    public function findByExpenseClaimId(int $expenseClaimId): array
    {
        return $this->findWhere(
            '`expense_claim_id` = :cid',
            ['cid' => $expenseClaimId],
            'created_at ASC, id ASC'
        );
    }

    public function update(BaseEntity $entity): bool
    {
        throw new LogicException('Claim status audit history is immutable and cannot be updated.');
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Claim status audit history is immutable and cannot be deleted.');
    }
}
