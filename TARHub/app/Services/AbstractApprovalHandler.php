<?php
declare(strict_types=1);

namespace App\Services;

use App\Entities\EventProposal;
use App\Security\AuthenticatedUser;
use App\Security\AuthorizationException;
use LogicException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

abstract class AbstractApprovalHandler implements ApprovalHandler
{
    private ?ApprovalHandler $next = null;
    abstract protected function stage(): string;
    abstract protected function step(): string;
    /** @return array<int, string> */
    abstract protected function roles(): array;
    protected function beforeApproval(EventProposal $proposal, AuthenticatedUser $actor): bool { return true; }

    public function setNext(?ApprovalHandler $next): void { $this->next = $next; }

    public function handle(EventProposal $proposal, AuthenticatedUser $actor, string $decision, ?string $remarks): string
    {
        if ($proposal->getStatus() !== $this->stage()) {
            if ($this->next === null) {
                throw new LogicException('No approval handler matches the proposal stage.');
            }
            return $this->next->handle($proposal, $actor, $decision, $remarks);
        }
        if (!$actor->hasRole(...$this->roles())) {
            throw new AuthorizationException('Your role is not authorized for the current approval step.');
        }
        if ($actor->getUserId() === $proposal->getProposerUserId()) {
            throw new AuthorizationException('A proposal submitter cannot approve or reject their own proposal.');
        }

        if ($decision === 'approved') {
            if (!$this->beforeApproval($proposal, $actor)) {
                return $this->step();
            }
            $proposal->setStatus($this->nextStage());
        } else {
            $proposal->setStatus(EventProposal::STATUS_REJECTED);
        }
        return $this->step();
    }

    abstract protected function nextStage(): string;
}
