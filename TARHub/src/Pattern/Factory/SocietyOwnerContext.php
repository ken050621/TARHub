<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Factory Method)
 */

namespace App\Pattern\Factory;

use App\Entity\Auth\User;

final readonly class SocietyOwnerContext implements AccountContextInterface
{
    /**
     * @param list<int> $managedSocietyIds
     * @param list<int> $ownedSocietyIds
     */
    public function __construct(
        private User $user,
        private array $managedSocietyIds,
        private array $ownedSocietyIds,
    ) {
    }

    public function getContextType(): string { return 'society_organizer'; }

    public function getCapabilities(): array
    {
        $caps = [
            'events.discover', 'societies.discover', 'societies.join', 'societies.draft_create',
            'events.rsvp', 'chat.member_rooms', 'claims.submit', 'reviews.write',
            'portal.manage_society', 'portal.roster_review', 'portal.events_manage',
            'portal.qr_scan', 'portal.treasury_view', 'portal.claims_review',
        ];
        if ($this->ownedSocietyIds !== []) {
            $caps[] = 'portal.appoint_co_organizer';
            $caps[] = 'portal.treasury_decrypt';
            $caps[] = 'portal.reconciliation_owner_signoff';
        }
        return $caps;
    }

    public function can(string $capability): bool { return in_array($capability, $this->getCapabilities(), true); }
    public function getUser(): ?User { return $this->user; }
    public function getManagedSocietyIds(): array { return $this->managedSocietyIds; }
}
