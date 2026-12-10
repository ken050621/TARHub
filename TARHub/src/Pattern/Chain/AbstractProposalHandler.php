<?php

declare(strict_types=1);

namespace App\Pattern\Chain;

/**
 * Module 3 Design Pattern: Chain of Responsibility.
 */
abstract class AbstractProposalHandler
{
    private ?self $next = null;

    public function setNext(self $handler): self
    {
        $this->next = $handler;
        return $handler;
    }

    public function handle(ProposalContext $context): void
    {
        $this->process($context);
        $this->next?->handle($context);
    }

    abstract protected function process(ProposalContext $context): void;
}
