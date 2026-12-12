<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Service\Ticketing;

use App\Core\Clock;
use App\Core\InternalApiClient;
use App\DTO\Request\ScanQrRequestDTO;
use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\AttendanceLog;
use App\Entity\Ticketing\PromoCode;
use App\Entity\Ticketing\Registration;
use App\Entity\Ticketing\Ticket;
use App\Exception\WebException;
use App\Pattern\Strategy\PromoCodePricingStrategy;
use App\Pattern\Strategy\TicketPricingResolver;
use App\Repository\AttendanceLogRepository;
use App\Repository\EventRepository;
use App\Repository\RegistrationRepository;
use App\Repository\PromoCodeRepository;
use App\Repository\SocietyMembershipRepository;
use App\Security\QrHmacSigner;
use chillerlan\QRCode\QRCode;
use chillerlan\QRCode\QROptions;
use Doctrine\DBAL\LockMode;
use Doctrine\ORM\EntityManagerInterface;

final readonly class TicketingService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
        private QrHmacSigner $qrSigner,
    ) {
    }

    public function rsvpOrBuy(int $eventId, int $userId, string $promoCodeInput = ''): Registration
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $user */
        $user = $this->em->find(User::class, $userId);
        if ($event === null || $user === null || $event->getStatus() !== 'published') {
            throw WebException::notFound('Published event not found.');
        }

        // Enforce Members-Only Event Gate via Module 1 REST API
        if ($event->isMembersOnly()) {
            $sid = (int) $event->getSociety()->getId();
            $check = $this->apiClient->get("/api/v1/societies/{$sid}/membership-check", ['userId' => $userId]);
            if (($check['data']['isActiveMember'] ?? false) !== true) {
                throw WebException::forbidden('This event is restricted to approved society members. Please join the society first.');
            }
        }

        $existing = $this->em->getRepository(Registration::class)->findOneBy(['event' => $event, 'user' => $user]);
        if ($existing instanceof Registration && $existing->getStatus() === 'pending_payment') {
            $this->updatePendingPayment($existing, $promoCodeInput);
            return $existing;
        }
        if ($existing instanceof Registration && $existing->getStatus() === 'cancelled') {
            if ($event->isPaid()) {
                throw WebException::conflict('This paid registration was cancelled and cannot be reused.');
            }
            $oldTicket = $this->em->getRepository(Ticket::class)->findOneBy(['registration' => $existing]);
            if ($oldTicket !== null) {
                $this->em->remove($oldTicket);
            }
            $existing->renew('confirmed', '0.00', 'standard', null);
            $this->em->flush();
            $this->issueSignedTicket($existing);
            return $existing;
        }
        if ($existing instanceof Registration && $existing->getStatus() === 'forfeited') {
            throw WebException::conflict('This paid registration was forfeited and cannot be recreated.');
        }
        if ($existing instanceof Registration && in_array($existing->getStatus(), ['confirmed', 'waitlisted'], true)) {
            throw WebException::conflict('You already hold an active registration for this event.');
        }

        if (trim($promoCodeInput) !== '' && !$event->isPaid()) {
            throw WebException::unprocessable('Promo codes are only available for paid events.');
        }
        $promo = $this->findValidPromo($event, $user, $promoCodeInput);
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $activeCount = $regRepo->countActiveForEvent($event);
        if ($activeCount >= $event->getCapacity()) {
            $reg = new Registration($event, $user, 'waitlisted', '0.00', 'waitlist');
            $this->em->persist($reg);
            $this->em->flush();
            return $reg;
        }

        $strategy = TicketPricingResolver::resolve($event, $promo);
        $total = $strategy->calculate($event, $promo);

        $reg = new Registration($event, $user, $event->isPaid() ? 'pending_payment' : 'confirmed', $total, $strategy->getName(), $promo?->getCode());
        if ($event->isPaid()) {
            $reg->setPaymentDueAt(Clock::now()->modify('+24 hours'));
        }
        $this->em->wrapInTransaction(function () use ($event, $user, $promo, $reg): void {
            if ($promo !== null) {
                $locked = $this->lockPromo($event, $promo->getCode());
                $this->assertPromoAvailable($locked, $event, $user);
                $locked->reserve();
                $reg->setPromoReservationStatus('reserved');
            }
            $this->em->persist($reg);
            $this->em->flush();
            if ($promo !== null && $reg->getStatus() === 'confirmed') {
                $this->lockPromo($event, $promo->getCode())->consumeReservation();
                $this->em->flush();
            }
        });

        if (!$event->isPaid()) {
            $this->issueSignedTicket($reg);
        }
        return $reg;
    }

    public function confirmPaidRegistration(Registration $registration): void
    {
        if ($registration->getStatus() === 'confirmed') return;
        if ($registration->getStatus() !== 'pending_payment') {
            throw WebException::conflict('This registration is no longer awaiting payment.');
        }
        $this->em->wrapInTransaction(function () use ($registration): void {
            $this->consumePromoReservation($registration);
            $registration->setStatus('confirmed');
            $registration->setPaymentDueAt(null);
            $this->em->flush();
            if ($this->em->getRepository(Ticket::class)->findOneBy(['registration' => $registration]) === null) {
                $this->issueSignedTicket($registration);
            }
        });
    }

    public function cancelOrForfeit(int $registrationId, int $userId): void
    {
        /** @var Registration|null $reg */
        $reg = $this->em->find(Registration::class, $registrationId);
        if ($reg === null || (int) $reg->getUser()->getId() !== $userId) {
            throw WebException::notFound('Registration not found.');
        }

        $event = $reg->getEvent();
        $this->em->wrapInTransaction(function () use ($reg, $event): void {
            if ($reg->getStatus() === 'pending_payment') {
                $this->releasePromoReservationLocked($reg);
            }
            $reg->setStatus($reg->getStatus() === 'pending_payment' || !$event->isPaid() ? 'cancelled' : 'forfeited');
            /** @var Ticket|null $ticket */
            $ticket = $this->em->getRepository(Ticket::class)->findOneBy(['registration' => $reg]);
            $ticket?->invalidate();
            $this->em->flush();
        });

        $this->promoteNextWaitlisted($event);
    }

    public function scanQrCheckIn(ScanQrRequestDTO $dto): AttendanceLog
    {
        $claims = $this->qrSigner->verify($dto->qrPayload);
        if ($claims === null) {
            throw WebException::forbidden('Invalid or tampered QR ticket signature.');
        }
        if ($claims['event_id'] !== $dto->eventId) {
            throw WebException::forbidden("This QR pass belongs to Event #{$claims['event_id']}, not this event.");
        }

        /** @var User|null $scanner */
        $scanner = $this->em->find(User::class, $dto->scannerUserId);
        if ($scanner === null) {
            throw WebException::unauthorized();
        }

        return $this->em->wrapInTransaction(function () use ($claims, $scanner): AttendanceLog {
            /** @var Ticket|null $ticket */
            $ticket = $this->em->find(Ticket::class, $claims['ticket_id'], LockMode::PESSIMISTIC_WRITE);
            if ($ticket === null || !$ticket->isValid() || !hash_equals($ticket->getNonce(), $claims['nonce'])) {
                throw WebException::forbidden('Ticket is invalid or revoked.');
            }
            if ($ticket->isCheckedIn()) {
                throw WebException::conflict('Replay blocked: this QR ticket was already checked in.');
            }

            $ticket->markCheckedIn();
            $log = new AttendanceLog($ticket, $scanner);
            $this->em->persist($log);
            $this->em->flush();
            return $log;
        });
    }

    public function renderQrSvg(string $signedPayload): string
    {
        $options = new QROptions([
            'outputType'   => QRCode::OUTPUT_MARKUP_SVG,
            'eccLevel'     => QRCode::ECC_M,
            'addQuietzone' => true,
        ]);
        return (new QRCode($options))->render($signedPayload);
    }

    public function releasePromoReservation(Registration $registration): void
    {
        if ($registration->getPromoCode() === null) return;
        $this->em->wrapInTransaction(function () use ($registration): void {
            $this->releasePromoReservationLocked($registration);
            $this->em->flush();
        });
    }

    /**
     * @return list<array{event: Event, society: Society, confirmedCount: int, checkedInCount: int}>
     */
    public function getOrganizerScannerEvents(int $userId): array
    {
        /** @var SocietyMembershipRepository $memRepo */
        $memRepo = $this->em->getRepository(SocietyMembership::class);
        /** @var EventRepository $eventRepo */
        $eventRepo = $this->em->getRepository(Event::class);
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        /** @var AttendanceLogRepository $attRepo */
        $attRepo = $this->em->getRepository(AttendanceLog::class);

        $cards = [];
        foreach ($memRepo->findApprovedSocietiesForUser($userId, true) as $soc) {
            foreach ($eventRepo->findBySociety($soc) as $ev) {
                if ($ev->getStatus() !== 'published') {
                    continue;
                }
                $cards[] = [
                    'event'          => $ev,
                    'society'        => $soc,
                    'confirmedCount' => $regRepo->countConfirmedForEvent($ev),
                    'checkedInCount' => count($attRepo->findByEvent($ev, 'DESC')),
                ];
            }
        }
        return $cards;
    }

    /**
     * @return array{logs: list<AttendanceLog>, confirmedCount: int, checkedInCount: int}
     */
    public function getEventScannerSummary(Event $event, string $direction = 'DESC'): array
    {
        /** @var AttendanceLogRepository $attRepo */
        $attRepo = $this->em->getRepository(AttendanceLog::class);
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $logs = $attRepo->findByEvent($event, $direction);

        return [
            'logs'           => $logs,
            'confirmedCount' => $regRepo->countConfirmedForEvent($event),
            'checkedInCount' => count($logs),
        ];
    }

    private function issueSignedTicket(Registration $reg): Ticket
    {
        $nonce = bin2hex(random_bytes(16));
        $ticket = new Ticket($reg, $nonce);
        $this->em->persist($ticket);
        $this->em->flush();

        $payload = $this->qrSigner->sign(
            (int) $ticket->getId(),
            (int) $reg->getEvent()->getId(),
            (int) $reg->getUser()->getId(),
            $nonce
        );
        $ticket->setSignedPayload($payload);
        $this->em->flush();
        return $ticket;
    }

    private function promoteNextWaitlisted(Event $event): void
    {
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $next = $regRepo->findNextWaitlisted($event);
        if ($next === null) {
            return;
        }

        if ($event->isPaid()) {
            $next->setStatus('pending_payment');
            $next->setPaymentDueAt(Clock::now()->modify('+24 hours'));
            $this->em->flush();
            $msg = "A spot opened for {$event->getTitle()}! Complete checkout within 24 hours (no auto-charge).";
        } else {
            $next->setStatus('confirmed');
            $this->em->flush();
            $this->issueSignedTicket($next);
            $msg = "Promoted from waitlist to Confirmed for {$event->getTitle()}! Your QR ticket is ready.";
        }

        $this->apiClient->post('/api/v1/notifications/dispatch', [
            'targetType' => 'USERS',
            'userIds'    => [(int) $next->getUser()->getId()],
            'title'      => 'Waitlist Promotion: ' . $event->getTitle(),
            'message'    => $msg,
        ]);
    }

    private function findValidPromo(Event $event, User $user, string $code): ?PromoCode
    {
        $clean = strtoupper(trim($code));
        if ($clean === '') {
            return null;
        }
        /** @var PromoCode|null $promo */
        $promo = $this->em->getRepository(PromoCode::class)->findOneBy(['event' => $event, 'code' => $clean]);
        if ($promo === null) {
            throw WebException::unprocessable('Promo code is not valid for this event.');
        }
        $this->assertPromoAvailable($promo, $event, $user);
        return $promo;
    }

    private function lockPromo(Event $event, string $code): PromoCode
    {
        /** @var PromoCodeRepository $repo */
        $repo = $this->em->getRepository(PromoCode::class);
        $promo = $repo->findForUpdate($event, $code);
        if ($promo === null) throw WebException::conflict('Promo code is no longer available.');
        return $promo;
    }

    private function assertPromoAvailable(PromoCode $promo, Event $event, User $user): void
    {
        if (!$promo->canReserve(Clock::now())) {
            throw WebException::unprocessable('Promo code has expired or reached its usage limit.');
        }
        /** @var PromoCodeRepository $repo */
        $repo = $this->em->getRepository(PromoCode::class);
        if ($repo->hasSuccessfulUse($event, $user, $promo->getCode())) {
            throw WebException::unprocessable('You have already used this promo code for this event.');
        }
    }

    private function consumePromoReservation(Registration $registration): void
    {
        if ($registration->getPromoCode() === null) return;
        $promo = $this->lockPromo($registration->getEvent(), $registration->getPromoCode());
        $promo->consumeReservation();
        $registration->setPromoReservationStatus('consumed');
        $this->em->flush();
    }

    private function releasePromoReservationLocked(Registration $registration): void
    {
        if ($registration->getPromoCode() === null) return;
        $promo = $this->lockPromo($registration->getEvent(), $registration->getPromoCode());
        $promo->releaseReservation();
        $registration->setPromoReservationStatus('released');
    }

    private function updatePendingPayment(Registration $registration, string $promoCodeInput): void
    {
        $event = $registration->getEvent();
        $user = $registration->getUser();
        $promoCode = strtoupper(trim($promoCodeInput));
        $sameReservedPromo = $promoCode !== ''
            && $promoCode === $registration->getPromoCode()
            && $registration->getPromoReservationStatus() === 'reserved';

        if ($promoCode !== '' && !$sameReservedPromo) {
            $this->findValidPromo($event, $user, $promoCode);
        }

        $this->em->wrapInTransaction(function () use ($registration, $event, $user, $promoCode, $sameReservedPromo): void {
            $previousCode = $registration->getPromoCode();
            $previouslyReserved = $registration->getPromoReservationStatus() === 'reserved';
            $sameReservedPromo = $sameReservedPromo && $previousCode === $promoCode && $previouslyReserved;

            if ($previouslyReserved && !$sameReservedPromo) {
                $this->releasePromoReservationLocked($registration);
            }

            $promo = null;
            $reservationStatus = 'none';
            if ($promoCode !== '') {
                $promo = $this->lockPromo($event, $promoCode);
                if (!$sameReservedPromo) {
                    $this->assertPromoAvailable($promo, $event, $user);
                    $promo->reserve();
                }
                $reservationStatus = 'reserved';
            }

            $strategy = $sameReservedPromo
                ? new PromoCodePricingStrategy()
                : TicketPricingResolver::resolve($event, $promo);
            $registration->repricePendingPayment(
                $strategy->calculate($event, $promo),
                $strategy->getName(),
                $promo?->getCode(),
                $reservationStatus
            );
            $this->em->flush();
        });
    }
}
