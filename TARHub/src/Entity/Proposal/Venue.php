<?php

declare(strict_types=1);

namespace App\Entity\Proposal;

use Doctrine\ORM\Mapping as ORM;

#[ORM\Entity]
#[ORM\Table(name: 'venues')]
class Venue
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private ?int $id = null;

    #[ORM\Column(type: 'string', length: 120, unique: true)]
    private string $name;

    #[ORM\Column(type: 'string', length: 120)]
    private string $building;

    #[ORM\Column(type: 'string', length: 140, options: ['default' => 'TARUMT, Setapak, Kuala Lumpur'])]
    private string $location = 'TARUMT, Setapak, Kuala Lumpur';

    #[ORM\Column(type: 'integer')]
    private int $capacity;

    #[ORM\Column(name: 'is_active', type: 'boolean')]
    private bool $isActive = true;

    public function __construct(
        string $name,
        string $building,
        int $capacity,
        string $location = 'TARUMT, Setapak, Kuala Lumpur',
    ) {
        $this->name = $name;
        $this->building = $building;
        $this->capacity = $capacity;
        $this->location = $location;
    }

    public function getId(): ?int { return $this->id; }
    public function getName(): string { return $this->name; }
    public function getBuilding(): string { return $this->building; }
    public function getLocation(): string { return $this->location; }
    public function setLocation(string $location): void { $this->location = $location; }
    public function getCapacity(): int { return $this->capacity; }
    public function isActive(): bool { return $this->isActive; }
    public function setActive(bool $active): void { $this->isActive = $active; }
}
