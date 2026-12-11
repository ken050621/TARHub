<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Entity\Auth;

use App\Core\Clock;
use App\Repository\SocietyMembershipRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SocietyMembershipRepository::class)]
#[ORM\Table(name: 'society_memberships')]
#[ORM\UniqueConstraint(name: 'uniq_user_society_mem', columns: ['user_id', 'society_id'])]
class SocietyMembership
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: User::class)]
    #[ORM\JoinColumn(name: 'user_id', nullable: false, onDelete: 'CASCADE')]
    private User $user;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    /** member | co_organizer | owner */
    #[ORM\Column(name: 'member_role', type: 'string', length: 80)]
    private string $memberRole = 'member';

    /** pending | active | rejected */
    #[ORM\Column(type: 'string', length: 20)]
    private string $status = 'pending';

    #[ORM\Column(name: 'joined_at', type: 'datetime_immutable')]
    private DateTimeImmutable $joinedAt;

    public function __construct(User $user, Society $society, string $memberRole = 'member', string $status = 'pending')
    {
        $this->user = $user;
        $this->society = $society;
        $this->memberRole = $memberRole;
        $this->status = $status;
        $this->joinedAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getUser(): User { return $this->user; }
    public function getSociety(): Society { return $this->society; }
    public function getMemberRole(): string { return $this->memberRole; }
    public function setMemberRole(string $role): void { $this->memberRole = $role; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function isOrganizer(): bool { return $this->status === 'active' && in_array($this->memberRole, ['owner', 'co_organizer'], true); }
    public function isOwner(): bool { return $this->status === 'active' && $this->memberRole === 'owner'; }
    public function getJoinedAt(): DateTimeImmutable { return $this->joinedAt; }
}
