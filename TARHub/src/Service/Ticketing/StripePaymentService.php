<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Stripe application service) */

namespace App\Service\Ticketing;

use App\Entity\Ticketing\Payment;
use App\Entity\Ticketing\Registration;
use App\Entity\Ticketing\StripeWebhookEvent;
use App\Exception\WebException;
use App\Repository\PaymentRepository;
use App\Repository\StripeWebhookEventRepository;
use App\Utils\MoneyMath;
use Doctrine\ORM\EntityManagerInterface;
use Stripe\Checkout\Session;
use Stripe\StripeClient;
use Stripe\Webhook;
use UnexpectedValueException;

final readonly class StripePaymentService
{
    private StripeClient $stripe;

    public function __construct(
        private EntityManagerInterface $em,
        private TicketingService $ticketing,
        private array $config,
    ) {
        $secret = (string) ($config['stripe_secret_key'] ?? '');
        if ($secret === '') {
            throw WebException::conflict('Stripe is not configured. Add STRIPE_SECRET_KEY to the environment.');
        }
        $this->stripe = new StripeClient($secret);
    }

    public function createCheckout(Registration $registration): string
    {
        $currency = strtolower((string) ($this->config['stripe_currency'] ?? 'myr'));
        $amount = MoneyMath::toMinorUnits($registration->getAmountPaid());
        /** @var Payment|null $existing */
        $existing = $this->em->getRepository(Payment::class)->findOneBy(['registration' => $registration]);
        if ($existing !== null && !$existing->isPaid()) {
            $oldSession = null;
            try {
                $oldSession = $this->stripe->checkout->sessions->retrieve($existing->getCheckoutSessionId());
            } catch (\Throwable $e) {
                error_log('Stale Stripe Checkout session replaced: ' . $e->getMessage());
            }
            if ($oldSession !== null && $oldSession->status === 'open') {
                if ((int) ($oldSession->amount_total ?? 0) === $amount
                    && strtolower((string) $oldSession->currency) === $currency
                    && is_string($oldSession->url)
                    && $oldSession->url !== '') {
                    $existing->replaceCheckoutSession($oldSession->id, $registration->getAmountPaid(), $currency);
                    $this->em->flush();
                    return $oldSession->url;
                }
                $this->stripe->checkout->sessions->expire($oldSession->id);
            }
        }

        $session = $this->stripe->checkout->sessions->create([
            'mode' => 'payment',
            'line_items' => [[
                'quantity' => 1,
                'price_data' => [
                    'currency' => $currency,
                    'unit_amount' => $amount,
                    'product_data' => ['name' => $registration->getEvent()->getTitle()],
                ],
            ]],
            'customer_email' => $registration->getUser()->getEmail(),
            'metadata' => ['registration_id' => (string) $registration->getId()],
            'success_url' => $this->appUrl() . '/payments/stripe/success?session_id={CHECKOUT_SESSION_ID}',
            'cancel_url' => $this->appUrl() . '/events/' . (int) $registration->getEvent()->getId(),
        ]);

        if ($existing !== null && !$existing->isPaid()) {
            $existing->replaceCheckoutSession($session->id, $registration->getAmountPaid(), $currency);
        } else {
            $payment = new Payment($registration, $session->id, $registration->getAmountPaid(), $currency, $this->mode());
            $this->em->persist($payment);
        }
        $this->em->flush();
        return (string) $session->url;
    }

    public function verifyCheckout(string $sessionId, int $userId): void
    {
        /** @var Session $session */
        $session = $this->stripe->checkout->sessions->retrieve($sessionId);
        if ($session->payment_status !== 'paid') {
            throw WebException::conflict('Stripe has not marked this Checkout session as paid.');
        }
        $this->confirmSession($session, $userId);
    }

    public function handleWebhook(string $payload, string $signature): void
    {
        try {
            $event = Webhook::constructEvent($payload, $signature, (string) ($this->config['stripe_webhook_secret'] ?? ''));
        } catch (UnexpectedValueException|\Stripe\Exception\SignatureVerificationException $e) {
            throw WebException::forbidden('Invalid Stripe webhook signature.');
        }

        /** @var StripeWebhookEventRepository $events */
        $events = $this->em->getRepository(StripeWebhookEvent::class);
        if ($events->findOneBy(['stripeEventId' => $event->id]) !== null) {
            return;
        }
        if ($event->type === 'checkout.session.completed') {
            /** @var Session $session */
            $session = $event->data->object;
            if ($session->payment_status === 'paid') {
                $this->confirmSession($session);
            }
        } elseif ($event->type === 'checkout.session.expired') {
            /** @var Session $session */
            $session = $event->data->object;
            $this->releaseExpiredReservation($session);
        }
        $this->em->persist(new StripeWebhookEvent($event->id, $event->type));
        $this->em->flush();
    }

    private function confirmSession(Session $session, ?int $userId = null): void
    {
        /** @var Payment|null $payment */
        $payment = $this->em->getRepository(Payment::class)->findOneBy(['checkoutSessionId' => $session->id]);
        $registrationId = (int) ($session->metadata['registration_id'] ?? 0);
        if ($payment === null || (int) $payment->getRegistration()->getId() !== $registrationId) {
            throw WebException::notFound('Stripe payment record not found.');
        }
        if ($userId !== null && (int) $payment->getRegistration()->getUser()->getId() !== $userId) {
            throw WebException::forbidden('This Stripe payment does not belong to the signed-in user.');
        }
        $amount = (int) ($session->amount_total ?? 0);
        $expected = MoneyMath::toMinorUnits($payment->getAmountExpected());
        if ($amount !== $expected || strtolower((string) $session->currency) !== $payment->getCurrency()) {
            throw WebException::conflict('Stripe payment amount or currency does not match the registration.');
        }
        if ($payment->isPaid()) {
            $this->ticketing->confirmPaidRegistration($payment->getRegistration());
            return;
        }
        $intent = is_string($session->payment_intent) ? $session->payment_intent : (string) ($session->payment_intent->id ?? '');
        $payment->markPaid($intent, bcdiv((string) $amount, '100', 2));
        $this->em->flush();
        $this->ticketing->confirmPaidRegistration($payment->getRegistration());
    }

    private function releaseExpiredReservation(Session $session): void
    {
        /** @var Payment|null $payment */
        $payment = $this->em->getRepository(Payment::class)->findOneBy(['checkoutSessionId' => $session->id]);
        if ($payment === null || $payment->isPaid()) return;
        $this->ticketing->releasePromoReservation($payment->getRegistration());
    }

    private function appUrl(): string { return rtrim((string) ($this->config['public_url'] ?? $this->config['app_url'] ?? ''), '/'); }
    private function mode(): string { return str_contains((string) ($this->config['stripe_secret_key'] ?? ''), '_test_') ? 'test' : 'live'; }
}
