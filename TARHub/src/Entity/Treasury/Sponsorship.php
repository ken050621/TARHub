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
#[ORM\Table(name: 'sponsorships')]
class Sponsorship
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SocietyAccount::class)]
    #[ORM\JoinColumn(name: 'society_account_id', nullable: false, onDelete: 'CASCADE')]
    private SocietyAccount $societyAccount;

    #[ORM\ManyToOne(targetEntity: EventBudget::class)]
    #[ORM\JoinColumn(name: 'event_budget_id', nullable: true, onDelete: 'SET NULL')]
    private ?EventBudget $eventBudget = null;

    #[ORM\Column(name: 'sponsor_code', type: 'string', length: 40, unique: true)]
    private string $sponsorCode;

    #[ORM\Column(name: 'sponsor_name', type: 'string', length: 150)]
    private string $sponsorName;

    #[ORM\Column(name: 'sponsorship_type', type: 'string', length: 20)]
    private string $sponsorshipType;

    #[ORM\Column(name: 'pledged_amount', type: 'decimal', precision: 12, scale: 2)]
    private string $pledgedAmount;

    #[ORM\Column(name: 'received_amount', type: 'decimal', precision: 12, scale: 2)]
    private string $receivedAmount = '0.00';

    #[ORM\Column(type: 'string', length: 20)]
    private string $status = 'pledged';

    #[ORM\Column(name: 'liaison_email_masked', type: 'string', length: 120)]
    private string $liaisonEmailMasked;

    #[ORM\Column(name: 'liaison_email_enc', type: 'text')]
    private string $liaisonEmailEncrypted;

    #[ORM\Column(name: 'bank_account_masked', type: 'string', length: 60)]
    private string $bankAccountMasked;

    #[ORM\Column(name: 'bank_account_enc', type: 'text')]
    private string $bankAccountEncrypted;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        SocietyAccount $societyAccount,
        ?EventBudget $eventBudget,
        string $sponsorCode,
        string $sponsorName,
        string $sponsorshipType,
        string $pledgedAmount,
        string $liaisonEmailMasked,
        string $liaisonEmailEncrypted,
        string $bankAccountMasked,
        string $bankAccountEncrypted,
    ) {
        $this->societyAccount = $societyAccount;
        $this->eventBudget = $eventBudget;
        $this->sponsorCode = $sponsorCode;
        $this->sponsorName = $sponsorName;
        $this->sponsorshipType = $sponsorshipType;
        $this->pledgedAmount = $pledgedAmount;
        $this->liaisonEmailMasked = $liaisonEmailMasked;
        $this->liaisonEmailEncrypted = $liaisonEmailEncrypted;
        $this->bankAccountMasked = $bankAccountMasked;
        $this->bankAccountEncrypted = $bankAccountEncrypted;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSocietyAccount(): SocietyAccount { return $this->societyAccount; }
    public function getEventBudget(): ?EventBudget { return $this->eventBudget; }
    public function getSponsorCode(): string { return $this->sponsorCode; }
    public function getSponsorName(): string { return $this->sponsorName; }
    public function getSponsorshipType(): string { return $this->sponsorshipType; }
    public function getPledgedAmount(): string { return $this->pledgedAmount; }
    public function getReceivedAmount(): string { return $this->receivedAmount; }
    public function setReceivedAmount(string $amount): void { $this->receivedAmount = $amount; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getLiaisonEmailMasked(): string { return $this->liaisonEmailMasked; }
    public function getLiaisonEmailEncrypted(): string { return $this->liaisonEmailEncrypted; }
    public function getBankAccountMasked(): string { return $this->bankAccountMasked; }
    public function getBankAccountEncrypted(): string { return $this->bankAccountEncrypted; }
}
