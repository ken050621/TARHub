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
#[ORM\Table(name: 'clearance_api_logs')]
class ClearanceApiLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SocietyAccount::class)]
    #[ORM\JoinColumn(name: 'society_account_id', nullable: false, onDelete: 'CASCADE')]
    private SocietyAccount $societyAccount;

    #[ORM\Column(name: 'request_id', type: 'string', length: 64, unique: true)]
    private string $requestId;

    #[ORM\Column(name: 'external_event_id', type: 'integer', nullable: true)]
    private ?int $externalEventId = null;

    #[ORM\Column(name: 'requested_amount', type: 'decimal', precision: 12, scale: 2)]
    private string $requestedAmount;

    #[ORM\Column(name: 'available_balance_snapshot', type: 'decimal', precision: 12, scale: 2)]
    private string $availableBalanceSnapshot;

    #[ORM\Column(name: 'decision_status', type: 'string', length: 30)]
    private string $decisionStatus;

    #[ORM\Column(type: 'text')]
    private string $remarks;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        SocietyAccount $societyAccount,
        string $requestId,
        ?int $externalEventId,
        string $requestedAmount,
        string $availableBalanceSnapshot,
        string $decisionStatus,
        string $remarks,
    ) {
        $this->societyAccount = $societyAccount;
        $this->requestId = $requestId;
        $this->externalEventId = $externalEventId;
        $this->requestedAmount = $requestedAmount;
        $this->availableBalanceSnapshot = $availableBalanceSnapshot;
        $this->decisionStatus = $decisionStatus;
        $this->remarks = $remarks;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSocietyAccount(): SocietyAccount { return $this->societyAccount; }
    public function getRequestId(): string { return $this->requestId; }
    public function getExternalEventId(): ?int { return $this->externalEventId; }
    public function getRequestedAmount(): string { return $this->requestedAmount; }
    public function getAvailableBalanceSnapshot(): string { return $this->availableBalanceSnapshot; }
    public function getDecisionStatus(): string { return $this->decisionStatus; }
    public function getRemarks(): string { return $this->remarks; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
