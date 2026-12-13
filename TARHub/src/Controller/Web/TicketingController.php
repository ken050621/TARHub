<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\DTO\Request\ScanQrRequestDTO;
use App\DTO\Response\ScanResultResponseDTO;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\Registration;
use App\Entity\Ticketing\Payment;
use App\Entity\Ticketing\Ticket;
use App\Exception\WebException;
use App\Repository\RegistrationRepository;
use App\Router\Route;
use App\Security\QrHmacSigner;
use App\Security\SessionManager;
use App\Service\Auth\SocietyService;
use App\Service\Ticketing\TicketingService;
use App\Service\Ticketing\StripePaymentService;
use App\Utils\DataMasker;

final readonly class TicketingController extends Controller
{
    #[Route('POST', '/events/{id}/rsvp', auth: true, csrf: true)]
    public function rsvp(string $id): null
    {
        $user = $this->requireUser();
        try {
            $reg = $this->makeService()->rsvpOrBuy((int) $id, $user['id'], $this->postString('promo_code'));
            if ($reg->getStatus() === 'pending_payment') {
                try {
                    $url = $this->makePaymentService()->createCheckout($reg);
                } catch (\Throwable $e) {
                    $this->makeService()->releasePromoReservation($reg);
                    throw $e;
                }
                return $this->redirect($url);
            }
            $msg = $reg->getStatus() === 'waitlisted'
                ? 'Event is full — you have been added to the waitlist.'
                : "RSVP confirmed! Total charged: RM {$reg->getAmountPaid()} ({$reg->getPricingStrategy()}).";
            SessionManager::flash('success', $msg);
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
            return $this->redirect('/events/' . (int) $id);
        } catch (\Throwable $e) {
            error_log('Stripe checkout failed: ' . $e->getMessage());
            SessionManager::flash('error', 'We could not open Stripe Checkout. Please try again.');
            return $this->redirect('/events/' . (int) $id);
        }
        return $this->redirect('/tickets');
    }

    #[Route('GET', '/tickets', auth: true)]
    public function myTickets(): string
    {
        $user = $this->requireUser();
        $service = $this->makeService();
        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $regs = $regRepo->findByUser($user['id']);

        $items = [];
        $stats = ['active' => 0, 'waitlisted' => 0, 'checked_in' => 0, 'cancelled' => 0, 'total' => count($regs)];
        foreach ($regs as $reg) {
            /** @var Ticket|null $ticket */
            $ticket = $this->em->getRepository(Ticket::class)->findOneBy(['registration' => $reg]);
            $bucket = $this->ticketBucket($reg, $ticket);
            if (isset($stats[$bucket])) {
                $stats[$bucket]++;
            }
            $items[] = [
                'registration' => $reg,
                'event'        => $reg->getEvent(),
                'ticket'       => $ticket,
                'payment'      => $this->em->getRepository(Payment::class)->findOneBy(['registration' => $reg]),
                'qrSvg'        => ($ticket !== null && $ticket->isValid()) ? $service->renderQrSvg($ticket->getSignedPayload()) : '',
                'bucket'       => $bucket,
            ];
        }

        return $this->render('ticketing/my_tickets', [
            'pageTitle'    => 'My Tickets & QR Passes — TARHub',
            'items'        => $items,
            'stats'        => $stats,
            'attendeeName' => $user['name'],
            'studentId'    => $user['student_id'],
            'isAdmin'      => $user['account_role'] === 'admin',
        ]);
    }

    private function ticketBucket(Registration $reg, ?Ticket $ticket): string
    {
        $status = $reg->getStatus();
        if ($status === 'cancelled' || $status === 'forfeited') {
            return 'cancelled';
        }
        if ($status === 'waitlisted') {
            return 'waitlisted';
        }
        if ($ticket !== null && $ticket->isCheckedIn()) {
            return 'checked_in';
        }
        return 'active';
    }

    #[Route('POST', '/tickets/{id}/cancel', auth: true, csrf: true)]
    public function cancel(string $id): null
    {
        $user = $this->requireUser();
        try {
            $this->makeService()->cancelOrForfeit((int) $id, $user['id']);
            SessionManager::flash('info', 'Registration cancelled/forfeited. Waitlist promotion processed if applicable.');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/tickets');
    }

    #[Route('GET', '/manage/{societyId}/scanner', auth: true)]
    public function societyScanner(string $societyId): string
    {
        $user = $this->requireUser();
        $sid = (int) $societyId;
        $myRole = (new SocietyService($this->em))->assertOrganizer($user['id'], $sid);
        $society = $myRole->getSociety();

        $allCards = $this->makeService()->getOrganizerScannerEvents($user['id']);
        $cards = array_values(array_filter(
            $allCards,
            static fn (array $row): bool => (int) $row['society']->getId() === $sid
        ));

        return $this->render('ticketing/portal_scanner', [
            'pageTitle'  => 'QR Door Scanner — ' . $society->getName(),
            'society'    => $society,
            'portalCtx'  => $this->buildPortalContext($user, $society),
            'eventCards' => $cards,
        ]);
    }

    #[Route('GET', '/scanner', auth: true)]
    public function scannerHub(): string|null
    {
        $user = $this->requireUser();
        $selectedId = $this->queryInt('event_id');
        if ($selectedId > 0) {
            return $this->redirect('/events/' . $selectedId . '/scanner');
        }

        return $this->render('ticketing/scanner_hub', [
            'pageTitle'  => 'QR Door Scanner — TARHub',
            'eventCards' => $this->makeService()->getOrganizerScannerEvents($user['id']),
        ]);
    }

    #[Route('GET', '/events/{id}/scanner', auth: true)]
    public function scanner(string $id): string
    {
        $user = $this->requireUser();
        $event = $this->findAuthorizedEvent((int) $id, $user['id']);
        $summary = $this->makeService()->getEventScannerSummary($event);

        return $this->render('ticketing/scanner', [
            'pageTitle'      => 'QR Door Scanner — ' . $event->getTitle(),
            'event'          => $event,
            'logs'           => $summary['logs'],
            'confirmedCount' => $summary['confirmedCount'],
            'checkedInCount' => $summary['checkedInCount'],
        ]);
    }

    #[Route('POST', '/events/{id}/scan', auth: true, csrf: true)]
    public function scan(string $id): string|null
    {
        $user = $this->requireUser();
        $eventId = (int) $id;
        $wantsJson = $this->wantsJson();

        try {
            $event = $this->findAuthorizedEvent($eventId, $user['id']);
            $dto = ScanQrRequestDTO::fromPost($_POST, $eventId, $user['id']);
            $log = $this->makeService()->scanQrCheckIn($dto);
            if ($wantsJson) {
                return $this->scanSuccessJson($event, $log);
            }
            SessionManager::flash('success', 'Check-in verified and logged!');
        } catch (WebException $e) {
            if ($wantsJson) {
                $status = $e->statusCode === 409 ? 'duplicate' : 'rejected';
                return $this->jsonResponse(
                    ScanResultResponseDTO::rejected($status, $e->getMessage())->toArray(),
                    $e->statusCode
                );
            }
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/events/' . $eventId . '/scanner');
    }

    #[Route('GET', '/events/{id}/attendance/export', auth: true)]
    public function exportAttendance(string $id): null
    {
        $user = $this->requireUser();
        $event = $this->findAuthorizedEvent((int) $id, $user['id']);

        $summary = $this->makeService()->getEventScannerSummary($event, 'ASC');
        $logs = $summary['logs'];

        header('Content-Type: text/csv; charset=utf-8');
        header('Content-Disposition: attachment; filename="attendance_event_' . (int) $id . '.csv"');
        $out = fopen('php://output', 'w');
        if ($out !== false) {
            fputcsv($out, ['Ticket ID', 'Student Name', 'Student ID', 'Checked In At']);
            foreach ($logs as $l) {
                $u = $l->getTicket()->getRegistration()->getUser();
                fputcsv($out, [
                    DataMasker::safeCsvCell((string) $l->getTicket()->getId()),
                    DataMasker::safeCsvCell($u->getName()),
                    DataMasker::safeCsvCell($u->getStudentId()),
                    DataMasker::safeCsvCell($l->getCheckedInAt()->format('Y-m-d H:i:s')),
                ]);
            }
            fclose($out);
        }
        return null;
    }

    private function findAuthorizedEvent(int $eventId, int $userId): Event
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        if ($event === null) {
            throw WebException::notFound('Event not found.');
        }
        (new SocietyService($this->em))->assertOrganizer($userId, (int) $event->getSociety()->getId());
        return $event;
    }

    private function wantsJson(): bool
    {
        return str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');
    }

    private function scanSuccessJson(Event $event, \App\Entity\Ticketing\AttendanceLog $log): string
    {
        $summary = $this->makeService()->getEventScannerSummary($event);
        $dto = ScanResultResponseDTO::fromAttendanceLog(
            $log,
            $summary['checkedInCount'],
            $summary['confirmedCount']
        );
        return $this->jsonResponse($dto->toArray());
    }

    private function makeService(): TicketingService
    {
        $secret = (string) ($this->securityConfig['qr_hmac_secret'] ?? 'tarhub-dev-qr-secret');
        return new TicketingService($this->em, $this->apiClient, new QrHmacSigner($secret));
    }

    private function makePaymentService(): StripePaymentService
    {
        return new StripePaymentService($this->em, $this->makeService(), $this->securityConfig);
    }
}
