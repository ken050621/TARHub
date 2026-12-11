<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;

final class PendingState extends AbstractProposalState
{
    public function getName(): string
    {
        return 'pending';
    }

    public function unsubmit(Society $society): void
    {
        $this->transitionTo($society, 'draft');
    }

    public function approve(Society $society, ?string $note = null): void
    {
        $this->transitionTo($society, 'approved', $note);
    }

    public function reject(Society $society, ?string $note = null): void
    {
        $this->transitionTo($society, 'rejected', $note);
    }

    public function requestRevision(Society $society, ?string $note = null): void
    {
        $this->transitionTo($society, 'revision_requested', $note);
    }
}
