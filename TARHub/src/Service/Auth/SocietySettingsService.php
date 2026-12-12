<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 & 3 — Society Capacity & Committee Role Settings)
 */

namespace App\Service\Auth;

use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;
use App\Exception\WebException;
use Doctrine\ORM\EntityManagerInterface;

final readonly class SocietySettingsService
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    /** @param array<string, mixed> $input */
    public function updateSettings(Society $society, array $input): Society
    {
        $maxMembers = $this->parseMaxMembers($society, (string) ($input['max_members'] ?? ''));
        $quotas = $this->parseRoleQuotas($input['role_name'] ?? [], $input['role_slots'] ?? []);
        $this->assertQuotasCoverActiveMembers($society, $quotas);

        $society->setMaxMembers($maxMembers);
        $society->setRoleQuotas($quotas);
        $this->em->flush();

        return $society;
    }

    public function assignCommitteeRole(SocietyMembership $membership, string $role): SocietyMembership
    {
        $society = $membership->getSociety();
        $role = trim($role);

        if ($role === 'member') {
            $membership->setMemberRole('member');
            $this->em->flush();
            return $membership;
        }

        if (!array_key_exists($role, $society->getRoleQuotas())) {
            throw WebException::unprocessable('Choose a configured committee role.');
        }
        if ($membership->getMemberRole() !== $role) {
            $count = $this->countActiveMembersWithRole($society, $role);
            if ($count >= $society->getRoleQuotas()[$role]) {
                throw WebException::conflict("The {$role} role has no slots remaining.");
            }
        }

        $membership->setMemberRole($role);
        $this->em->flush();

        return $membership;
    }

    private function parseMaxMembers(Society $society, string $raw): ?int
    {
        $rawLimit = trim($raw);
        if ($rawLimit === '') {
            return null;
        }
        if (!ctype_digit($rawLimit) || (int) $rawLimit < 1) {
            throw WebException::unprocessable('Member limit must be a positive whole number or left blank.');
        }
        $maxMembers = (int) $rawLimit;
        $activeCount = $this->em->getRepository(SocietyMembership::class)->count([
            'society' => $society,
            'status'  => 'active',
        ]);
        if ($maxMembers < $activeCount) {
            throw WebException::conflict("Member limit cannot be lower than the current {$activeCount} active members.");
        }
        return $maxMembers;
    }

    /**
     * @param mixed $names
     * @param mixed $slots
     * @return array<string, int>
     */
    private function parseRoleQuotas(mixed $names, mixed $slots): array
    {
        if (!is_array($names) || !is_array($slots) || count($names) !== count($slots)) {
            throw WebException::unprocessable('Provide matching committee role names and slot counts.');
        }

        $quotas = [];
        foreach ($names as $index => $rawName) {
            $name = trim((string) $rawName);
            $slotValue = trim((string) ($slots[$index] ?? ''));
            if ($name === '' && $slotValue === '') {
                continue;
            }
            $this->validateRoleEntry($name, $slotValue, $quotas);
            $quotas[$name] = (int) $slotValue;
        }

        return $quotas;
    }

    /** @param array<string, int> $quotas */
    private function validateRoleEntry(string $name, string $slotValue, array $quotas): void
    {
        if ($name === '' || !mb_check_encoding($name, 'UTF-8') || mb_strlen($name, 'UTF-8') > 80) {
            throw WebException::unprocessable('Committee role names must be 1 to 80 characters.');
        }
        if (in_array(strtolower($name), ['owner', 'co_organizer', 'member'], true)) {
            throw WebException::unprocessable('Owner, Co-Organizer, and Member are reserved roles.');
        }
        if (!ctype_digit($slotValue) || (int) $slotValue < 1) {
            throw WebException::unprocessable("Enter a positive slot count for {$name}.");
        }
        foreach (array_keys($quotas) as $existingName) {
            if (strcasecmp($existingName, $name) === 0) {
                throw WebException::unprocessable('Committee role names must be unique.');
            }
        }
    }

    /** @param array<string, int> $quotas */
    private function assertQuotasCoverActiveMembers(Society $society, array $quotas): void
    {
        $activeByRole = $this->countActiveMembersByRole($society);
        foreach ($activeByRole as $role => $count) {
            if (isset($quotas[$role]) && $quotas[$role] < $count) {
                throw WebException::conflict("Quota for {$role} cannot be lower than its {$count} current members.");
            }
            if (!in_array($role, ['owner', 'co_organizer', 'member'], true) && !isset($quotas[$role]) && $count > 0) {
                throw WebException::conflict("Keep the {$role} role configured while active members still hold it.");
            }
        }
    }

    private function countActiveMembersWithRole(Society $society, string $role): int
    {
        return $this->em->getRepository(SocietyMembership::class)->count([
            'society'    => $society,
            'status'     => 'active',
            'memberRole' => $role,
        ]);
    }

    /** @return array<string, int> */
    private function countActiveMembersByRole(Society $society): array
    {
        $rows = $this->em->getRepository(SocietyMembership::class)->findBy([
            'society' => $society,
            'status'  => 'active',
        ]);
        $counts = [];
        foreach ($rows as $row) {
            $role = $row->getMemberRole();
            $counts[$role] = ($counts[$role] ?? 0) + 1;
        }
        return $counts;
    }
}
