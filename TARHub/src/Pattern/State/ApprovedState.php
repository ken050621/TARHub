<?php

declare(strict_types=1);

namespace App\Pattern\State;

final class ApprovedState extends AbstractClaimState
{
    public function getName(): string { return 'approved'; }
    public function allowedNextStates(): array { return ['reimbursed']; }
}
