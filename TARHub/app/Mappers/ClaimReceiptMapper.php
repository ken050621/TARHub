<?php
/**
 * ClaimReceipt Data Mapper
 *
 * Maps `claim_receipts` rows to ClaimReceipt entities, preserving demo
 * placeholder flags (`is_demo_placeholder`) and nullable `stored_filename`.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Mappers;

use App\Entities\ClaimReceipt;
use Core\BaseEntity;
use Core\BaseMapper;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ClaimReceiptMapper extends BaseMapper
{
    protected function getTableName(): string
    {
        return 'claim_receipts';
    }

    protected function hydrate(array $row): ClaimReceipt
    {
        $entity = new ClaimReceipt();
        $this->hydrateBaseFields($entity, $row);
        $entity->setExpenseClaimId((int) $row['expense_claim_id']);
        $entity->setStoredFilename($row['stored_filename'] !== null ? (string) $row['stored_filename'] : null);
        $entity->setOriginalFilename((string) $row['original_filename']);
        $entity->setMimeType((string) $row['mime_type']);
        $entity->setFileSizeBytes((int) $row['file_size_bytes']);
        $entity->setSha256Checksum((string) $row['sha256_checksum']);
        $entity->setMerchantName($row['merchant_name'] !== null ? (string) $row['merchant_name'] : null);
        $entity->setInvoiceNumber($row['invoice_number'] !== null ? (string) $row['invoice_number'] : null);
        $entity->setInvoiceDate($row['invoice_date'] !== null ? (string) $row['invoice_date'] : null);
        $entity->setIsActive((bool) (int) $row['is_active']);
        $entity->setIsDemoPlaceholder((bool) (int) $row['is_demo_placeholder']);
        $entity->setUploadedByUserId((int) $row['uploaded_by_user_id']);
        $entity->setUploadedAt($row['uploaded_at'] !== null ? (string) $row['uploaded_at'] : null);

        return $entity;
    }

    protected function extract(BaseEntity $entity): array
    {
        /** @var ClaimReceipt $entity */
        return [
            'expense_claim_id'    => $entity->getExpenseClaimId(),
            'stored_filename'     => $entity->getStoredFilename(),
            'original_filename'   => $entity->getOriginalFilename(),
            'mime_type'           => $entity->getMimeType(),
            'file_size_bytes'     => $entity->getFileSizeBytes(),
            'sha256_checksum'     => $entity->getSha256Checksum(),
            'merchant_name'       => $entity->getMerchantName(),
            'invoice_number'      => $entity->getInvoiceNumber(),
            'invoice_date'        => $entity->getInvoiceDate(),
            'is_active'           => $entity->isActive() ? 1 : 0,
            'is_demo_placeholder' => $entity->isDemoPlaceholder() ? 1 : 0,
            'uploaded_by_user_id' => $entity->getUploadedByUserId(),
        ];
    }

    /**
     * @return array<int, ClaimReceipt>
     */
    public function findByExpenseClaimId(int $expenseClaimId): array
    {
        return $this->findWhere(
            '`expense_claim_id` = :cid',
            ['cid' => $expenseClaimId],
            'is_active DESC, uploaded_at DESC, id DESC'
        );
    }

    public function deleteById(int $id): bool
    {
        throw new LogicException('Receipt metadata records cannot be deleted; mark is_active = 0 instead.');
    }
}
