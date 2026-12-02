<?php
/**
 * Sponsorship Entity
 *
 * Represents external cash or in-kind sponsor pledges, status, and
 * AES-256-GCM encrypted banking/contact metadata.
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

class Sponsorship extends BaseEntity
{
    public const VALID_TIERS = ['platinum', 'gold', 'silver', 'community'];
    public const VALID_TYPES = ['cash', 'in_kind'];
    public const VALID_STATUSES = ['pledged', 'partial', 'paid', 'in_kind_fulfilled', 'cancelled'];

    private int $societyAccountId = 0;
    private ?SocietyAccount $societyAccount = null;

    private ?int $eventBudgetId = null;
    private ?EventBudget $eventBudget = null;

    private string $sponsorCode = '';
    private string $organizationName = '';
    private string $tier = 'silver';
    private string $contributionType = 'cash';
    private ?string $mouReference = null;
    private string $pledgedAmount = '0.00';
    private string $inKindFulfilledAmount = '0.00';
    private string $paymentStatus = 'pledged';
    private ?string $dueDate = null;
    private ?string $liaisonName = null;
    private ?string $liaisonEmailMasked = null;
    private ?string $bankName = null;
    private ?string $bankAccountMasked = null;

    private ?string $sensitivePayloadCiphertext = null;
    private ?string $sensitivePayloadIv = null;
    private ?string $sensitivePayloadTag = null;
    private int $keyVersion = 1;

    private ?string $deliverablesNotes = null;
    private int $recordedByUserId = 0;

    public function getSocietyAccountId(): int
    {
        return $this->societyAccountId;
    }

    public function setSocietyAccountId(int $societyAccountId): void
    {
        $this->societyAccountId = $societyAccountId;
    }

    public function getSocietyAccount(): ?SocietyAccount
    {
        return $this->societyAccount;
    }

    public function setSocietyAccount(?SocietyAccount $societyAccount): void
    {
        $this->societyAccount = $societyAccount;
        if ($societyAccount !== null && $societyAccount->getId() !== null) {
            $this->societyAccountId = $societyAccount->getId();
        }
    }

    public function getEventBudgetId(): ?int
    {
        return $this->eventBudgetId;
    }

    public function setEventBudgetId(?int $eventBudgetId): void
    {
        $this->eventBudgetId = $eventBudgetId;
    }

    public function getEventBudget(): ?EventBudget
    {
        return $this->eventBudget;
    }

    public function setEventBudget(?EventBudget $eventBudget): void
    {
        $this->eventBudget = $eventBudget;
        $this->eventBudgetId = $eventBudget?->getId();
    }

    public function getSponsorCode(): string
    {
        return $this->sponsorCode;
    }

    public function setSponsorCode(string $sponsorCode): void
    {
        $this->sponsorCode = trim($sponsorCode);
    }

    public function getOrganizationName(): string
    {
        return $this->organizationName;
    }

    public function setOrganizationName(string $organizationName): void
    {
        $this->organizationName = trim($organizationName);
    }

    public function getTier(): string
    {
        return $this->tier;
    }

    public function setTier(string $tier): void
    {
        if (!in_array($tier, self::VALID_TIERS, true)) {
            throw new InvalidArgumentException('Invalid sponsorship tier.');
        }
        $this->tier = $tier;
    }

    public function getContributionType(): string
    {
        return $this->contributionType;
    }

    public function setContributionType(string $contributionType): void
    {
        if (!in_array($contributionType, self::VALID_TYPES, true)) {
            throw new InvalidArgumentException('Invalid sponsorship contribution type.');
        }
        $this->contributionType = $contributionType;
    }

    public function getMouReference(): ?string
    {
        return $this->mouReference;
    }

    public function setMouReference(?string $mouReference): void
    {
        $this->mouReference = $mouReference;
    }

    public function getPledgedAmount(): string
    {
        return $this->pledgedAmount;
    }

    public function setPledgedAmount(string|int $pledgedAmount): void
    {
        $norm = Money::normalize($pledgedAmount);
        if (Money::compare($norm, '0.00') <= 0) {
            throw new InvalidArgumentException('Pledged amount must be greater than zero.');
        }
        $this->pledgedAmount = $norm;
    }

    public function getInKindFulfilledAmount(): string
    {
        return $this->inKindFulfilledAmount;
    }

    public function setInKindFulfilledAmount(string|int $inKindFulfilledAmount): void
    {
        $norm = Money::normalize($inKindFulfilledAmount);
        if (Money::compare($norm, '0.00') < 0) {
            throw new InvalidArgumentException('In-kind fulfilled amount cannot be negative.');
        }
        $this->inKindFulfilledAmount = $norm;
    }

    public function getPaymentStatus(): string
    {
        return $this->paymentStatus;
    }

    public function setPaymentStatus(string $paymentStatus): void
    {
        if (!in_array($paymentStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid sponsorship payment status.');
        }
        $this->paymentStatus = $paymentStatus;
    }

    public function getDueDate(): ?string
    {
        return $this->dueDate;
    }

    public function setDueDate(?string $dueDate): void
    {
        $this->dueDate = $dueDate;
    }

    public function getLiaisonName(): ?string
    {
        return $this->liaisonName;
    }

    public function setLiaisonName(?string $liaisonName): void
    {
        $this->liaisonName = $liaisonName;
    }

    public function getLiaisonEmailMasked(): ?string
    {
        return $this->liaisonEmailMasked;
    }

    public function setLiaisonEmailMasked(?string $liaisonEmailMasked): void
    {
        $this->liaisonEmailMasked = $liaisonEmailMasked;
    }

    public function getBankName(): ?string
    {
        return $this->bankName;
    }

    public function setBankName(?string $bankName): void
    {
        $this->bankName = $bankName;
    }

    public function getBankAccountMasked(): ?string
    {
        return $this->bankAccountMasked;
    }

    public function setBankAccountMasked(?string $bankAccountMasked): void
    {
        $this->bankAccountMasked = $bankAccountMasked;
    }

    public function getSensitivePayloadCiphertext(): ?string
    {
        return $this->sensitivePayloadCiphertext;
    }

    public function setSensitivePayloadCiphertext(?string $ciphertext): void
    {
        $this->sensitivePayloadCiphertext = $ciphertext;
    }

    public function getSensitivePayloadIv(): ?string
    {
        return $this->sensitivePayloadIv;
    }

    public function setSensitivePayloadIv(?string $iv): void
    {
        $this->sensitivePayloadIv = $iv;
    }

    public function getSensitivePayloadTag(): ?string
    {
        return $this->sensitivePayloadTag;
    }

    public function setSensitivePayloadTag(?string $tag): void
    {
        $this->sensitivePayloadTag = $tag;
    }

    public function getKeyVersion(): int
    {
        return $this->keyVersion;
    }

    public function setKeyVersion(int $keyVersion): void
    {
        $this->keyVersion = max(1, $keyVersion);
    }

    public function hasEncryptedPayload(): bool
    {
        return $this->sensitivePayloadCiphertext !== null
            && $this->sensitivePayloadIv !== null
            && $this->sensitivePayloadTag !== null;
    }

    public function getDeliverablesNotes(): ?string
    {
        return $this->deliverablesNotes;
    }

    public function setDeliverablesNotes(?string $deliverablesNotes): void
    {
        $this->deliverablesNotes = $deliverablesNotes;
    }

    public function getRecordedByUserId(): int
    {
        return $this->recordedByUserId;
    }

    public function setRecordedByUserId(int $recordedByUserId): void
    {
        $this->recordedByUserId = $recordedByUserId;
    }
}
