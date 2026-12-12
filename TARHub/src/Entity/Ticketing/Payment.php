<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Stripe payment entity) */

namespace App\Entity\Ticketing;

use App\Core\Clock;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\PaymentRepository;

#[ORM\Entity(repositoryClass: PaymentRepository::class)]
#[ORM\Table(name: 'payments')]
class Payment
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Registration::class)]
    #[ORM\JoinColumn(name: 'registration_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private Registration $registration;

    #[ORM\Column(name: 'stripe_checkout_session_id', type: 'string', length: 255, unique: true)]
    private string $checkoutSessionId;

    #[ORM\Column(name: 'stripe_payment_intent_id', type: 'string', length: 255, nullable: true, unique: true)]
    private ?string $paymentIntentId = null;

    #[ORM\Column(name: 'amount_expected', type: 'decimal', precision: 10, scale: 2)]
    private string $amountExpected;

    #[ORM\Column(name: 'amount_received', type: 'decimal', precision: 10, scale: 2, nullable: true)]
    private ?string $amountReceived = null;

    #[ORM\Column(type: 'string', length: 3)]
    private string $currency;

    #[ORM\Column(name: 'promo_code', type: 'string', length: 40, nullable: true)]
    private ?string $promoCode;

    #[ORM\Column(type: 'string', length: 30)]
    private string $status = 'pending';

    #[ORM\Column(type: 'string', length: 10)]
    private string $environment;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    #[ORM\Column(name: 'paid_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $paidAt = null;

    public function __construct(Registration $registration, string $sessionId, string $amount, string $currency, string $environment)
    {
        $this->registration = $registration;
        $this->checkoutSessionId = $sessionId;
        $this->amountExpected = $amount;
        $this->currency = strtolower($currency);
        $this->environment = $environment;
        $this->promoCode = $registration->getPromoCode();
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getRegistration(): Registration { return $this->registration; }
    public function getCheckoutSessionId(): string { return $this->checkoutSessionId; }
    public function getPaymentIntentId(): ?string { return $this->paymentIntentId; }
    public function getAmountExpected(): string { return $this->amountExpected; }
    public function getAmountReceived(): ?string { return $this->amountReceived; }
    public function getCurrency(): string { return $this->currency; }
    public function getEnvironment(): string { return $this->environment; }
    public function getPromoCode(): ?string { return $this->promoCode; }
    public function getStatus(): string { return $this->status; }
    public function isPaid(): bool { return $this->status === 'paid'; }
    public function replaceCheckoutSession(string $sessionId, string $amount, string $currency): void
    {
        $this->checkoutSessionId = $sessionId;
        $this->amountExpected = $amount;
        $this->currency = strtolower($currency);
        $this->promoCode = $this->registration->getPromoCode();
    }
    public function markPaid(string $paymentIntentId, string $amountReceived): void
    {
        $this->paymentIntentId = $paymentIntentId;
        $this->amountReceived = $amountReceived;
        $this->status = 'paid';
        $this->paidAt = Clock::now();
    }
}
