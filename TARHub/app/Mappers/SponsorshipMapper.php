<?php
/**
 * Sponsorship Data Mapper
 *
 * Maps `sponsorships` rows to Sponsorship entities while keeping binary
 * AES-256-GCM columns intact and loading optional parent EventBudgets.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\Sponsorship;
use Core\BaseEntity;
use Core\BaseMapper;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SponsorshipMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'sponsorships';
    }

    protected function hydrate(array $row): Sponsorship
    {
        $entity = new Sponsorship();
        $this->hydrateBaseFields($entity, $row);
        $entity->setSocietyAccountId((int) $row['society_account_id']);
        $entity->setEventBudgetId($row['event_budget_id'] !== null ? (int) $row['event_budget_id'] : null);
        $entity->setSponsorCode((string) $row['sponsor_code']);
        $entity->setOrganizationName((string) $row['organization_name']);
        $entity->setTier((string) $row['tier']);
        $entity->setContributionType((string) $row['contribution_type']);
        $entity->setMouReference($row['mou_reference'] !== null ? (string) $row['mou_reference'] : null);
        $entity->setPledgedAmount((string) $row['pledged_amount']);
        $entity->setInKindFulfilledAmount((string) $row['in_kind_fulfilled_amount']);
        $entity->setPaymentStatus((string) $row['payment_status']);
        $entity->setDueDate($row['due_date'] !== null ? (string) $row['due_date'] : null);
        $entity->setLiaisonName($row['liaison_name'] !== null ? (string) $row['liaison_name'] : null);
        $entity->setLiaisonEmailMasked($row['liaison_email_masked'] !== null ? (string) $row['liaison_email_masked'] : null);
        $entity->setBankName($row['bank_name'] !== null ? (string) $row['bank_name'] : null);
        $entity->setBankAccountMasked($row['bank_account_masked'] !== null ? (string) $row['bank_account_masked'] : null);
        $entity->setSensitivePayloadCiphertext($row['sensitive_payload_ciphertext'] !== null ? (string) $row['sensitive_payload_ciphertext'] : null);
        $entity->setSensitivePayloadIv($row['sensitive_payload_iv'] !== null ? (string) $row['sensitive_payload_iv'] : null);
        $entity->setSensitivePayloadTag($row['sensitive_payload_tag'] !== null ? (string) $row['sensitive_payload_tag'] : null);
        $entity->setKeyVersion((int) $row['key_version']);
        $entity->setDeliverablesNotes($row['deliverables_notes'] !== null ? (string) $row['deliverables_notes'] : null);
        $entity->setRecordedByUserId((int) $row['recorded_by_user_id']);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var Sponsorship $entity */
        return [
            'society_account_id'           => $entity->getSocietyAccountId(),
            'event_budget_id'              => $entity->getEventBudgetId(),
            'sponsor_code'                 => $entity->getSponsorCode(),
            'organization_name'            => $entity->getOrganizationName(),
            'tier'                         => $entity->getTier(),
            'contribution_type'            => $entity->getContributionType(),
            'mou_reference'                => $entity->getMouReference(),
            'pledged_amount'               => $entity->getPledgedAmount(),
            'in_kind_fulfilled_amount'    => $entity->getInKindFulfilledAmount(),
            'payment_status'               => $entity->getPaymentStatus(),
            'due_date'                     => $entity->getDueDate(),
            'liaison_name'                 => $entity->getLiaisonName(),
            'liaison_email_masked'         => $entity->getLiaisonEmailMasked(),
            'bank_name'                    => $entity->getBankName(),
            'bank_account_masked'          => $entity->getBankAccountMasked(),
            'sensitive_payload_ciphertext' => $entity->getSensitivePayloadCiphertext(),
            'sensitive_payload_iv'         => $entity->getSensitivePayloadIv(),
            'sensitive_payload_tag'        => $entity->getSensitivePayloadTag(),
            'key_version'                  => $entity->getKeyVersion(),
            'deliverables_notes'           => $entity->getDeliverablesNotes(),
            'recorded_by_user_id'          => $entity->getRecordedByUserId(),
        ];
    }

    /**
     * @return array<int, Sponsorship>
     */
    public function findBySocietyAccountId(int $societyAccountId): array
    {
        return $this->findWhere('`society_account_id` = :sid', ['sid' => $societyAccountId], 'id ASC');
    }

    public function loadRelationships(
        Sponsorship $sponsorship,
        SocietyAccountMapper $accountMapper,
        EventBudgetMapper $budgetMapper
    ): Sponsorship {
        /** @var ?\App\Entities\SocietyAccount $acc */
        $acc = $accountMapper->findById($sponsorship->getSocietyAccountId());
        $sponsorship->setSocietyAccount($acc);

        $budgetId = $sponsorship->getEventBudgetId();
        if ($budgetId !== null) {
            /** @var ?\App\Entities\EventBudget $budget */
            $budget = $budgetMapper->findById($budgetId);
            $sponsorship->setEventBudget($budget);
        }

        return $sponsorship;
    }
}
