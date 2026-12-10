<?php

declare(strict_types=1);

namespace App\Pattern\Observer;

/**
 * Module 2 Design Pattern: Observer.
 */
interface NotificationObserverInterface
{
    /**
     * @param list<int> $userIds
     */
    public function handle(array $userIds, string $title, string $message): int;
}
