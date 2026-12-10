<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Chain of Responsibility)
 */

namespace App\Pattern\Chain;

use App\Exception\WebException;
use App\Service\Auth\SocietyService;
use Doctrine\ORM\EntityManagerInterface;

/**
 * Handler 1: Verifies society ownership/co-organizer status & Admin-approved society (IDOR mitigation).
 */
final class SocietyOwnershipHandler extends AbstractProposalHandler
{
    public function __construct(private readonly EntityManagerInterface $em)
    {
    }

    protected function process(ProposalContext $context): void
    {
        $society = $context->event->getSociety();
        if ($society->getStatus() !== 'approved') {
            throw WebException::forbidden('Events can only be created or published under an Admin-approved society.');
        }

        (new SocietyService($this->em))->assertOrganizer($context->actorId, (int) $society->getId());
    }
}
