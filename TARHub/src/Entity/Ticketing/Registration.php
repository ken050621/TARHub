<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Entity\Ticketing;

use App\Core\Clock;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Repository\RegistrationRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: RegistrationRepository::class)]
#[ORM\Table(name: 'registrations')]
#[ORM\UniqueConstraint(name: 'uniq_event_user_reg', columns: ['event_id', 'user_id'])]
class Registration
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\Column(type: 'string', length: 30)]
    private string $status = 'confirmed';

    #[ORM\Column(name: 'amount_paid', type: 'decimal', precision: 10, scale: 2)]
    private string $amountPaid = '0.00';

    #[ORM\Column(name: 'pricing_strategy', type: 'string', length: 40)]
    private string $pricingStrategy = 'standard';

    #[ORM\Column(name: 'promo_code', type: 'string', length: 40, nullable: true)]
    private ?string $promoCode = null;

    #[ORM\Column(name: 'promo_reservation_status', type: 'string', length: 20)]
    private string $promoReservationStatus = 'none';

    #[ORM\Column(name: 'payment_due_at', type: 'datetime_immutable', nullable: true)]
    private ?DateTimeImmutable $paymentDueAt = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Event $event, User $user, string $status, string $amountPaid, string $pricingStrategy, ?string $promoCode = null)
    {
        $this->event = $event;
        $this->user = $user;
        $this->status = $status;
        $this->amountPaid = $amountPaid;
        $this->pricingStrategy = $pricingStrategy;
        $this->promoCode = $promoCode;
        $this->promoReservationStatus = $promoCode === null ? 'none' : ($status === 'pending_payment' ? 'reserved' : 'consumed');
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getEvent(): Event { return $this->event; }
    public function getUser(): User { return $this->user; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getAmountPaid(): string { return $this->amountPaid; }
    public function getPricingStrategy(): string { return $this->pricingStrategy; }
    public function getPromoCode(): ?string { return $this->promoCode; }
    public function getPromoReservationStatus(): string { return $this->promoReservationStatus; }
    public function setPromoReservationStatus(string $status): void { $this->promoReservationStatus = $status; }
    public function renew(string $status, string $amountPaid, string $pricingStrategy, ?string $promoCode = null): void
    {
        $this->status = $status;
        $this->amountPaid = $amountPaid;
        $this->pricingStrategy = $pricingStrategy;
        $this->promoCode = $promoCode;
        $this->promoReservationStatus = $promoCode === null ? 'none' : ($status === 'pending_payment' ? 'reserved' : 'consumed');
        $this->paymentDueAt = null;
    }
    public function repricePendingPayment(string $amountPaid, string $pricingStrategy, ?string $promoCode, string $promoReservationStatus): void
    {
        if ($this->status !== 'pending_payment') {
            throw new \LogicException('Only pending payments can be repriced.');
        }
        $this->amountPaid = $amountPaid;
        $this->pricingStrategy = $pricingStrategy;
        $this->promoCode = $promoCode;
        $this->promoReservationStatus = $promoReservationStatus;
    }
    public function getPaymentDueAt(): ?DateTimeImmutable { return $this->paymentDueAt; }
    public function setPaymentDueAt(?DateTimeImmutable $due): void { $this->paymentDueAt = $due; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
