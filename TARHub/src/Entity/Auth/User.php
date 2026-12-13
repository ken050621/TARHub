<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1)
 */

namespace App\Entity\Auth;

use App\Core\Clock;
use App\Repository\UserRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: UserRepository::class)]
#[ORM\Table(name: 'users')]
class User
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 120)]
    private string $name;

    #[ORM\Column(type: 'string', length: 180, unique: true)]
    private string $email;

    #[ORM\Column(name: 'student_id', type: 'string', length: 40, unique: true)]
    private string $studentId;

    #[ORM\Column(name: 'password_hash', type: 'string', length: 255)]
    private string $passwordHash;

    /** Strictly 'user' or 'admin' (2-account model). */
    #[ORM\Column(name: 'account_role', type: 'string', length: 20)]
    private string $accountRole = 'user';

    #[ORM\Column(type: 'string', length: 20)]
    private string $status = 'active';

    #[ORM\Column(type: 'text', nullable: true)]
    private ?string $bio = null;

    #[ORM\Column(type: 'string', length: 30, nullable: true)]
    private ?string $phone = null;

    /** @var list<string> */
    #[ORM\Column(name: 'interest_tags', type: 'json')]
    private array $interestTags = [];

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(
        string $name,
        string $email,
        string $studentId,
        string $passwordHash,
        string $accountRole = 'user',
    ) {
        $this->name = $name;
        $this->email = strtolower(trim($email));
        $this->studentId = strtoupper(trim($studentId));
        $this->passwordHash = $passwordHash;
        $this->accountRole = $accountRole === 'admin' ? 'admin' : 'user';
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function setName(string $name): void { $this->name = $name; }
    public function getEmail(): string { return $this->email; }
    public function getStudentId(): string { return $this->studentId; }
    public function getPasswordHash(): string { return $this->passwordHash; }
    public function setPasswordHash(string $passwordHash): void { $this->passwordHash = $passwordHash; }
    public function getAccountRole(): string { return $this->accountRole; }
    public function isAdmin(): bool { return $this->accountRole === 'admin'; }
    public function getStatus(): string { return $this->status; }
    public function setStatus(string $status): void { $this->status = $status; }
    public function getBio(): ?string { return $this->bio; }
    public function setBio(?string $bio): void { $this->bio = $bio; }
    public function getPhone(): ?string { return $this->phone; }
    public function setPhone(?string $phone): void { $this->phone = $phone; }

    /** @return list<string> */
    public function getInterestTags(): array { return $this->interestTags; }

    /** @param list<string> $tags */
    public function setInterestTags(array $tags): void { $this->interestTags = array_values(array_unique($tags)); }

    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
