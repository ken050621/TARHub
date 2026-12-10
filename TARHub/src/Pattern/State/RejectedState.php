<?php

declare(strict_types=1);

namespace App\Pattern\State;

final class RejectedState extends AbstractClaimState
{
    public function getName(): string { return 'rejected'; }
    public function allowedNextStates(): array { return []; }
}
