<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 1 — Response DTO)
 */

namespace App\DTO\Response;

use App\Entity\Auth\Society;
use App\Entity\Auth\SocietyMembership;

final readonly class MembershipCheckResponseDTO
{
    public function __construct(
        public int $societyId,
        public int $userId,
        public bool $societyApproved,
        public bool $isActiveMember,
        public bool $isOrganizer,
        public bool $isOwner,
        public string $memberRole,
        public string $membershipStatus,
    ) {
    }

    public static function fromEntities(Society $society, int $userId, ?SocietyMembership $m): self
    {
        return new self(
            (int) $society->getId(),
            $userId,
            $society->getStatus() === 'approved',
            $m !== null && $m->getStatus() === 'active',
            $m !== null && $m->isOrganizer(),
            $m !== null && $m->isOwner(),
            $m?->getMemberRole() ?? 'none',
            $m?->getStatus() ?? 'none',
        );
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'societyId'        => $this->societyId,
            'userId'           => $this->userId,
            'societyApproved'  => $this->societyApproved,
            'isActiveMember'   => $this->isActiveMember,
            'isOrganizer'      => $this->isOrganizer,
            'isOwner'          => $this->isOwner,
            'memberRole'       => $this->memberRole,
            'membershipStatus' => $this->membershipStatus,
        ];
    }
}
