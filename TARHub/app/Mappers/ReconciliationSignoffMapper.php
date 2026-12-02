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
