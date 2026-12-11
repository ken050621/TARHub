<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3)
 */

namespace App\Entity\Proposal;

use App\Core\Clock;
use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'event_audit_logs')]
class EventAuditLog
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'actor_user_id', nullable: false)]
    private User $actor;

    #[ORM\Column(type: 'string', length: 30)]
    private string $action;

    #[ORM\Column(type: 'text')]
    private string $remarks;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Event $event, User $actor, string $action, string $remarks)
    {
        $this->event = $event;
        $this->actor = $actor;
        $this->action = $action;
        $this->remarks = $remarks;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getEvent(): Event { return $this->event; }
    public function getActor(): User { return $this->actor; }
    public function getAction(): string { return $this->action; }
    public function getRemarks(): string { return $this->remarks; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
