<?php

declare(strict_types=1);

namespace App\Service\Auth\ProposalState;

use App\Entity\Auth\Society;
use DomainException;

abstract class AbstractProposalState implements SocietyProposalStateInterface
{
    abstract public function getName(): string;

    public function edit(Society $society): void
    {
        $this->disallow('edit');
    }

    public function submit(Society $society): void
    {
        $this->disallow('submit');
    }

    public function unsubmit(Society $society): void
    {
        $this->disallow('unsubmit');
    }

    public function approve(Society $society, ?string $note = null): void
    {
        $this->disallow('approve');
    }

    public function reject(Society $society, ?string $note = null): void
    {
        $this->disallow('reject');
    }

    public function requestRevision(Society $society, ?string $note = null): void
    {
        $this->disallow('request revision');
    }

    public function canDelete(): bool
    {
        return false;
    }

    protected function transitionTo(Society $society, string $status, ?string $note = null): void
    {
        $society->setStatus($status);
        if ($note !== null && method_exists($society, 'setAdminNote')) {
            $society->setAdminNote($note);
        }
    }

    private function disallow(string $action): never
    {
        throw new DomainException("Cannot {$action} a society proposal from state '{$this->getName()}'.");
    }
}
