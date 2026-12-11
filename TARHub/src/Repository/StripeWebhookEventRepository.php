<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Stripe webhook repository) */

namespace App\Repository;

use App\Entity\Ticketing\StripeWebhookEvent;
use Doctrine\ORM\EntityRepository;

/** @extends EntityRepository<StripeWebhookEvent> */
final class StripeWebhookEventRepository extends EntityRepository
{
}
