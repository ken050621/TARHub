<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Entity\Ticketing;

use App\Entity\Proposal\Event;
use App\Repository\PromoCodeRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: PromoCodeRepository::class)]
#[ORM\Table(name: 'promo_codes')]
#[ORM\UniqueConstraint(name: 'uniq_event_promo', columns: ['event_id', 'code'])]
class PromoCode
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\Column(type: 'string', length: 40)]
    private string $code;

    #[ORM\Column(name: 'discount_percent', type: 'integer')]
    private int $discountPercent;

    #[ORM\Column(name: 'max_uses', type: 'integer')]
    private int $maxUses;

    #[ORM\Column(name: 'used_count', type: 'integer')]
    private int $usedCount = 0;

    #[ORM\Column(name: 'reserved_count', type: 'integer')]
    private int $reservedCount = 0;

    #[ORM\Column(name: 'expires_at', type: 'datetime_immutable')]
    private DateTimeImmutable $expiresAt;

    public function __construct(Event $event, string $code, int $discountPercent, int $maxUses, DateTimeImmutable $expiresAt)
    {
        $this->event = $event;
        $this->code = strtoupper(trim($code));
        $this->discountPercent = max(1, min(90, $discountPercent));
        $this->maxUses = max(1, $maxUses);
        $this->expiresAt = $expiresAt;
    }

    public function getId(): ?int { return $this->id; }
    public function getEvent(): Event { return $this->event; }
    public function getCode(): string { return $this->code; }
    public function getDiscountPercent(): int { return $this->discountPercent; }
    public function getMaxUses(): int { return $this->maxUses; }
    public function getUsedCount(): int { return $this->usedCount; }
    public function getReservedCount(): int { return $this->reservedCount; }
    public function getAvailableUses(): int
    {
        return max(0, $this->maxUses - $this->usedCount - $this->reservedCount);
    }

    public function isDeletable(): bool
    {
        return $this->usedCount === 0 && $this->reservedCount === 0;
    }

    public function resolveStatus(DateTimeImmutable $now): string
    {
        if ($this->expiresAt < $now) {
            return 'expired';
        }
        if ($this->getAvailableUses() === 0) {
            return 'exhausted';
        }
        return 'active';
    }

    public function canReserve(DateTimeImmutable $now): bool
    {
        return $this->usedCount + $this->reservedCount < $this->maxUses && $this->expiresAt >= $now;
    }
    public function reserve(): void { $this->reservedCount++; }
    public function consumeReservation(): void
    {
        $this->reservedCount = max(0, $this->reservedCount - 1);
        $this->usedCount++;
    }
    public function releaseReservation(): void
    {
        $this->reservedCount = max(0, $this->reservedCount - 1);
    }
    public function getExpiresAt(): DateTimeImmutable { return $this->expiresAt; }
}
