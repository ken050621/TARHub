<?php

declare(strict_types=1);

namespace App\Pattern\State;

final class ReimbursedState extends AbstractClaimState
{
    public function getName(): string { return 'reimbursed'; }
    public function allowedNextStates(): array { return []; }
}
