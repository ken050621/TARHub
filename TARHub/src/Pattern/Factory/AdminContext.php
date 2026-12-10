<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Factory Method)
 */

namespace App\Pattern\Factory;

use App\Entity\Auth\User;

final readonly class AdminContext implements AccountContextInterface
{
    public function __construct(private User $user)
    {
    }

    public function getContextType(): string { return 'admin'; }

    public function getCapabilities(): array
    {
        return [
            'events.discover', 'societies.discover', 'admin.users_manage',
            'admin.societies_approve', 'admin.pools_configure', 'admin.categories_manage',
            'admin.venues_manage', 'admin.reconciliation_final_signoff', 'admin.content_moderate',
        ];
    }

    public function can(string $capability): bool { return in_array($capability, $this->getCapabilities(), true); }
    public function getUser(): ?User { return $this->user; }
    public function getManagedSocietyIds(): array { return []; }
}
