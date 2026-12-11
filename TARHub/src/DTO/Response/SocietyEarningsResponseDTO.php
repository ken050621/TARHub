<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 — Response DTO)
 */

namespace App\DTO\Response;

final readonly class SocietyEarningsResponseDTO
{
    public function __construct(
        public int $societyId,
        public string $totalEarnings,
        public int $paidTicketsCount,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'societyId'        => $this->societyId,
            'totalEarnings'    => $this->totalEarnings,
            'paidTicketsCount' => $this->paidTicketsCount,
        ];
    }
}
