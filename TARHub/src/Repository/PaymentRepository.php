<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Stripe repository) */

namespace App\Repository;

use App\Entity\Ticketing\Payment;
use App\Entity\Ticketing\Registration;
use Doctrine\ORM\EntityRepository;

/** @extends EntityRepository<Payment> */
final class PaymentRepository extends EntityRepository
{
    public function isPaid(Registration $registration): bool
    {
        return $this->findOneBy([
            'registration' => $registration,
            'status' => 'paid',
        ]) instanceof Payment;
    }

    public function findPaidForRegistration(Registration $registration): ?Payment
    {
        /** @var Payment|null $payment */
        $payment = $this->findOneBy(['registration' => $registration, 'status' => 'paid']);
        return $payment;
    }
}
