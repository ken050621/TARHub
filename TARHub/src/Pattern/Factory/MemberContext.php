<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Factory Method)
 */

namespace App\Pattern\Factory;

use App\Entity\Auth\User;

final readonly class MemberContext implements AccountContextInterface
{
    public function __construct(private User $user)
    {
    }

    public function getContextType(): string { return 'member'; }

    public function getCapabilities(): array
    {
        return [
            'events.discover', 'societies.discover', 'societies.join', 'societies.draft_create',
            'events.rsvp', 'chat.member_rooms', 'claims.submit', 'reviews.write',
        ];
    }

    public function can(string $capability): bool { return in_array($capability, $this->getCapabilities(), true); }
    public function getUser(): ?User { return $this->user; }
    public function getManagedSocietyIds(): array { return []; }
}
