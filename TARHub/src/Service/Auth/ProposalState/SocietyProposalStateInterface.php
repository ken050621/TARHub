<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;

interface SocietyProposalStateInterface
{
    public function getName(): string;

    public function edit(Society $society): void;

    public function submit(Society $society): void;

    public function unsubmit(Society $society): void;

    public function approve(Society $society, ?string $note = null): void;

    public function reject(Society $society, ?string $note = null): void;

    public function requestRevision(Society $society, ?string $note = null): void;

    public function canDelete(): bool;
}
