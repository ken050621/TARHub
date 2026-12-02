<?php
/**
 * ClearanceApiLog Data Mapper
 *
 * Maps `clearance_api_logs` rows to ClearanceApiLog entities (append-only audit).
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\ClearanceApiLog;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ClearanceApiLogMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'clearance_api_logs';
    }

    protected function hydrate(array $row): ClearanceApiLog
    {
        $entity = new ClearanceApiLog();
        $this->hydrateBaseFields($entity, $row);
        $entity->setRequestId((string) $row['request_id']);
        $entity->setRequestTimestamp((string) $row['request_timestamp']);
        $entity->setSocietyAccountId($row['society_account_id'] !== null ? (int) $row['society_account_id'] : null);
        $entity->setExternalSocietyId((int) $row['external_society_id']);
        $entity->setExternalEventId($row['external_event_id'] !== null ? (int) $row['external_event_id'] : null);
        $entity->setRequestedAmount((string) $row['requested_amount']);
        $entity->setAvailableBalanceSnapshot($row['available_balance_snapshot'] !== null ? (string) $row['available_balance_snapshot'] : null);
        $entity->setDecisionStatus((string) $row['decision_status']);
        $entity->setResponseStatus((string) $row['response_status']);
        $entity->setResponseTimestamp((string) $row['response_timestamp']);
        $entity->setCallerModule((string) $row['caller_module']);
        $entity->setRemarks($row['remarks'] !== null ? (string) $row['remarks'] : null);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var ClearanceApiLog $entity */
        return [
            'request_id'                 => $entity->getRequestId(),
            'request_timestamp'          => $entity->getRequestTimestamp(),
            'society_account_id'         => $entity->getSocietyAccountId(),
            'external_society_id'        => $entity->getExternalSocietyId(),
            'external_event_id'          => $entity->getExternalEventId(),
            'requested_amount'           => $entity->getRequestedAmount(),
            'available_balance_snapshot' => $entity->getAvailableBalanceSnapshot(),
            'decision_status'            => $entity->getDecisionStatus(),
            'response_status'            => $entity->getResponseStatus(),
            'response_timestamp'         => $entity->getResponseTimestamp(),
            'caller_module'              => $entity->getCallerModule(),
            'remarks'                    => $entity->getRemarks(),
        ];
    }

    public function findByRequestId(string $requestId): ?ClearanceApiLog
    {
        /** @var ?ClearanceApiLog */
        return $this->findOneWhere('`request_id` = :rid', ['rid' => $requestId]);
    }

    public function update(BaseEntity $entity): bool
    {
        throw new LogicException('Clearance API audit logs are append-only and cannot be updated.');
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Clearance API audit logs are append-only and cannot be deleted.');
    }
}
