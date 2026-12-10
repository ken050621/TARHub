<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4)
 */

namespace App\Entity\Ticketing;

use App\Core\Clock;
use App\Entity\Auth\User;
use App\Repository\AttendanceLogRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: AttendanceLogRepository::class)]
#[ORM\Table(name: 'attendance_logs')]
class AttendanceLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\OneToOne(targetEntity: Ticket::class)]
    #[ORM\JoinColumn(name: 'ticket_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private Ticket $ticket;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'scanner_user_id', nullable: false)]
    private User $scanner;

    #[ORM\Column(name: 'checked_in_at', type: 'datetime_immutable')]
    private DateTimeImmutable $checkedInAt;

    public function __construct(Ticket $ticket, User $scanner)
    {
        $this->ticket = $ticket;
        $this->scanner = $scanner;
        $this->checkedInAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getTicket(): Ticket { return $this->ticket; }
    public function getScanner(): User { return $this->scanner; }
    public function getCheckedInAt(): DateTimeImmutable { return $this->checkedInAt; }
}
