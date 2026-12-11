<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Entity\Proposal\Event;
use App\Entity\Ticketing\AttendanceLog;
use App\Entity\Ticketing\Registration;
use App\Entity\Ticketing\Ticket;
use App\Exception\WebException;
use App\Repository\AttendanceLogRepository;
use App\Repository\RegistrationRepository;
use App\Router\Route;
use App\Security\QrHmacSigner;
use App\Security\SessionManager;
use App\Service\Auth\SocietyService;
use App\Service\Ticketing\TicketingService;
use App\Utils\DataMasker;

final readonly class TicketingController extends Controller
{
    #[Route('POST', '/events/{id}/rsvp', auth: true, csrf: true)]
    public function rsvp(string $id): null
    {
        $user = $this->requireUser();
        try {
            $reg = $this->makeService()->rsvpOrBuy((int) $id, $user['id'], $this->postString('promo_code'));
            $msg = $reg->getStatus() === 'waitlisted'
                ? 'Event is full — you have been added to the waitlist.'
                : "RSVP confirmed! Total charged: RM {$reg->getAmountPaid()} ({$reg->getPricingStrategy()}).";
            SessionManager::flash('success', $msg);
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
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
        foreach ($regs as $reg) {
            /** @var Ticket|null $ticket */
            $ticket = $this->em->getRepository(Ticket::class)->findOneBy(['registration' => $reg]);
            $items[] = [
                'registration' => $reg,
                'event'        => $reg->getEvent(),
                'ticket'       => $ticket,
                'qrSvg'        => ($ticket !== null && $ticket->isValid()) ? $service->renderQrSvg($ticket->getSignedPayload()) : '',
            ];
        }

        return $this->render('ticketing/my_tickets', [
            'pageTitle' => 'My Tickets & QR Passes — TARHub',
            'items'     => $items,
        ]);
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

    #[Route('GET', '/events/{id}/scanner', auth: true)]
    public function scanner(string $id): string
    {
        $user = $this->requireUser();
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, (int) $id);
        if ($event === null) {
            throw WebException::notFound('Event not found.');
        }
        (new SocietyService($this->em))->assertOrganizer($user['id'], (int) $event->getSociety()->getId());

        /** @var AttendanceLogRepository $attRepo */
        $attRepo = $this->em->getRepository(AttendanceLog::class);
        $logs = $attRepo->findByEvent($event, 'DESC');

        return $this->render('ticketing/scanner', [
            'pageTitle' => 'QR Door Scanner — ' . $event->getTitle(),
            'event'     => $event,
            'logs'      => $logs,
        ]);
    }

    #[Route('POST', '/events/{id}/scan', auth: true, csrf: true)]
    public function scan(string $id): null
    {
        $user = $this->requireUser();
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, (int) $id);
        if ($event === null) {
            throw WebException::notFound('Event not found.');
        }
        (new SocietyService($this->em))->assertOrganizer($user['id'], (int) $event->getSociety()->getId());

        try {
            $this->makeService()->scanQrCheckIn((int) $id, $this->postString('qr_payload'), $user['id']);
            SessionManager::flash('success', 'Check-in verified and logged!');
        } catch (WebException $e) {
            SessionManager::flash('error', $e->getMessage());
        }
        return $this->redirect('/events/' . (int) $id . '/scanner');
    }

    #[Route('GET', '/events/{id}/attendance/export', auth: true)]
    public function exportAttendance(string $id): null
    {
        $user = $this->requireUser();
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, (int) $id);
        if ($event === null) {
            throw WebException::notFound('Event not found.');
        }
        (new SocietyService($this->em))->assertOrganizer($user['id'], (int) $event->getSociety()->getId());

        /** @var AttendanceLogRepository $attRepo */
        $attRepo = $this->em->getRepository(AttendanceLog::class);
        $logs = $attRepo->findByEvent($event, 'ASC');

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

    private function makeService(): TicketingService
    {
        $secret = (string) ($this->securityConfig['qr_hmac_secret'] ?? 'tarhub-dev-qr-secret');
        return new TicketingService($this->em, $this->apiClient, new QrHmacSigner($secret));
    }
}
