<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Factory Method)
 */

namespace App\Pattern\Factory;

use App\Entity\Auth\User;

final readonly class GuestContext implements AccountContextInterface
{
    public function getContextType(): string { return 'guest'; }
    public function getCapabilities(): array { return ['events.discover', 'societies.discover']; }
    public function can(string $capability): bool { return in_array($capability, $this->getCapabilities(), true); }
    public function getUser(): ?User { return null; }
    public function getManagedSocietyIds(): array { return []; }
}
