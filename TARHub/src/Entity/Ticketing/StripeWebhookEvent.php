<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Stripe webhook entity) */

namespace App\Entity\Ticketing;

use App\Core\Clock;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;
use App\Repository\StripeWebhookEventRepository;

#[ORM\Entity(repositoryClass: StripeWebhookEventRepository::class)]
#[ORM\Table(name: 'stripe_webhook_events')]
class StripeWebhookEvent
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(name: 'stripe_event_id', type: 'string', length: 255, unique: true)]
    private string $stripeEventId;

    #[ORM\Column(name: 'event_type', type: 'string', length: 120)]
    private string $eventType;

    #[ORM\Column(name: 'processed_at', type: 'datetime_immutable')]
    private DateTimeImmutable $processedAt;

    public function __construct(string $eventId, string $eventType)
    {
        $this->stripeEventId = $eventId;
        $this->eventType = $eventType;
        $this->processedAt = Clock::now();
    }
}
