<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Observer Pattern)
 */

namespace App\Pattern\Observer;

use App\Entity\Auth\User;
use App\Entity\Discovery\Notification;
use Doctrine\ORM\EntityManagerInterface;

final readonly class EmailOutboxObserver implements NotificationObserverInterface
{
    public function __construct(private EntityManagerInterface $em)
    {
    }

    public function handle(array $userIds, string $title, string $message): int
    {
        $count = 0;
        foreach (array_unique($userIds) as $uid) {
            /** @var User|null $user */
            $user = $this->em->find(User::class, $uid);
            if ($user === null) {
                continue;
            }
            $this->em->persist(new Notification($user, 'email_outbox', $title, $message));
            $count++;
        }
        $this->em->flush();
        return $count;
    }
}
