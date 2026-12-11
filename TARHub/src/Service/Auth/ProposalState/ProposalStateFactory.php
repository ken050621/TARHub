<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;
use DomainException;

final class ProposalStateFactory
{
    public static function forSociety(Society $society): SocietyProposalStateInterface
    {
        return match ($society->getStatus()) {
            'draft' => new DraftState(),
            'pending', 'pending_approval' => new PendingState(),
            'revision_requested' => new RevisionRequestedState(),
            'rejected' => new RejectedState(),
            'approved' => new ApprovedState(),
            default => throw new DomainException("Unknown society proposal state '{$society->getStatus()}'."),
        };
    }
}
