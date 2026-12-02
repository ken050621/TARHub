<?php
/**
 * SocietyAccount Entity
 *
 * Represents a student society's treasury pool for an academic term.
 * Independent of PDO; relationships are hydrated by SocietyAccountMapper.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;
use Core\Money;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class SocietyAccount extends BaseEntity
{
    public const STATUS_ACTIVE = 'active';
    public const STATUS_CLOSED = 'closed';

    private int $externalSocietyId = 0;
    private string $societyCode = '';
    private string $societyName = '';
    private string $academicTerm = '';
    private string $openingBalance = '0.00';
    private string $semesterPoolCap = '0.00';
    private string $status = self::STATUS_ACTIVE;

    /** @var array<int, EventBudget>|null */
    private ?array $eventBudgets = null;

    /** @var array<int, Sponsorship>|null */
    private ?array $sponsorships = null;

    /** @var array<int, TreasuryTransaction>|null */
    private ?array $transactions = null;

    public function getExternalSocietyId(): int
    {
        return $this->externalSocietyId;
    }

    public function setExternalSocietyId(int $externalSocietyId): void
    {
        $this->externalSocietyId = $externalSocietyId;
    }

    public function getSocietyCode(): string
    {
        return $this->societyCode;
    }

    public function setSocietyCode(string $societyCode): void
    {
        $this->societyCode = trim($societyCode);
    }

    public function getSocietyName(): string
    {
        return $this->societyName;
    }

    public function setSocietyName(string $societyName): void
    {
        $this->societyName = trim($societyName);
    }

    public function getAcademicTerm(): string
    {
        return $this->academicTerm;
    }

    public function setAcademicTerm(string $academicTerm): void
    {
        $this->academicTerm = trim($academicTerm);
    }

    public function getOpeningBalance(): string
    {
        return $this->openingBalance;
    }

    public function setOpeningBalance(string|int $openingBalance): void
    {
        $norm = Money::normalize($openingBalance);
        if (Money::compare($norm, '0.00') < 0) {
            throw new InvalidArgumentException('Opening balance cannot be negative.');
        }
        $this->openingBalance = $norm;
    }

    public function getSemesterPoolCap(): string
    {
        return $this->semesterPoolCap;
    }

    public function setSemesterPoolCap(string|int $semesterPoolCap): void
    {
        $norm = Money::normalize($semesterPoolCap);
        if (Money::compare($norm, '0.00') < 0) {
            throw new InvalidArgumentException('Semester pool cap cannot be negative.');
        }
        $this->semesterPoolCap = $norm;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        if (!in_array($status, [self::STATUS_ACTIVE, self::STATUS_CLOSED], true)) {
            throw new InvalidArgumentException('Invalid society account status.');
        }
        $this->status = $status;
    }

    /**
     * @return array<int, EventBudget>|null
     */
    public function getEventBudgets(): ?array
    {
        return $this->eventBudgets;
    }

    /**
     * @param array<int, EventBudget> $eventBudgets
     */
    public function setEventBudgets(array $eventBudgets): void
    {
        $this->eventBudgets = $eventBudgets;
    }

    /**
     * @return array<int, Sponsorship>|null
     */
    public function getSponsorships(): ?array
    {
        return $this->sponsorships;
    }

    /**
     * @param array<int, Sponsorship> $sponsorships
     */
    public function setSponsorships(array $sponsorships): void
    {
        $this->sponsorships = $sponsorships;
    }

    /**
     * @return array<int, TreasuryTransaction>|null
     */
    public function getTransactions(): ?array
    {
        return $this->transactions;
    }

    /**
     * @param array<int, TreasuryTransaction> $transactions
     */
    public function setTransactions(array $transactions): void
    {
        $this->transactions = $transactions;
    }
}
