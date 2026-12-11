<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use App\Core\Clock;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'claim_receipts')]
class ClaimReceipt
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: ExpenseClaim::class)]
    #[ORM\JoinColumn(name: 'expense_claim_id', nullable: false, onDelete: 'CASCADE')]
    private ExpenseClaim $expenseClaim;

    #[ORM\Column(name: 'original_filename', type: 'string', length: 180)]
    private string $originalFilename;

    #[ORM\Column(name: 'stored_filename', type: 'string', length: 120, unique: true)]
    private string $storedFilename;

    #[ORM\Column(name: 'mime_type', type: 'string', length: 60)]
    private string $mimeType;

    #[ORM\Column(name: 'file_size_bytes', type: 'integer')]
    private int $fileSizeBytes;

    #[ORM\Column(name: 'sha256_checksum', type: 'string', length: 64)]
    private string $sha256Checksum;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        ExpenseClaim $expenseClaim,
        string $originalFilename,
        string $storedFilename,
        string $mimeType,
        int $fileSizeBytes,
        string $sha256Checksum,
    ) {
        $this->expenseClaim = $expenseClaim;
        $this->originalFilename = $originalFilename;
        $this->storedFilename = $storedFilename;
        $this->mimeType = $mimeType;
        $this->fileSizeBytes = $fileSizeBytes;
        $this->sha256Checksum = $sha256Checksum;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getExpenseClaim(): ExpenseClaim { return $this->expenseClaim; }
    public function getOriginalFilename(): string { return $this->originalFilename; }
    public function getStoredFilename(): string { return $this->storedFilename; }
    public function getMimeType(): string { return $this->mimeType; }
    public function getFileSizeBytes(): int { return $this->fileSizeBytes; }
    public function getSha256Checksum(): string { return $this->sha256Checksum; }
}
