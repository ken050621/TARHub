<?php

declare(strict_types=1);

namespace App\Pattern\Observer;

/**
 * Subject in the Observer pattern: notifies all attached delivery observers.
 */
final class NotificationDispatcher
{
    /** @var list<NotificationObserverInterface> */
    private array $observers = [];

    public function attach(NotificationObserverInterface $observer): void
    {
        $this->observers[] = $observer;
    }

    /**
     * @param list<int> $userIds
     */
    public function dispatch(array $userIds, string $title, string $message): int
    {
        $total = 0;
        foreach ($this->observers as $observer) {
            $total += $observer->handle($userIds, $title, $message);
        }
        return $total;
    }
}
