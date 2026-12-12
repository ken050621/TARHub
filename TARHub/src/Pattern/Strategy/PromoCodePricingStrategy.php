<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Promo Code pricing strategy) */

namespace App\Pattern\Strategy;

use App\Core\Clock;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use App\Utils\MoneyMath;

final class PromoCodePricingStrategy implements PricingStrategyInterface
{
    public function getName(): string { return 'promo_code'; }

    public function calculate(Event $event, ?PromoCode $promo = null): string
    {
        $basePrice = $event->getTicketPrice();
        if ($event->getEarlyBirdPrice() !== null && $event->getEarlyBirdUntil() !== null
            && $event->getEarlyBirdUntil() >= Clock::now()) {
            $basePrice = $event->getEarlyBirdPrice();
        }
        $base = MoneyMath::normalize($basePrice);
        if ($promo === null) {
            return $base;
        }

        $factor = bcdiv((string) (100 - $promo->getDiscountPercent()), '100', 4);
        return bcmul($base, $factor, 2);
    }
}
