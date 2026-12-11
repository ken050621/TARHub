<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — State Pattern)
 */

namespace App\Pattern\State;

use App\Entity\Treasury\ExpenseClaim;

interface ClaimStateInterface
{
    public function getName(): string;

    /** @return list<string> */
    public function allowedNextStates(): array;

    public function transition(ExpenseClaim $claim, string $targetStatus, int $actorUserId, string $remarks = ''): void;
}
