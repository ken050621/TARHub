<?php

declare(strict_types=1);

namespace App\Pattern\Strategy;

use App\Entity\Proposal\Event;
use App\Entity\Ticketing\PromoCode;

/**
 * Module 4 Design Pattern: Strategy.
 * Authoritative server-side ticket pricing calculation (mitigates price tampering).
 */
interface PricingStrategyInterface
{
    public function getName(): string;

    public function calculate(Event $event, ?PromoCode $promo = null): string;
}
