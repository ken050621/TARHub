<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Entity\Auth;

use App\Core\Clock;
use App\Repository\SocietyRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SocietyRepository::class)]
#[ORM\Table(name: 'societies')]
class Society
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'owner_user_id', nullable: false)]
    private User $owner;

    #[ORM\Column(type: 'string', length: 150, unique: true)]
    private string $name;

    #[ORM\Column(type: 'string', length: 160, unique: true)]
    private string $slug;

    #[ORM\Column(type: 'text')]
    private string $description;

    #[ORM\Column(name: 'category', type: 'string', length: 100)]
    private string $category;

    #[ORM\Column(name: 'max_members', type: 'integer', nullable: true)]
    private ?int $maxMembers = null;

    /** @var array<string, int>|null Legacy databases may contain JSON null. */
    #[ORM\Column(name: 'role_quotas', type: 'json')]
    private ?array $roleQuotas = [];

    public const DEFAULT_LOCATION = 'TARUMT, Setapak, Kuala Lumpur';

    #[ORM\Column(type: 'string', length: 180, options: ['default' => self::DEFAULT_LOCATION])]
    private string $location = self::DEFAULT_LOCATION;

    /** draft | pending_approval | approved | revision_requested | rejected | deactivated */
    #[ORM\Column(type: 'string', length: 30)]
    private string $status = 'draft';

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(User $owner, string $name, string $slug, string $description, string $category, string $status = 'draft')
    {
        $this->owner = $owner;
        $this->name = $name;
        $this->slug = $slug;
        $this->description = $description;
        $this->category = $category;
        $this->status = $status;
        $this->createdAt = Clock::now();
    }

    #[ORM\Column(name: 'cover_url', length: 120, nullable: true)]
    private ?string $coverUrl = null;

    public function getCoverUrl(): ?string { return $this->coverUrl; }
    public function setCoverUrl(string $url): void { $this->coverUrl = $url; }

    public function getId(): ?int { return $this->id; }
    public function getOwner(): User { return $this->owner; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getSlug(): string { return $this->slug; }
    public function setSlug(string $slug): void { $this->slug = $slug; }
    public function getDescription(): string { return $this->description; }
    public function setDescription(string $description): void { $this->description = $description; }
    public function getCategory(): string { return $this->category; }
    public function setCategory(string $category): void { $this->category = $category; }
    public function getMaxMembers(): ?int { return $this->maxMembers; }
    public function setMaxMembers(?int $maxMembers): void { $this->maxMembers = $maxMembers; }
    /** @return array<string, int> */
    public function getRoleQuotas(): array { return $this->roleQuotas ?? []; }
    /** @param array<string, int> $roleQuotas */
    public function setRoleQuotas(array $roleQuotas): void { $this->roleQuotas = $roleQuotas; }
    public function getLocation(): string { return $this->location; }
    public function setLocation(string $location): void { $this->location = $location; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function canEditProposal(): bool
    {
        return in_array($this->status, ['draft', 'rejected', 'revision_requested'], true);
    }

    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
