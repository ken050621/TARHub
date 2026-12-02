<?php
/**
 * ReconciliationSignoff Data Mapper
 *
 * Maps `reconciliation_signoffs` rows to ReconciliationSignoff entities.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\ReconciliationSignoff;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ReconciliationSignoffMapper extends BaseMapper
{
    public function findLatestByScope(int $societyAccountId, ?int $eventBudgetId = null): ?ReconciliationSignoff
    {
        if ($eventBudgetId === null) {
            /** @var ?ReconciliationSignoff */
            return $this->findOneWhere(
                '`society_account_id` = :sid AND `event_budget_id` IS NULL',
                ['sid' => $societyAccountId],
                'id DESC'
            );
        }

        /** @var ?ReconciliationSignoff */
        return $this->findOneWhere(
            '`society_account_id` = :sid AND `event_budget_id` = :ebid',
            ['sid' => $societyAccountId, 'ebid' => $eventBudgetId],
            'id DESC'
        );
    }

    public function findLatestByScopeForUpdate(int $societyAccountId, ?int $eventBudgetId = null): ?ReconciliationSignoff
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('ReconciliationSignoffMapper::findLatestByScopeForUpdate() requires an active transaction.');
        }

        if ($eventBudgetId === null) {
            $sql = 'SELECT * FROM `reconciliation_signoffs` WHERE `society_account_id` = :sid AND `event_budget_id` IS NULL ORDER BY `id` DESC LIMIT 1 FOR UPDATE';
            $row = $this->execute($sql, ['sid' => $societyAccountId])->fetch();
        } else {
            $sql = 'SELECT * FROM `reconciliation_signoffs` WHERE `society_account_id` = :sid AND `event_budget_id` = :ebid ORDER BY `id` DESC LIMIT 1 FOR UPDATE';
            $row = $this->execute($sql, ['sid' => $societyAccountId, 'ebid' => $eventBudgetId])->fetch();
        }

        if ($row === false) {
            return null;
        }

        $id = (int) $row['id'];
        unset($this->identityMap[$id]);
        /** @var ReconciliationSignoff $entity */
        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity;
    }

    public function findByIdForUpdate(int $id): ?ReconciliationSignoff
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('ReconciliationSignoffMapper::findByIdForUpdate() requires an active transaction.');
        }

        unset($this->identityMap[$id]);
        $sql = 'SELECT * FROM `reconciliation_signoffs` WHERE `id` = :id LIMIT 1 FOR UPDATE';
        $row = $this->execute($sql, ['id' => $id])->fetch();
        if ($row === false) {
            return null;
        }

        /** @var ReconciliationSignoff $entity */
        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity;
    }

    protected function getTableName(): string
    {
        return 'reconciliation_signoffs';
    }

    protected function hydrate(array $row): ReconciliationSignoff
    {
        $entity = new ReconciliationSignoff();
        $this->hydrateBaseFields($entity, $row);
        $entity->setSocietyAccountId((int) $row['society_account_id']);
        $entity->setEventBudgetId($row['event_budget_id'] !== null ? (int) $row['event_budget_id'] : null);
        $entity->setReportRef((string) $row['report_ref']);
        $entity->setAuditStatus((string) $row['audit_status']);
        $entity->setTreasurerUserId($row['treasurer_user_id'] !== null ? (int) $row['treasurer_user_id'] : null);
        $entity->setTreasurerNameSnapshot($row['treasurer_name_snapshot'] !== null ? (string) $row['treasurer_name_snapshot'] : null);
        $entity->setTreasurerSignedAt($row['treasurer_signed_at'] !== null ? (string) $row['treasurer_signed_at'] : null);
        $entity->setPresidentUserId($row['president_user_id'] !== null ? (int) $row['president_user_id'] : null);
        $entity->setPresidentNameSnapshot($row['president_name_snapshot'] !== null ? (string) $row['president_name_snapshot'] : null);
        $entity->setPresidentSignedAt($row['president_signed_at'] !== null ? (string) $row['president_signed_at'] : null);
        $entity->setAdvisorUserId($row['advisor_user_id'] !== null ? (int) $row['advisor_user_id'] : null);
        $entity->setAdvisorNameSnapshot($row['advisor_name_snapshot'] !== null ? (string) $row['advisor_name_snapshot'] : null);
        $entity->setAdvisorSignedAt($row['advisor_signed_at'] !== null ? (string) $row['advisor_signed_at'] : null);
        $entity->setNotes($row['notes'] !== null ? (string) $row['notes'] : null);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var ReconciliationSignoff $entity */
        return [
            'society_account_id'      => $entity->getSocietyAccountId(),
            'event_budget_id'         => $entity->getEventBudgetId(),
            'report_ref'              => $entity->getReportRef(),
            'audit_status'            => $entity->getAuditStatus(),
            'treasurer_user_id'       => $entity->getTreasurerUserId(),
            'treasurer_name_snapshot' => $entity->getTreasurerNameSnapshot(),
            'treasurer_signed_at'     => $entity->getTreasurerSignedAt(),
            'president_user_id'       => $entity->getPresidentUserId(),
            'president_name_snapshot' => $entity->getPresidentNameSnapshot(),
            'president_signed_at'     => $entity->getPresidentSignedAt(),
            'advisor_user_id'         => $entity->getAdvisorUserId(),
            'advisor_name_snapshot'   => $entity->getAdvisorNameSnapshot(),
            'advisor_signed_at'       => $entity->getAdvisorSignedAt(),
            'notes'                   => $entity->getNotes(),
        ];
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Reconciliation sign-off records cannot be deleted once created.');
    }
}
