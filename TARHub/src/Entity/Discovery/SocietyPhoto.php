<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1/2 - Society Photo Album)
 */

namespace App\Entity\Discovery;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'society_photos')]
class SocietyPhoto
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'uploaded_by_user_id', nullable: false, onDelete: 'CASCADE')]
    private User $uploadedBy;

    #[ORM\Column(name: 'image_url', type: 'string', length: 255)]
    private string $imageUrl;

    #[ORM\Column(name: 'album_title', type: 'string', length: 120)]
    private string $albumTitle;

    #[ORM\Column(type: 'string', length: 240)]
    private string $caption;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Society $society, User $uploadedBy, string $imageUrl, string $albumTitle, string $caption)
    {
        $this->society = $society;
        $this->uploadedBy = $uploadedBy;
        $this->imageUrl = $imageUrl;
        $this->albumTitle = trim($albumTitle) !== '' ? trim($albumTitle) : 'Society Highlights';
        $this->caption = trim($caption);
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSociety(): Society { return $this->society; }
    public function getUploadedBy(): User { return $this->uploadedBy; }
    public function getImageUrl(): string { return $this->imageUrl; }
    public function getAlbumTitle(): string { return $this->albumTitle; }
    public function getCaption(): string { return $this->caption; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
