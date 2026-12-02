<?php
/**
 * ClearanceApiLog Entity
 *
 * Represents an audit log record for Module 2 Financial Clearance API requests.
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

class ClearanceApiLog extends BaseEntity
{
    public const VALID_DECISIONS = [
        'approved',
        'insufficient_funds',
        'invalid_request',
        'society_not_found',
        'error',
    ];

    private string $requestId = '';
    private string $requestTimestamp = '';
    private ?int $societyAccountId = null;
    private ?SocietyAccount $societyAccount = null;
    private int $externalSocietyId = 0;
    private ?int $externalEventId = null;
    private string $requestedAmount = '0.00';
    private ?string $availableBalanceSnapshot = null;
    private string $decisionStatus = 'approved';
    private string $responseStatus = '';
    private string $responseTimestamp = '';
    private string $callerModule = 'module2';
    private ?string $remarks = null;

    public function getRequestId(): string
    {
        return $this->requestId;
    }

    public function setRequestId(string $requestId): void
    {
        $this->requestId = trim($requestId);
    }

    public function getRequestTimestamp(): string
    {
        return $this->requestTimestamp;
    }

    public function setRequestTimestamp(string $requestTimestamp): void
    {
        $this->requestTimestamp = $requestTimestamp;
    }

    public function getSocietyAccountId(): ?int
    {
        return $this->societyAccountId;
    }

    public function setSocietyAccountId(?int $societyAccountId): void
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
        $this->societyAccountId = $societyAccount?->getId();
    }

    public function getExternalSocietyId(): int
    {
        return $this->externalSocietyId;
    }

    public function setExternalSocietyId(int $externalSocietyId): void
    {
        $this->externalSocietyId = $externalSocietyId;
    }

    public function getExternalEventId(): ?int
    {
        return $this->externalEventId;
    }

    public function setExternalEventId(?int $externalEventId): void
    {
        $this->externalEventId = $externalEventId;
    }

    public function getRequestedAmount(): string
    {
        return $this->requestedAmount;
    }

    public function setRequestedAmount(string|int $requestedAmount): void
    {
        $norm = Money::normalize($requestedAmount);
        if (Money::compare($norm, '0.00') < 0) {
            throw new InvalidArgumentException('Requested amount cannot be negative.');
        }
        $this->requestedAmount = $norm;
    }

    public function getAvailableBalanceSnapshot(): ?string
    {
        return $this->availableBalanceSnapshot;
    }

    public function setAvailableBalanceSnapshot(string|int|null $balance): void
    {
        $this->availableBalanceSnapshot = $balance === null ? null : Money::normalize($balance);
    }

    public function getDecisionStatus(): string
    {
        return $this->decisionStatus;
    }

    public function setDecisionStatus(string $decisionStatus): void
    {
        if (!in_array($decisionStatus, self::VALID_DECISIONS, true)) {
            throw new InvalidArgumentException('Invalid clearance decision status.');
        }
        $this->decisionStatus = $decisionStatus;
    }

    public function getResponseStatus(): string
    {
        return $this->responseStatus;
    }

    public function setResponseStatus(string $responseStatus): void
    {
        $this->responseStatus = trim($responseStatus);
    }

    public function getResponseTimestamp(): string
    {
        return $this->responseTimestamp;
    }

    public function setResponseTimestamp(string $responseTimestamp): void
    {
        $this->responseTimestamp = $responseTimestamp;
    }

    public function getCallerModule(): string
    {
        return $this->callerModule;
    }

    public function setCallerModule(string $callerModule): void
    {
        $this->callerModule = trim($callerModule);
    }

    public function getRemarks(): ?string
    {
        return $this->remarks;
    }

    public function setRemarks(?string $remarks): void
    {
        $this->remarks = $remarks;
    }
}
