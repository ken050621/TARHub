<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5)
 */

namespace App\Entity\Treasury;

use App\Core\Clock;
use App\Entity\Auth\Society;
use App\Repository\SocietyAccountRepository;
use DateTimeImmutable;
use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity(repositoryClass: SocietyAccountRepository::class)]
#[ORM\Table(name: 'society_accounts')]
#[ORM\UniqueConstraint(name: 'uniq_soc_term', columns: ['society_id', 'academic_term'])]
class SocietyAccount
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\ManyToOne(targetEntity: Society::class)]
    #[ORM\JoinColumn(name: 'society_id', nullable: false, onDelete: 'CASCADE')]
    private Society $society;

    #[ORM\Column(name: 'academic_term', type: 'string', length: 30)]
    private string $academicTerm;

    #[ORM\Column(name: 'opening_balance', type: 'decimal', precision: 12, scale: 2)]
    private string $openingBalance;

    #[ORM\Column(name: 'semester_pool_cap', type: 'decimal', precision: 12, scale: 2)]
    private string $semesterPoolCap;

    #[ORM\Column(name: 'created_at', type: 'datetime_immutable')]
    private DateTimeImmutable $createdAt;

    public function __construct(Society $society, string $academicTerm, string $openingBalance = '0.00', string $semesterPoolCap = '5000.00')
    {
        $this->society = $society;
        $this->academicTerm = $academicTerm;
        $this->openingBalance = $openingBalance;
        $this->semesterPoolCap = $semesterPoolCap;
        $this->createdAt = Clock::now();
    }

    public function getId(): ?int { return $this->id; }
    public function getSociety(): Society { return $this->society; }
    public function getAcademicTerm(): string { return $this->academicTerm; }
    public function getOpeningBalance(): string { return $this->openingBalance; }
    public function getSemesterPoolCap(): string { return $this->semesterPoolCap; }
    public function setSemesterPoolCap(string $cap): void { $this->semesterPoolCap = $cap; }
    public function getCreatedAt(): DateTimeImmutable { return $this->createdAt; }
}
