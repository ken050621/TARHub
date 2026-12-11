<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\User;
use App\Entity\Proposal\Event;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'event_photos')]
class EventPhoto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Event::class)]
    #[ORM\JoinColumn(name: 'event_id', nullable: false, onDelete: 'CASCADE')]
    private Event $event;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'uploader_user_id', nullable: false)]
    private User $uploader;

    #[ORM\Column(name: 'file_name', type: 'string', length: 120)]
    private string $fileName;

    #[ORM\Column(type: 'string', length: 200, nullable: true)]
    private ?string $caption = null;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Event $event, User $uploader, string $fileName, ?string $caption = null)
    {
        $this->event = $event;
        $this->uploader = $uploader;
        $this->fileName = $fileName;
        $this->caption = $caption;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getEvent(): Event { return $this->event; }
    public function getUploader(): User { return $this->uploader; }
    public function getFileName(): string { return $this->fileName; }
    public function getCaption(): ?string { return $this->caption; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
