<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 — Response DTO)
 */

namespace App\DTO\Response;

use App\Entity\Ticketing\AttendanceLog;

final readonly class ScanResultResponseDTO
{
    /**
     * @param array{ticketId: int, name: string, studentId: string, checkedInAt: string}|null $attendee
     */
    public function __construct(
        public bool $ok,
        public string $status,
        public string $message,
        public ?int $checkedInCount = null,
        public ?int $confirmedCount = null,
        public ?array $attendee = null,
    ) {
    }

    public static function fromAttendanceLog(AttendanceLog $log, int $checkedInCount, int $confirmedCount): self
    {
        $ticket = $log->getTicket();
        $user = $ticket->getRegistration()->getUser();

        return new self(
            ok: true,
            status: 'checked_in',
            message: 'Check-in verified and logged!',
            checkedInCount: $checkedInCount,
            confirmedCount: $confirmedCount,
            attendee: [
                'ticketId'    => (int) $ticket->getId(),
                'name'        => $user->getName(),
                'studentId'   => $user->getStudentId(),
                'checkedInAt' => $log->getCheckedInAt()->format('Y-m-d H:i:s'),
            ],
        );
    }

    public static function rejected(string $status, string $message): self
    {
        return new self(
            ok: false,
            status: $status,
            message: $message,
        );
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        $payload = [
            'ok'      => $this->ok,
            'status'  => $this->status,
            'message' => $this->message,
        ];
        if ($this->checkedInCount !== null) {
            $payload['checkedInCount'] = $this->checkedInCount;
        }
        if ($this->confirmedCount !== null) {
            $payload['confirmedCount'] = $this->confirmedCount;
        }
        if ($this->attendee !== null) {
            $payload['attendee'] = $this->attendee;
        }
        return $payload;
    }
}
