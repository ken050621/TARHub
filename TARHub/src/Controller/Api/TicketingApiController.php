<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Controller\Api;

use App\DTO\Response\IfaResponseDTO;
use App\DTO\Response\SocietyEarningsResponseDTO;
use App\Entity\Ticketing\AttendanceLog;
use App\Entity\Ticketing\Payment;
use App\Entity\Ticketing\Registration;
use App\Repository\AttendanceLogRepository;
use App\Repository\PaymentRepository;
use App\Repository\RegistrationRepository;
use App\Router\Route;
use App\Service\Ticketing\PromoCodeService;
use App\Utils\MoneyMath;

/**
 * Module 4 Exposed REST APIs (IFA Compliant):
 * - GET /api/v1/tickets/revenue/{eventId}
 * - GET /api/v1/tickets/society-earnings/{societyId}
 * - GET /api/v1/attendance/verify?userId={uid}&eventId={eid}
 * - GET /api/v1/users/{userId}/event-history
 * - GET /api/v1/events/{eventId}/attendees
 * - GET /api/v1/events/{eventId}/promos
 */
final readonly class TicketingApiController extends ApiController
{
    #[Route('GET', '/api/v1/tickets/revenue/{eventId}', apiKey: true)]
    public function revenue(string $eventId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        $eid = (int) $eventId;
        /** @var list<Registration> $regs */
        $regs = $this->em->getRepository(Registration::class)->findBy(['event' => $eid]);
        /** @var PaymentRepository $paymentRepo */
        $paymentRepo = $this->em->getRepository(Payment::class);

        $gross = '0.00';
        $paidCount = 0;
        $ticketAmounts = [];
        foreach ($regs as $r) {
            $payment = $paymentRepo->findPaidForRegistration($r);
            if ($payment !== null && in_array($r->getStatus(), ['confirmed', 'forfeited'], true)) {
                $gross = MoneyMath::add($gross, $r->getAmountPaid());
                $paidCount++;
                $ticketAmounts[] = [
                    'registrationId' => (int) $r->getId(),
                    'amountPaid' => $r->getAmountPaid(),
                    'currency' => strtoupper($payment->getCurrency()),
                    'environment' => $payment->getEnvironment(),
                ];
            }
        }

        return $this->ok([
            'eventId'            => $eid,
            'grossTicketRevenue' => $gross,
            'paidTicketsCount'   => $paidCount,
            'ticketAmounts'      => $ticketAmounts,
        ], 'Gross ticket revenue calculated.', $reqId);
    }

    #[Route('GET', '/api/v1/tickets/society-earnings/{societyId}', apiKey: true)]
    public function societyEarnings(string $societyId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        $sid = (int) $societyId;

        /** @var RegistrationRepository $regRepo */
        $regRepo = $this->em->getRepository(Registration::class);
        $regs = $regRepo->findPaidEligibleForSociety($sid);
        /** @var PaymentRepository $paymentRepo */
        $paymentRepo = $this->em->getRepository(Payment::class);

        $total = '0.00';
        $paidCount = 0;
        $ticketAmounts = [];
        foreach ($regs as $r) {
            $payment = $paymentRepo->findPaidForRegistration($r);
            if ($payment !== null) {
                $total = MoneyMath::add($total, $r->getAmountPaid());
                $paidCount++;
                $ticketAmounts[] = [
                    'registrationId' => (int) $r->getId(),
                    'eventId' => (int) $r->getEvent()->getId(),
                    'amountPaid' => $r->getAmountPaid(),
                    'currency' => strtoupper($payment->getCurrency()),
                    'environment' => $payment->getEnvironment(),
                ];
            }
        }

        $dto = new SocietyEarningsResponseDTO($sid, $total, $paidCount);
        return $this->ok(array_merge($dto->toArray(), ['ticketAmounts' => $ticketAmounts]), 'Society ticket earnings aggregated.', $reqId);
    }

    #[Route('GET', '/api/v1/attendance/verify', apiKey: true)]
    public function verifyAttendance(): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        $userId = (int) ($_GET['userId'] ?? 0);
        $eventId = (int) ($_GET['eventId'] ?? 0);

        /** @var AttendanceLogRepository $attRepo */
        $attRepo = $this->em->getRepository(AttendanceLog::class);
        $log = $attRepo->findOneByUserAndEvent($userId, $eventId);

        return $this->ok([
            'userId'      => $userId,
            'eventId'     => $eventId,
            'checkedIn'   => $log instanceof AttendanceLog,
            'checkedInAt' => $log instanceof AttendanceLog ? $log->getCheckedInAt()->format('Y-m-d H:i:s') : null,
        ], 'Attendance verification complete.', $reqId);
    }

    #[Route('GET', '/api/v1/users/{userId}/event-history', apiKey: true)]
    public function eventHistory(string $userId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        /** @var AttendanceLogRepository $attRepo */
        $attRepo = $this->em->getRepository(AttendanceLog::class);
        $logs = $attRepo->findHistoryByUser((int) $userId);

        $history = [];
        foreach ($logs as $l) {
            $ev = $l->getTicket()->getRegistration()->getEvent();
            $history[] = [
                'eventId'     => $ev->getId(),
                'eventTitle'  => $ev->getTitle(),
                'checkedInAt' => $l->getCheckedInAt()->format('Y-m-d H:i:s'),
            ];
        }

        return $this->ok(['userId' => (int) $userId, 'history' => $history], 'Event participation history retrieved.', $reqId);
    }

    #[Route('GET', '/api/v1/events/{eventId}/attendees', apiKey: true)]
    public function attendees(string $eventId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        /** @var list<Registration> $regs */
        $regs = $this->em->getRepository(Registration::class)->findBy([
            'event'  => (int) $eventId,
            'status' => 'confirmed',
        ]);

        $userIds = array_values(array_unique(array_map(static fn (Registration $r): int => (int) $r->getUser()->getId(), $regs)));
        return $this->ok(['eventId' => (int) $eventId, 'userIds' => $userIds], 'Confirmed attendees retrieved.', $reqId);
    }

    #[Route('GET', '/api/v1/events/{eventId}/promos', apiKey: true)]
    public function promos(string $eventId): IfaResponseDTO
    {
        $reqId = $this->extractRequestId();
        $payload = (new PromoCodeService($this->em))->getApiSummaryForEvent((int) $eventId);
        if ($payload === null) {
            return $this->fail('Event not found.', [], $reqId);
        }

        return $this->ok($payload, 'Event promo codes retrieved.', $reqId);
    }
}
