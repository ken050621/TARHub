<?php
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\EventProposalApproval;
use Core\BaseEntity;
use Core\BaseMapper;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventProposalApprovalMapper extends BaseMapper
{
    /** @return array<int, EventProposalApproval> */
    public function findByProposalId(int $id): array
    {
        /** @var array<int, EventProposalApproval> */
        return $this->findWhere('`event_proposal_id` = :id', ['id' => $id], 'id ASC', 10);
    }
    protected function getTableName(): string { return 'event_proposal_approvals'; }
    protected function hydrate(array $row): EventProposalApproval
    {
        $entity = new EventProposalApproval();
        $this->hydrateBaseFields($entity, $row);
        $entity->setEventProposalId((int) $row['event_proposal_id']);
        $entity->setStep((string) $row['step']);
        $entity->setDecision((string) $row['decision']);
        $entity->setActorUserId((int) $row['actor_user_id']);
        $entity->setActorRole((string) $row['actor_role']);
        $entity->setRemarks($row['remarks'] !== null ? (string) $row['remarks'] : null);
        $entity->setDecidedAt((string) $row['decided_at']);
        return $entity;
    }
    protected function extract(BaseEntity $entity): array
    {
        /** @var EventProposalApproval $entity */
        return [
            'event_proposal_id' => $entity->getEventProposalId(),
            'step' => $entity->getStep(),
            'decision' => $entity->getDecision(),
            'actor_user_id' => $entity->getActorUserId(),
            'actor_role' => $entity->getActorRole(),
            'remarks' => $entity->getRemarks(),
            'decided_at' => $entity->getDecidedAt(),
        ];
    }
}
