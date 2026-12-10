<?php

declare(strict_types=1);

namespace App\Pattern\Strategy;

use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use App\Utils\MoneyMath;

final class PromoCodePricingStrategy implements PricingStrategyInterface
{
    public function getName(): string { return 'promo_code'; }

    public function calculate(Event $event, ?PromoCode $promo = null): string
    {
        $base = MoneyMath::normalize($event->getTicketPrice());
        if ($promo === null) {
            return $base;
        }

        $factor = bcdiv((string) (100 - $promo->getDiscountPercent()), '100', 4);
        return bcmul($base, $factor, 2);
    }
}
