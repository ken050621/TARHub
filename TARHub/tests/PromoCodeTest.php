<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 - Promo Code Unit Tests)
 */

namespace Tests;

use App\Core\Clock;
use App\DTO\Request\CreatePromoCodeRequestDTO;
use App\DTO\Response\PromoCodeResponseDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\Category;
use App\Entity\Proposal\Event;
use App\Entity\Proposal\Venue;
use App\Entity\Ticketing\Payment;
use App\Entity\Ticketing\PromoCode;
use App\Entity\Ticketing\Registration;
use App\Exception\WebException;
use App\Pattern\Strategy\PromoCodePricingStrategy;
use App\Pattern\Strategy\TicketPricingResolver;
use PHPUnit\Framework\TestCase;

final class PromoCodeTest extends TestCase
{
    public function testPromoCodeStatusAndDeletionRules(): void
    {
        $now = Clock::now();
        $event = $this->makeEvent($now);

        $active = new PromoCode($event, 'tarumt20', 20, 2, $now->modify('+2 days'));
        $this->assertSame('TARUMT20', $active->getCode());
        $this->assertTrue($active->isDeletable());
        $this->assertSame(2, $active->getAvailableUses());
        $this->assertSame('active', $active->resolveStatus($now));

        $active->reserve();
        $this->assertFalse($active->isDeletable());
        $this->assertSame(1, $active->getAvailableUses());
        $this->assertSame('active', $active->resolveStatus($now));

        $active->consumeReservation();
        $active->reserve();
        $this->assertSame(0, $active->getAvailableUses());
        $this->assertSame('exhausted', $active->resolveStatus($now));

        $expired = new PromoCode($event, 'OLD10', 10, 5, $now->modify('-1 hour'));
        $this->assertSame('expired', $expired->resolveStatus($now));
    }

    public function testPromoCodeResponseDtoComputesStrategyPrices(): void
    {
        $now = Clock::now();
        $event = $this->makeEvent($now);
        $event->setEarlyBird('80.00', $now->modify('+3 days'));

        $promo = new PromoCode($event, 'SAVE25', 25, 10, $now->modify('+2 days'));
        $promo->reserve();
        $promo->consumeReservation();
        $promo->reserve();

        $baseStrategy = TicketPricingResolver::resolve($event, null);
        $effectiveBase = $baseStrategy->calculate($event, null);
        $dto = PromoCodeResponseDTO::fromEntity($promo, $event, new PromoCodePricingStrategy(), $now, $effectiveBase);

        $this->assertSame('80.00', $dto->basePrice);
        $this->assertSame('60.00', $dto->discountedPrice);
        $this->assertSame('20.00', $dto->savingsAmount);
        $this->assertSame(8, $dto->availableUses);
        $this->assertSame(20, $dto->usagePercent);
        $this->assertFalse($dto->deletable);
        $this->assertSame('active', $dto->status);
    }

    public function testPendingRegistrationAndPaymentTrackRepricedPromoTotal(): void
    {
        $now = Clock::now();
        $event = $this->makeEvent($now);
        $user = new User('Lim', 'lim@student.tarc.edu.my', '25WMR1', 'h', 'user');
        $registration = new Registration($event, $user, 'pending_payment', '100.00', 'standard');
        $payment = new Payment($registration, 'cs_old', '100.00', 'myr', 'test');
        $promo = new PromoCode($event, 'SAVE20', 20, 10, $now->modify('+2 days'));
        $strategy = TicketPricingResolver::resolve($event, $promo);

        $registration->repricePendingPayment(
            $strategy->calculate($event, $promo),
            $strategy->getName(),
            $promo->getCode(),
            'reserved'
        );
        $payment->replaceCheckoutSession('cs_new', $registration->getAmountPaid(), 'myr');

        $this->assertSame('80.00', $registration->getAmountPaid());
        $this->assertSame('SAVE20', $registration->getPromoCode());
        $this->assertSame('reserved', $registration->getPromoReservationStatus());
        $this->assertSame('80.00', $payment->getAmountExpected());
        $this->assertSame('SAVE20', $payment->getPromoCode());
        $this->assertSame('cs_new', $payment->getCheckoutSessionId());
    }

    public function testCreatePromoCodeRequestDtoValidatesMytFutureDate(): void
    {
        $future = Clock::now()->modify('+1 day')->format('Y-m-d\TH:i');
        $dto = CreatePromoCodeRequestDTO::fromPost([
            'code'             => '  early-20 ',
            'discount_percent' => '20',
            'max_uses'         => '15',
            'expires_at'       => $future,
        ], 1, 2);

        $this->assertSame('EARLY-20', $dto->code);
        $this->assertSame(20, $dto->discountPercent);
        $this->assertSame(15, $dto->maxUses);
        $this->assertSame('Asia/Kuala_Lumpur', $dto->expiresAt->getTimezone()->getName());

        $this->expectException(WebException::class);
        CreatePromoCodeRequestDTO::fromPost([
            'code'             => 'BAD',
            'discount_percent' => '95',
            'max_uses'         => '10',
            'expires_at'       => $future,
        ], 1, 2);
    }

    private function makeEvent(\DateTimeImmutable $now): Event
    {
        $u = new User('Lim', 'lim@student.tarc.edu.my', '25WMR1', 'h', 'user');
        $soc = new Society($u, 'CS', 'cs', 'Desc', 'Tech', 'approved');
        $venue = new Venue('DK', 'Block B', 100);
        $cat = new Category('Tech', 'tech');
        return new Event(
            $soc,
            $venue,
            $cat,
            $u,
            'Hackathon',
            'Desc',
            'on-campus',
            'public',
            $now->modify('+5 days'),
            $now->modify('+6 days'),
            100,
            '100.00',
            '500.00'
        );
    }
}
