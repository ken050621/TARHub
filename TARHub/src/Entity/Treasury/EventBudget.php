<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use App\Core\Clock;
use App\Entity\Proposal\Event;
use App\Repository\EventBudgetRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: EventBudgetRepository::class)]
#[ORM\Table(name: 'event_budgets')]
class EventBudget
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: SocietyAccount::class)]
    #[ORM\JoinColumn(name: 'society_account_id', nullable: false, onDelete: 'CASCADE')]
    private SocietyAccount $societyAccount;

    #[ORM\OneToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, unique: true, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\Column(name: 'ceiling_amount', type: 'decimal', precision: 12, scale: 2)]
    private string $ceilingAmount;

    #[ORM\Column(type: 'string', length: 20)]
    private string $status = 'active';

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(SocietyAccount $societyAccount, Event $event, string $ceilingAmount)
    {
        $this->societyAccount = $societyAccount;
        $this->event = $event;
        $this->ceilingAmount = $ceilingAmount;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSocietyAccount(): SocietyAccount { return $this->societyAccount; }
    public function getEvent(): Event { return $this->event; }
    public function getCeilingAmount(): string { return $this->ceilingAmount; }
    public function setCeilingAmount(string $amount): void { $this->ceilingAmount = $amount; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
