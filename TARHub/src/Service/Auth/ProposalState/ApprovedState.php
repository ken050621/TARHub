<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;

final class ApprovedState extends AbstractProposalState
{
    public function getName(): string
    {
        return 'approved';
    }

    public function edit(Society $society): void
    {
    }
}
