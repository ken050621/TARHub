<?php
/**
 * TreasuryTransaction Data Mapper
 *
 * Maps `treasury_transactions` rows to TreasuryTransaction entities and loads
 * linked SocietyAccount, EventBudget, Sponsorship, and ExpenseClaim objects.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\TreasuryTransaction;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class TreasuryTransactionMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'treasury_transactions';
    }

    protected function hydrate(array $row): TreasuryTransaction
    {
        $entity = new TreasuryTransaction();
        $this->hydrateBaseFields($entity, $row);
        $entity->setSocietyAccountId((int) $row['society_account_id']);
        $entity->setEventBudgetId($row['event_budget_id'] !== null ? (int) $row['event_budget_id'] : null);
        $entity->setSponsorshipId($row['sponsorship_id'] !== null ? (int) $row['sponsorship_id'] : null);
        $entity->setExpenseClaimId($row['expense_claim_id'] !== null ? (int) $row['expense_claim_id'] : null);
        $entity->setDirection((string) $row['direction']);
        $entity->setSourceType((string) $row['source_type']);
        $entity->setPaymentChannel((string) $row['payment_channel']);
        $entity->setAmount((string) $row['amount']);
        $entity->setDescription((string) $row['description']);
        $entity->setExternalReference($row['external_reference'] !== null ? (string) $row['external_reference'] : null);
        $entity->setOccurredAt((string) $row['occurred_at']);
        $entity->setRecordedByUserId((int) $row['recorded_by_user_id']);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var TreasuryTransaction $entity */
        return [
            'society_account_id'  => $entity->getSocietyAccountId(),
            'event_budget_id'     => $entity->getEventBudgetId(),
            'sponsorship_id'      => $entity->getSponsorshipId(),
            'expense_claim_id'    => $entity->getExpenseClaimId(),
            'direction'           => $entity->getDirection(),
            'source_type'         => $entity->getSourceType(),
            'payment_channel'     => $entity->getPaymentChannel(),
            'amount'              => $entity->getAmount(),
            'description'         => $entity->getDescription(),
            'external_reference'  => $entity->getExternalReference(),
            'occurred_at'         => $entity->getOccurredAt(),
            'recorded_by_user_id' => $entity->getRecordedByUserId(),
        ];
    }

    /**
     * @return array<int, TreasuryTransaction>
     */
    public function findBySocietyAccountId(int $societyAccountId): array
    {
        return $this->findWhere(
            '`society_account_id` = :sid',
            ['sid' => $societyAccountId],
            'occurred_at DESC, id DESC'
        );
    }

    public function loadRelationships(
        TreasuryTransaction $tx,
        SocietyAccountMapper $accountMapper,
        EventBudgetMapper $budgetMapper,
        SponsorshipMapper $sponsorMapper,
        ExpenseClaimMapper $claimMapper
    ): TreasuryTransaction {
        /** @var ?\App\Entities\SocietyAccount $acc */
        $acc = $accountMapper->findById($tx->getSocietyAccountId());
        $tx->setSocietyAccount($acc);

        if ($tx->getEventBudgetId() !== null) {
            /** @var ?\App\Entities\EventBudget $budget */
            $budget = $budgetMapper->findById($tx->getEventBudgetId());
            $tx->setEventBudget($budget);
        }
        if ($tx->getSponsorshipId() !== null) {
            /** @var ?\App\Entities\Sponsorship $sp */
            $sp = $sponsorMapper->findById($tx->getSponsorshipId());
            $tx->setSponsorship($sp);
        }
        if ($tx->getExpenseClaimId() !== null) {
            /** @var ?\App\Entities\ExpenseClaim $claim */
            $claim = $claimMapper->findById($tx->getExpenseClaimId());
            $tx->setExpenseClaim($claim);
        }

        return $tx;
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Treasury ledger transactions cannot be deleted; record a reversing adjustment instead.');
    }
}
