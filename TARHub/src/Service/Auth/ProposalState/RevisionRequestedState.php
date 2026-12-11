<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;

final class RevisionRequestedState extends AbstractProposalState
{
    public function getName(): string
    {
        return 'revision_requested';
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
