<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Factory Method)
 */

namespace App\Pattern\Factory;

use App\Entity\Auth\SocietyMembership;
use App\Entity\Auth\User;

final class AccountContextFactory
{
    /**
     * @param list<SocietyMembership> $memberships
     */
    public static function create(?User $user, array $memberships = []): AccountContextInterface
    {
        if ($user === null) {
            return new GuestContext();
        }
        if ($user->isAdmin()) {
            return new AdminContext($user);
        }

        $managed = [];
        $owned = [];
        foreach ($memberships as $m) {
            if ($m->getSociety()->getStatus() !== 'approved' || !$m->isOrganizer()) {
                continue;
            }
            $sid = (int) $m->getSociety()->getId();
            $managed[] = $sid;
            if ($m->isOwner()) {
                $owned[] = $sid;
            }
        }

        if ($managed !== []) {
            return new SocietyOwnerContext($user, array_values(array_unique($managed)), array_values(array_unique($owned)));
        }

        return new MemberContext($user);
    }
}
