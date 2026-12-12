<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 - Promo Code Response DTO)
 */

namespace App\DTO\Response;

use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use App\Pattern\Strategy\PromoCodePricingStrategy;
use App\Utils\MoneyMath;
use DateTimeImmutable;

final readonly class PromoCodeResponseDTO
{
    public function __construct(
        public int $id,
        public int $eventId,
        public string $code,
        public int $discountPercent,
        public int $maxUses,
        public int $usedCount,
        public int $reservedCount,
        public int $availableUses,
        public int $usagePercent,
        public string $expiresAt,
        public string $expiresAtDisplay,
        public string $status,
        public bool $deletable,
        public string $basePrice,
        public string $discountedPrice,
        public string $savingsAmount,
    ) {
    }

    public static function fromEntity(
        PromoCode $promo,
        Event $event,
        PromoCodePricingStrategy $strategy,
        DateTimeImmutable $now,
        string $effectiveBasePrice,
    ): self {
        $discounted = $strategy->calculate($event, $promo);
        $savings = MoneyMath::sub($effectiveBasePrice, $discounted);
        $allocated = $promo->getUsedCount() + $promo->getReservedCount();
        $max = $promo->getMaxUses();
        $usagePct = $max > 0 ? min(100, (int) round(($allocated / $max) * 100)) : 0;

        return new self(
            id: (int) ($promo->getId() ?? 0),
            eventId: (int) ($event->getId() ?? 0),
            code: $promo->getCode(),
            discountPercent: $promo->getDiscountPercent(),
            maxUses: $max,
            usedCount: $promo->getUsedCount(),
            reservedCount: $promo->getReservedCount(),
            availableUses: $promo->getAvailableUses(),
            usagePercent: $usagePct,
            expiresAt: $promo->getExpiresAt()->format('Y-m-d H:i:s'),
            expiresAtDisplay: $promo->getExpiresAt()->format('d M Y · H:i'),
            status: $promo->resolveStatus($now),
            deletable: $promo->isDeletable(),
            basePrice: $effectiveBasePrice,
            discountedPrice: $discounted,
            savingsAmount: $savings,
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return get_object_vars($this);
    }
}
