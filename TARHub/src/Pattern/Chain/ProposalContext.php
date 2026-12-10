<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Chain of Responsibility)
 */

namespace App\Pattern\Chain;

use App\Entity\Proposal\Event;

final class ProposalContext
{
    public string $clearanceStatus = 'not_required';

    public function __construct(
        public readonly Event $event,
        public readonly int $actorId,
        public readonly string $action = 'publish',
    ) {
    }
}
