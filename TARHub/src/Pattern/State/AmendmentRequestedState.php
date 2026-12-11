<?php

declare(strict_types=1);

namespace App\Pattern\State;

final class AmendmentRequestedState extends AbstractClaimState
{
    public function getName(): string { return 'amendment_requested'; }
    public function allowedNextStates(): array { return ['submitted', 'rejected']; }
}
