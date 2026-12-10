<?php

declare(strict_types=1);

namespace App\Pattern\Strategy;

use App\Core\Clock;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;

final class TicketPricingResolver
{
    public static function resolve(Event $event, ?PromoCode $promo = null): PricingStrategyInterface
    {
        $now = Clock::now();
        if ($promo !== null && $promo->getUsedCount() < $promo->getMaxUses() && $promo->getExpiresAt() >= $now) {
            return new PromoCodePricingStrategy();
        }

        if ($event->getEarlyBirdPrice() !== null && $event->getEarlyBirdUntil() !== null && $event->getEarlyBirdUntil() >= $now) {
            return new EarlyBirdPricingStrategy();
        }

        return new StandardPricingStrategy();
    }
}
