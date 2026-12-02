<?php
/**
 * ReconciliationSignoff Entity
 *
 * Stores formal DSA sign-off metadata (Treasurer, President, Staff Advisor)
 * for consolidated or per-event financial reports. P&L numbers remain derived.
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

class ReconciliationSignoff extends BaseEntity
{
    public const VALID_STATUSES = ['draft', 'treasurer_signed', 'president_verified', 'advisor_endorsed'];

    private int $societyAccountId = 0;
    private ?SocietyAccount $societyAccount = null;

    private ?int $eventBudgetId = null;
    private ?EventBudget $eventBudget = null;

    private string $reportRef = '';
    private string $auditStatus = 'draft';
    private ?int $treasurerUserId = null;
    private ?string $treasurerNameSnapshot = null;
    private ?string $treasurerSignedAt = null;
    private ?int $presidentUserId = null;
    private ?string $presidentNameSnapshot = null;
    private ?string $presidentSignedAt = null;
    private ?int $advisorUserId = null;
    private ?string $advisorNameSnapshot = null;
    private ?string $advisorSignedAt = null;
    private ?string $notes = null;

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

    public function getReportRef(): string
    {
        return $this->reportRef;
    }

    public function setReportRef(string $reportRef): void
    {
        $this->reportRef = trim($reportRef);
    }

    public function getAuditStatus(): string
    {
        return $this->auditStatus;
    }

    public function setAuditStatus(string $auditStatus): void
    {
        if (!in_array($auditStatus, self::VALID_STATUSES, true)) {
            throw new InvalidArgumentException('Invalid reconciliation audit status.');
        }
        $this->auditStatus = $auditStatus;
    }

    public function getTreasurerUserId(): ?int
    {
        return $this->treasurerUserId;
    }

    public function setTreasurerUserId(?int $treasurerUserId): void
    {
        $this->treasurerUserId = $treasurerUserId;
    }

    public function getTreasurerNameSnapshot(): ?string
    {
        return $this->treasurerNameSnapshot;
    }

    public function setTreasurerNameSnapshot(?string $name): void
    {
        $this->treasurerNameSnapshot = $name;
    }

    public function getTreasurerSignedAt(): ?string
    {
        return $this->treasurerSignedAt;
    }

    public function setTreasurerSignedAt(?string $signedAt): void
    {
        $this->treasurerSignedAt = $signedAt;
    }

    public function getPresidentUserId(): ?int
    {
        return $this->presidentUserId;
    }

    public function setPresidentUserId(?int $presidentUserId): void
    {
        $this->presidentUserId = $presidentUserId;
    }

    public function getPresidentNameSnapshot(): ?string
    {
        return $this->presidentNameSnapshot;
    }

    public function setPresidentNameSnapshot(?string $name): void
    {
        $this->presidentNameSnapshot = $name;
    }

    public function getPresidentSignedAt(): ?string
    {
        return $this->presidentSignedAt;
    }

    public function setPresidentSignedAt(?string $signedAt): void
    {
        $this->presidentSignedAt = $signedAt;
    }

    public function getAdvisorUserId(): ?int
    {
        return $this->advisorUserId;
    }

    public function setAdvisorUserId(?int $advisorUserId): void
    {
        $this->advisorUserId = $advisorUserId;
    }

    public function getAdvisorNameSnapshot(): ?string
    {
        return $this->advisorNameSnapshot;
    }

    public function setAdvisorNameSnapshot(?string $name): void
    {
        $this->advisorNameSnapshot = $name;
    }

    public function getAdvisorSignedAt(): ?string
    {
        return $this->advisorSignedAt;
    }

    public function setAdvisorSignedAt(?string $signedAt): void
    {
        $this->advisorSignedAt = $signedAt;
    }

    public function getNotes(): ?string
    {
        return $this->notes;
    }

    public function setNotes(?string $notes): void
    {
        $this->notes = $notes;
    }
}
