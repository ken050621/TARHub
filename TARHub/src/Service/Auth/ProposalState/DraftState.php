<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;

final class DraftState extends AbstractProposalState
{
    public function getName(): string
    {
        return 'draft';
    }

    public function edit(Society $society): void
    {
        $this->transitionTo($society, 'draft');
    }

    public function submit(Society $society): void
    {
        $this->transitionTo($society, 'pending_approval');
    }

    public function canDelete(): bool
    {
        return true;
    }
}
