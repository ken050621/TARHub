<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Response DTO)
 */

namespace App\DTO\Response;

final readonly class ClearanceResultResponseDTO
{
    public function __construct(
        public bool $idempotentReplay,
        public string $decisionStatus,
        public string $availableBalanceSnapshot,
        public string $remarks,
    ) {
    }

    /** @return array<string, mixed> */
    public function toArray(): array
    {
        return [
            'idempotent_replay'          => $this->idempotentReplay,
            'decision_status'            => $this->decisionStatus,
            'available_balance_snapshot' => $this->availableBalanceSnapshot,
            'remarks'                    => $this->remarks,
        ];
    }
}
