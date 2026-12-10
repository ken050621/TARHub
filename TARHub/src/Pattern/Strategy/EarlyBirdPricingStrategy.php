<?php

declare(strict_types=1);

namespace App\Pattern\Strategy;

use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;
use App\Utils\MoneyMath;

final class EarlyBirdPricingStrategy implements PricingStrategyInterface
{
    public function getName(): string { return 'early_bird'; }

    public function calculate(Event $event, ?PromoCode $promo = null): string
    {
        return MoneyMath::normalize($event->getEarlyBirdPrice() ?? $event->getTicketPrice());
    }
}
