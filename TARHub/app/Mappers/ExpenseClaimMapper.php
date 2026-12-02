<?php
/**
 * ExpenseClaim Data Mapper
 *
 * Maps `expense_claims` rows to ExpenseClaim entities, hydrates relationships
 * (EventBudget, BudgetLineItem, ClaimReceipts, ClaimStatusHistory), and
 * prepares status values for Stage 6 State Pattern integration.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\ExpenseClaim;
use Core\BaseEntity;
use Core\BaseMapper;
use InvalidArgumentException;
use LogicException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ExpenseClaimMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'expense_claims';
    }

    protected function hydrate(array $row): ExpenseClaim
    {
        $entity = new ExpenseClaim();
        $this->hydrateBaseFields($entity, $row);
        $entity->setClaimCode((string) $row['claim_code']);
        $entity->setEventBudgetId((int) $row['event_budget_id']);
        $entity->setBudgetLineItemId($row['budget_line_item_id'] !== null ? (int) $row['budget_line_item_id'] : null);
        $entity->setClaimantUserId((int) $row['claimant_user_id']);
        $entity->setClaimantNameSnapshot((string) $row['claimant_name_snapshot']);
        $entity->setClaimantStudentIdSnapshot($row['claimant_student_id_snapshot'] !== null ? (string) $row['claimant_student_id_snapshot'] : null);
        $entity->setTitle((string) $row['title']);
        $entity->setCategoryLabel((string) $row['category_label']);
        $entity->setAmount((string) $row['amount']);
        $entity->hydrateStatus((string) $row['status']);
        $entity->setCategoryOverrunWarning((bool) (int) $row['category_overrun_warning']);
        $entity->setPayoutBankName($row['payout_bank_name'] !== null ? (string) $row['payout_bank_name'] : null);
        $entity->setPayoutAccountMasked($row['payout_account_masked'] !== null ? (string) $row['payout_account_masked'] : null);
        $entity->setPayoutAccountCiphertext($row['payout_account_ciphertext'] !== null ? (string) $row['payout_account_ciphertext'] : null);
        $entity->setPayoutAccountIv($row['payout_account_iv'] !== null ? (string) $row['payout_account_iv'] : null);
        $entity->setPayoutAccountTag($row['payout_account_tag'] !== null ? (string) $row['payout_account_tag'] : null);
        $entity->setKeyVersion((int) $row['key_version']);
        $entity->setClaimantNote($row['claimant_note'] !== null ? (string) $row['claimant_note'] : null);
        $entity->setTreasurerRemarks($row['treasurer_remarks'] !== null ? (string) $row['treasurer_remarks'] : null);
        $entity->setReviewerUserId($row['reviewer_user_id'] !== null ? (int) $row['reviewer_user_id'] : null);
        $entity->setSubmittedAt($row['submitted_at'] !== null ? (string) $row['submitted_at'] : null);
        $entity->setReviewedAt($row['reviewed_at'] !== null ? (string) $row['reviewed_at'] : null);
        $entity->setReimbursedAt($row['reimbursed_at'] !== null ? (string) $row['reimbursed_at'] : null);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var ExpenseClaim $entity */
        $submittedAt = $entity->getSubmittedAt();
        if ($submittedAt === null || trim($submittedAt) === '') {
            $submittedAt = date('Y-m-d H:i:s');
            $entity->setSubmittedAt($submittedAt);
        }

        return [
            'claim_code'                   => $entity->getClaimCode(),
            'event_budget_id'              => $entity->getEventBudgetId(),
            'budget_line_item_id'          => $entity->getBudgetLineItemId(),
            'claimant_user_id'             => $entity->getClaimantUserId(),
            'claimant_name_snapshot'       => $entity->getClaimantNameSnapshot(),
            'claimant_student_id_snapshot' => $entity->getClaimantStudentIdSnapshot(),
            'title'                        => $entity->getTitle(),
            'category_label'               => $entity->getCategoryLabel(),
            'amount'                       => $entity->getAmount(),
            'status'                       => $entity->getStatus(),
            'category_overrun_warning'     => $entity->hasCategoryOverrunWarning() ? 1 : 0,
            'payout_bank_name'             => $entity->getPayoutBankName(),
            'payout_account_masked'        => $entity->getPayoutAccountMasked(),
            'payout_account_ciphertext'    => $entity->getPayoutAccountCiphertext(),
            'payout_account_iv'            => $entity->getPayoutAccountIv(),
            'payout_account_tag'           => $entity->getPayoutAccountTag(),
            'key_version'                  => $entity->getKeyVersion(),
            'claimant_note'                => $entity->getClaimantNote(),
            'treasurer_remarks'            => $entity->getTreasurerRemarks(),
            'reviewer_user_id'             => $entity->getReviewerUserId(),
            'submitted_at'                 => $submittedAt,
            'reviewed_at'                  => $entity->getReviewedAt(),
            'reimbursed_at'                => $entity->getReimbursedAt(),
        ];
    }

    /**
     * @return array<int, ExpenseClaim>
     */
    public function findByEventBudgetId(int $eventBudgetId): array
    {
        return $this->findWhere('`event_budget_id` = :ebid', ['ebid' => $eventBudgetId], 'submitted_at DESC, id DESC');
    }

    /**
     * @return array<int, ExpenseClaim>
     */
    public function findByStatus(string $status): array
    {
        return $this->findWhere('`status` = :status', ['status' => $status], 'submitted_at DESC, id DESC');
    }

    public function loadRelationships(
        ExpenseClaim $claim,
        EventBudgetMapper $budgetMapper,
        BudgetLineItemMapper $lineMapper,
        ClaimReceiptMapper $receiptMapper,
        ?ClaimStatusHistoryMapper $historyMapper = null
    ): ExpenseClaim {
        /** @var ?\App\Entities\EventBudget $budget */
        $budget = $budgetMapper->findById($claim->getEventBudgetId());
        $claim->setEventBudget($budget);

        $lineId = $claim->getBudgetLineItemId();
        if ($lineId !== null) {
            /** @var ?\App\Entities\BudgetLineItem $line */
            $line = $lineMapper->findById($lineId);
            $claim->setBudgetLineItem($line);
        }

        $claimId = $claim->getId();
        if ($claimId !== null) {
            $receipts = $receiptMapper->findByExpenseClaimId($claimId);
            foreach ($receipts as $receipt) {
                $receipt->setExpenseClaim($claim);
            }
            $claim->setReceipts($receipts);

            if ($historyMapper !== null) {
                $history = $historyMapper->findByExpenseClaimId($claimId);
                foreach ($history as $entry) {
                    $entry->setExpenseClaim($claim);
                }
                $claim->setStatusHistory($history);
            }
        }

        return $claim;
    }

    /**
     * Lock and re-hydrate the ExpenseClaim row inside an active transaction,
     * bypassing any potentially stale in-memory identity-map copy.
     */
    public function findByIdForUpdate(int $id): ?ExpenseClaim
    {
        if (!$this->db->inTransaction()) {
            throw new LogicException('findByIdForUpdate() must be executed inside an active database transaction.');
        }

        unset($this->identityMap[$id]);
        $sql = 'SELECT * FROM `expense_claims` WHERE `id` = :id LIMIT 1 FOR UPDATE';
        $stmt = $this->execute($sql, ['id' => $id]);
        $row = $stmt->fetch();

        if ($row === false) {
            return null;
        }

        /** @var ExpenseClaim $entity */
        $entity = $this->registerInIdentityMap($this->hydrate($row));
        return $entity;
    }

    /**
     * Update an ExpenseClaim conditionally matching its expected prior status
     * and assert exactly one database row was modified.
     */
    public function updateWithExpectedStatus(ExpenseClaim $entity, string $expectedFromStatus): bool
    {
        if (!$entity->isPersisted()) {
            throw new InvalidArgumentException('Cannot update an unpersisted ExpenseClaim without an ID.');
        }
        if ($entity->getStatus() === $expectedFromStatus) {
            throw new InvalidArgumentException('Transition update requires a different target status.');
        }

        $data = $this->extract($entity);
        $assignments = [];
        $params = [
            '_pk_id'           => $entity->getId(),
            '_expected_status' => $expectedFromStatus,
        ];

        foreach ($data as $col => $value) {
            $assignments[] = sprintf('`%s` = :%s', $col, $col);
            $params[$col] = $value;
        }

        $sql = sprintf(
            'UPDATE `expense_claims` SET %s WHERE `id` = :_pk_id AND `status` = :_expected_status',
            implode(', ', $assignments)
        );

        $stmt = $this->execute($sql, $params);
        if ($stmt->rowCount() !== 1) {
            unset($this->identityMap[(int) $entity->getId()]);
            throw new RuntimeException('Concurrent claim transition detected: zero rows matched expected status.');
        }

        $this->registerInIdentityMap($entity);
        return true;
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Submitted expense claims cannot be hard-deleted; use rejection workflow instead.');
    }
}
