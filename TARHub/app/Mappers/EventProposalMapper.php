<?php
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\EventProposal;
use App\Entities\EventProposalApproval;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventProposalMapper extends BaseMapper
{
    public function findByIdForUpdate(int $id): ?EventProposal
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('EventProposalMapper::findByIdForUpdate() requires an active transaction.');
        }
        unset($this->identityMap[$id]);
        $row = $this->execute('SELECT * FROM `event_proposals` WHERE `id` = :id LIMIT 1 FOR UPDATE', ['id' => $id])->fetch();
        return $row === false ? null : $this->registerInIdentityMap($this->hydrate($row));
    }

    /** @return array<int, EventProposal> */
    public function findBySocietyAccountId(int $id): array
    {
        /** @var array<int, EventProposal> */
        return $this->findWhere('`society_account_id` = :id', ['id' => $id], 'id DESC', 100);
    }

    public function findByRequestId(string $requestId): ?EventProposal
    {
        /** @var ?EventProposal */
        return $this->findOneWhere('`request_id` = :request_id', ['request_id' => $requestId]);
    }

    protected function getTableName(): string { return 'event_proposals'; }

    protected function hydrate(array $row): EventProposal
    {
        $entity = new EventProposal();
        $this->hydrateBaseFields($entity, $row);
        $entity->setSocietyAccountId((int) $row['society_account_id']);
        $entity->setRequestId((string) $row['request_id']);
        $entity->setProposerUserId((int) $row['proposer_user_id']);
        $entity->setProposerName((string) $row['proposer_name']);
        $entity->setTitle((string) $row['title']);
        $entity->setDescription((string) $row['description']);
        $entity->setEventDate((string) $row['event_date']);
        $entity->setVenue((string) $row['venue']);
        $entity->setExpectedAttendance((int) $row['expected_attendance']);
        $entity->setRequestedAmount((string) $row['requested_amount']);
        $entity->setStatus((string) $row['status']);
        $entity->setStatusTimestamp($row['status_timestamp'] !== null ? (string) $row['status_timestamp'] : null);
        $entity->setClearanceRequestId($row['clearance_request_id'] !== null ? (string) $row['clearance_request_id'] : null);
        $entity->setClearanceRequestTimestamp($row['clearance_request_timestamp'] !== null ? (string) $row['clearance_request_timestamp'] : null);
        $entity->setClearanceDecision($row['clearance_decision'] !== null ? (string) $row['clearance_decision'] : null);
        $entity->setClearanceResponseTimestamp($row['clearance_response_timestamp'] !== null ? (string) $row['clearance_response_timestamp'] : null);
        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var EventProposal $entity */
        return [
            'society_account_id' => $entity->getSocietyAccountId(),
            'request_id' => $entity->getRequestId(),
            'proposer_user_id' => $entity->getProposerUserId(),
            'proposer_name' => $entity->getProposerName(),
            'title' => $entity->getTitle(),
            'description' => $entity->getDescription(),
            'event_date' => $entity->getEventDate(),
            'venue' => $entity->getVenue(),
            'expected_attendance' => $entity->getExpectedAttendance(),
            'requested_amount' => $entity->getRequestedAmount(),
            'status' => $entity->getStatus(),
            'status_timestamp' => $entity->getStatusTimestamp(),
            'clearance_request_id' => $entity->getClearanceRequestId(),
            'clearance_request_timestamp' => $entity->getClearanceRequestTimestamp(),
            'clearance_decision' => $entity->getClearanceDecision(),
            'clearance_response_timestamp' => $entity->getClearanceResponseTimestamp(),
        ];
    }

    public function loadSocietyAccount(EventProposal $proposal, SocietyAccountMapper $mapper): EventProposal
    {
        $proposal->setSocietyAccount($mapper->findById($proposal->getSocietyAccountId()));
        return $proposal;
    }

    /** @param array<int, EventProposalApproval> $approvals */
    public function loadApprovals(EventProposal $proposal, array $approvals): EventProposal
    {
        foreach ($approvals as $approval) {
            $approval->setEventProposal($proposal);
        }
        $proposal->setApprovals($approvals);
        return $proposal;
    }
}
