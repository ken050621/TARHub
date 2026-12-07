<?php
declare(strict_types=1);

namespace App\Entities;

use Core\BaseEntity;
use Core\Money;
use InvalidArgumentException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class EventProposal extends BaseEntity
{
    public const STAGE_ADVISOR = 'pending_society_advisor';
    public const STAGE_FINANCE = 'pending_finance';
    public const STAGE_HEP = 'pending_student_affairs';
    public const STATUS_APPROVED = 'approved';
    public const STATUS_REJECTED = 'rejected';

    private int $societyAccountId = 0;
    private ?SocietyAccount $societyAccount = null;
    private string $requestId = '';
    private int $proposerUserId = 0;
    private string $proposerName = '';
    private string $title = '';
    private string $description = '';
    private string $eventDate = '';
    private string $venue = '';
    private int $expectedAttendance = 0;
    private string $requestedAmount = '0.00';
    private string $status = self::STAGE_ADVISOR;
    private ?string $statusTimestamp = null;
    private ?string $clearanceRequestId = null;
    private ?string $clearanceRequestTimestamp = null;
    private ?string $clearanceDecision = null;
    private ?string $clearanceResponseTimestamp = null;
    /** @var array<int, EventProposalApproval>|null */
    private ?array $approvals = null;

    public function getSocietyAccountId(): int { return $this->societyAccountId; }
    public function setSocietyAccountId(int $id): void { $this->societyAccountId = $id; }
    public function getSocietyAccount(): ?SocietyAccount { return $this->societyAccount; }
    public function setSocietyAccount(?SocietyAccount $account): void
    {
        $this->societyAccount = $account;
        if ($account?->getId() !== null) {
            $this->societyAccountId = $account->getId();
        }
    }
    public function getRequestId(): string { return $this->requestId; }
    public function setRequestId(string $value): void { $this->requestId = $value; }
    public function getProposerUserId(): int { return $this->proposerUserId; }
    public function setProposerUserId(int $value): void { $this->proposerUserId = $value; }
    public function getProposerName(): string { return $this->proposerName; }
    public function setProposerName(string $value): void { $this->proposerName = trim($value); }
    public function getTitle(): string { return $this->title; }
    public function setTitle(string $value): void { $this->title = trim($value); }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $value): void { $this->description = trim($value); }
    public function getEventDate(): string { return $this->eventDate; }
    public function setEventDate(string $value): void { $this->eventDate = $value; }
    public function getVenue(): string { return $this->venue; }
    public function setVenue(string $value): void { $this->venue = trim($value); }
    public function getExpectedAttendance(): int { return $this->expectedAttendance; }
    public function setExpectedAttendance(int $value): void { $this->expectedAttendance = $value; }
    public function getRequestedAmount(): string { return $this->requestedAmount; }
    public function setRequestedAmount(string|int $value): void { $this->requestedAmount = Money::normalize($value); }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $value): void
    {
        if (!in_array($value, [self::STAGE_ADVISOR, self::STAGE_FINANCE, self::STAGE_HEP, self::STATUS_APPROVED, self::STATUS_REJECTED], true)) {
            throw new InvalidArgumentException('Invalid event proposal status.');
        }
        $this->status = $value;
    }
    public function getStatusTimestamp(): ?string { return $this->statusTimestamp; }
    public function setStatusTimestamp(?string $value): void { $this->statusTimestamp = $value; }
    public function getClearanceRequestId(): ?string { return $this->clearanceRequestId; }
    public function setClearanceRequestId(?string $value): void { $this->clearanceRequestId = $value; }
    public function getClearanceRequestTimestamp(): ?string { return $this->clearanceRequestTimestamp; }
    public function setClearanceRequestTimestamp(?string $value): void { $this->clearanceRequestTimestamp = $value; }
    public function getClearanceDecision(): ?string { return $this->clearanceDecision; }
    public function setClearanceDecision(?string $value): void { $this->clearanceDecision = $value; }
    public function getClearanceResponseTimestamp(): ?string { return $this->clearanceResponseTimestamp; }
    public function setClearanceResponseTimestamp(?string $value): void { $this->clearanceResponseTimestamp = $value; }
    /** @return array<int, EventProposalApproval>|null */
    public function getApprovals(): ?array { return $this->approvals; }
    /** @param array<int, EventProposalApproval> $approvals */
    public function setApprovals(array $approvals): void { $this->approvals = $approvals; }
}
