<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Factory Method)
 */

namespace App\Pattern\Factory;

use App\Entity\Auth\User;

interface AccountContextInterface
{
    public function getContextType(): string;

    /** @return list<string> */
    public function getCapabilities(): array;

    public function can(string $capability): bool;

    public function getUser(): ?User;

    /** @return list<int> */
    public function getManagedSocietyIds(): array;
}
