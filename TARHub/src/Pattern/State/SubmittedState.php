<?php

declare(strict_types=1);

namespace App\Pattern\State;

final class SubmittedState extends AbstractClaimState
{
    public function getName(): string { return 'submitted'; }
    public function allowedNextStates(): array { return ['amendment_requested', 'approved', 'rejected']; }
}
