<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 3) */

namespace App\Service\Proposal;

use App\Entity\Proposal\Venue;
use App\Exception\WebException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class VenueService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function add(string $name, string $building, string $location, int $capacity): void
    {
        if ($name === '' || $building === '' || $location === '' || $capacity < 1
            || mb_strlen($name, 'UTF-8') > 120 || mb_strlen($building, 'UTF-8') > 120 || mb_strlen($location, 'UTF-8') > 140) {
            throw WebException::unprocessable('Enter a valid venue name, building, location, and positive capacity.');
        }
        if ($this->em->getRepository(Venue::class)->findOneBy(['name' => $name]) !== null) {
            throw WebException::conflict('A venue with that name already exists.');
        }

        $this->em->persist(new Venue($name, $building, $capacity, $location));
        $this->em->flush();
    }

    public function setStatus(int $venueId, string $status): void
    {
        $venue = $this->em->find(Venue::class, $venueId);
        if ($venue === null || !in_array($status, ['active', 'inactive'], true)) {
            throw WebException::unprocessable('Choose a valid venue and status.');
        }

        $venue->setActive($status === 'active');
        $this->em->flush();
    }
}
