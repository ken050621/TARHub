<?php

declare(strict_types=1);

namespace App\Entities\Module4;

final class EventRegistration
{
    private ?int $id = null;
    private string $eventRequestId;
    private string $studentId;
    private string $studentNameSnapshot;
    private ?string $studentEmailSnapshot = null;
    private ?string $venueId = null;
    private ?string $venueNameSnapshot = null;
    private string $status = 'pending_payment';
    private ?string $registeredAt = null;
    private ?string $cancelledAt = null;

    public function getId(): ?int
    {
        return $this->id;
    }

    public function setId(?int $id): void
    {
        $this->id = $id;
    }

    public function getEventRequestId(): string
    {
        return $this->eventRequestId;
    }

    public function setEventRequestId(string $eventRequestId): void
    {
        $eventRequestId = trim($eventRequestId);

        if ($eventRequestId === '') {
            throw new \InvalidArgumentException('Event request ID is required.');
        }

        $this->eventRequestId = $eventRequestId;
    }

    public function getStudentId(): string
    {
        return $this->studentId;
    }

    public function setStudentId(string $studentId): void
    {
        $studentId = trim($studentId);

        if ($studentId === '') {
            throw new \InvalidArgumentException('Student ID is required.');
        }

        $this->studentId = $studentId;
    }

    public function getStudentNameSnapshot(): string
    {
        return $this->studentNameSnapshot;
    }

    public function setStudentNameSnapshot(string $name): void
    {
        $name = trim($name);

        if ($name === '') {
            throw new \InvalidArgumentException('Student name is required.');
        }

        $this->studentNameSnapshot = $name;
    }

    public function getStudentEmailSnapshot(): ?string
    {
        return $this->studentEmailSnapshot;
    }

    public function setStudentEmailSnapshot(?string $email): void
    {
        $this->studentEmailSnapshot = $email !== null
            ? trim($email)
            : null;
    }

    public function getStatus(): string
    {
        return $this->status;
    }

    public function setStatus(string $status): void
    {
        $allowedStatuses = [
            'pending_payment',
            'confirmed',
            'cancelled',
            'checked_in',
        ];

        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException('Invalid registration status.');
        }

        $this->status = $status;
    }
}