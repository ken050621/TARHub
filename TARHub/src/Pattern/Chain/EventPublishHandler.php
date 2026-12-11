<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Chain of Responsibility)
 */

namespace App\Pattern\Chain;

/**
 * Handler 4: Marks the validated event as published.
 */
final class EventPublishHandler extends AbstractProposalHandler
{
    protected function process(ProposalContext $context): void
    {
        $context->event->setStatus('published');
    }
}
