<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Entity\Ticketing;

use App\Core\Clock;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'tickets')]
class Ticket
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Registration::class)]
    #[ORM\JoinColumn(name: 'registration_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private Registration $registration;

    #[ORM\Column(type: 'string', length: 64)]
    private string $nonce;

    #[ORM\Column(name: 'signed_payload', type: 'text')]
    private string $signedPayload = '';

    #[ORM\Column(name: 'is_valid', type: 'boolean')]
    private bool $isValid = true;

    #[ORM\Column(name: 'checked_in', type: 'boolean')]
    private bool $checkedIn = false;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Registration $registration, string $nonce)
    {
        $this->registration = $registration;
        $this->nonce = $nonce;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getRegistration(): Registration { return $this->registration; }
    public function getNonce(): string { return $this->nonce; }
    public function getSignedPayload(): string { return $this->signedPayload; }
    public function setSignedPayload(string $payload): void { $this->signedPayload = $payload; }
    public function isValid(): bool { return $this->isValid; }
    public function invalidate(): void { $this->isValid = false; }
    public function isCheckedIn(): bool { return $this->checkedIn; }
    public function markCheckedIn(): void { $this->checkedIn = true; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
