<?php
/**
 * ClaimReceipt Entity
 *
 * Represents receipt/invoice attachment metadata linked to an ExpenseClaim,
 * distinguishing physical files in storage/receipts/ from metadata-only
 * demo placeholder records.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ClaimReceipt extends BaseEntity
{
    public const ALLOWED_MIME_TYPES = ['application/pdf', 'image/jpeg', 'image/png'];
    public const MAX_SIZE_BYTES = 5242880;

    private int $expenseClaimId = 0;
    private ?ExpenseClaim $expenseClaim = null;

    private ?string $storedFilename = null;
    private string $originalFilename = '';
    private string $mimeType = 'application/pdf';
    private int $fileSizeBytes = 0;
    private string $sha256Checksum = '';
    private ?string $merchantName = null;
    private ?string $invoiceNumber = null;
    private ?string $invoiceDate = null;
    private bool $isActive = true;
    private bool $isDemoPlaceholder = false;
    private int $uploadedByUserId = 0;
    private ?string $uploadedAt = null;

    public function getExpenseClaimId(): int
    {
        return $this->expenseClaimId;
    }

    public function setExpenseClaimId(int $expenseClaimId): void
    {
        $this->expenseClaimId = $expenseClaimId;
    }

    public function getExpenseClaim(): ?ExpenseClaim
    {
        return $this->expenseClaim;
    }

    public function setExpenseClaim(?ExpenseClaim $expenseClaim): void
    {
        $this->expenseClaim = $expenseClaim;
        if ($expenseClaim !== null && $expenseClaim->getId() !== null) {
            $this->expenseClaimId = $expenseClaim->getId();
        }
    }

    public function getStoredFilename(): ?string
    {
        return $this->storedFilename;
    }

    public function setStoredFilename(?string $storedFilename): void
    {
        $this->storedFilename = $storedFilename;
    }

    public function getOriginalFilename(): string
    {
        return $this->originalFilename;
    }

    public function setOriginalFilename(string $originalFilename): void
    {
        $this->originalFilename = trim($originalFilename);
    }

    public function getMimeType(): string
    {
        return $this->mimeType;
    }

    public function setMimeType(string $mimeType): void
    {
        if (!in_array($mimeType, self::ALLOWED_MIME_TYPES, true)) {
            throw new InvalidArgumentException('Unsupported receipt MIME type.');
        }
        $this->mimeType = $mimeType;
    }

    public function getFileSizeBytes(): int
    {
        return $this->fileSizeBytes;
    }

    public function setFileSizeBytes(int $fileSizeBytes): void
    {
        if ($fileSizeBytes <= 0 || $fileSizeBytes > self::MAX_SIZE_BYTES) {
            throw new InvalidArgumentException('Receipt file size is outside allowed bounds.');
        }
        $this->fileSizeBytes = $fileSizeBytes;
    }

    public function getSha256Checksum(): string
    {
        return $this->sha256Checksum;
    }

    public function setSha256Checksum(string $sha256Checksum): void
    {
        $this->sha256Checksum = strtolower(trim($sha256Checksum));
    }

    public function getMerchantName(): ?string
    {
        return $this->merchantName;
    }

    public function setMerchantName(?string $merchantName): void
    {
        $this->merchantName = $merchantName;
    }

    public function getInvoiceNumber(): ?string
    {
        return $this->invoiceNumber;
    }

    public function setInvoiceNumber(?string $invoiceNumber): void
    {
        $this->invoiceNumber = $invoiceNumber;
    }

    public function getInvoiceDate(): ?string
    {
        return $this->invoiceDate;
    }

    public function setInvoiceDate(?string $invoiceDate): void
    {
        $this->invoiceDate = $invoiceDate;
    }

    public function isActive(): bool
    {
        return $this->isActive;
    }

    public function setIsActive(bool $isActive): void
    {
        $this->isActive = $isActive;
    }

    public function isDemoPlaceholder(): bool
    {
        return $this->isDemoPlaceholder;
    }

    public function setIsDemoPlaceholder(bool $isDemoPlaceholder): void
    {
        $this->isDemoPlaceholder = $isDemoPlaceholder;
    }

    public function isPhysicalFileAvailable(): bool
    {
        return !$this->isDemoPlaceholder
            && $this->storedFilename !== null
            && $this->storedFilename !== '';
    }

    public function getUploadedByUserId(): int
    {
        return $this->uploadedByUserId;
    }

    public function setUploadedByUserId(int $uploadedByUserId): void
    {
        $this->uploadedByUserId = $uploadedByUserId;
    }

    public function getUploadedAt(): ?string
    {
        return $this->uploadedAt;
    }

    public function setUploadedAt(?string $uploadedAt): void
    {
        $this->uploadedAt = $uploadedAt;
    }
}
