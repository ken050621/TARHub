<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2)
 */

namespace App\Service\Discovery;

use App\Core\Clock;
use App\Core\InternalApiClient;
use App\Entity\Auth\User;
use App\Entity\Discovery\Bookmark;
use App\Entity\Discovery\EventComment;
use App\Entity\Discovery\EventReview;
use App\Entity\Proposal\Event;
use App\Exception\WebException;
use App\Pattern\Observer\EmailOutboxObserver;
use App\Pattern\Observer\InAppNotificationObserver;
use App\Pattern\Observer\NotificationDispatcher;
use DateTimeImmutable;
use Doctrine\ORM\EntityManagerInterface;

final readonly class DiscoveryService
{
    public function __construct(
        private EntityManagerInterface $em,
        private InternalApiClient $apiClient,
    ) {
    }

    /**
     * @return list<array<string, mixed>>
     */
    public function searchPublishedEvents(
        string $q = '',
        string $category = '',
        string $mode = '',
        string $location = '',
        string $day = '',
        string $access = '',
    ): array {
        $resp = $this->apiClient->get('/api/v1/events/published');
        $events = is_array($resp['data']['events'] ?? null) ? $resp['data']['events'] : [];
        return self::filterEvents($events, $q, $category, $mode, $location, $day, $access);
    }

    /**
     * Strict AND filter: every supplied criterion (query, location, category, mode, day, access) must match.
     *
     * @param list<array<string, mixed>> $events
     * @return list<array<string, mixed>>
     */
    public static function filterEvents(
        array $events,
        string $q = '',
        string $category = '',
        string $mode = '',
        string $location = '',
        string $day = '',
        string $access = '',
    ): array {
        return array_values(array_filter(
            $events,
            static fn (array $ev): bool => self::matchesAllCriteria($ev, $q, $category, $mode, $location, $day, $access)
        ));
    }

    /**
     * @param array<string, mixed> $ev
     */
    private static function matchesAllCriteria(
        array $ev,
        string $q,
        string $category,
        string $mode,
        string $location,
        string $day = '',
        string $access = '',
    ): bool {
        if ($category !== '' && strcasecmp((string) ($ev['category'] ?? ''), $category) !== 0) {
            return false;
        }
        if ($mode !== '' && strcasecmp((string) ($ev['mode'] ?? ''), $mode) !== 0) {
            return false;
        }
        if ($access !== '' && strcasecmp((string) ($ev['accessPolicy'] ?? ''), $access) !== 0) {
            return false;
        }
        if (!self::matchesDay($ev, $day)) {
            return false;
        }
        if (!self::matchesQuery($ev, $q)) {
            return false;
        }
        return self::matchesLocation($ev, $location);
    }

    /** @param array<string, mixed> $ev */
    private static function matchesDay(array $ev, string $day): bool
    {
        if ($day === '') {
            return true;
        }
        $startStr = (string) ($ev['startTime'] ?? '');
        if ($startStr === '') {
            return true;
        }
        try {
            $start = new DateTimeImmutable($startStr);
        } catch (\Throwable) {
            return true;
        }
        $now = Clock::now();
        return match ($day) {
            'today' => $start->format('Y-m-d') === $now->format('Y-m-d'),
            'week'  => $start >= $now->setTime(0, 0) && $start <= $now->modify('+7 days'),
            'month' => $start >= $now->setTime(0, 0) && $start <= $now->modify('+30 days'),
            default => true,
        };
    }

    /** @param array<string, mixed> $ev */
    private static function matchesQuery(array $ev, string $q): bool
    {
        $trimmed = trim($q);
        if ($trimmed === '') {
            return true;
        }
        $haystack = strtolower(
            ($ev['title'] ?? '') . ' ' . ($ev['description'] ?? '') . ' '
            . ($ev['category'] ?? '') . ' ' . ($ev['societyName'] ?? '')
        );
        $tokens = preg_split('/\s+/', strtolower($trimmed)) ?: [];
        foreach ($tokens as $tok) {
            if ($tok !== '' && !str_contains($haystack, $tok)) {
                return false;
            }
        }
        return true;
    }

    /** @param array<string, mixed> $ev */
    private static function matchesLocation(array $ev, string $location): bool
    {
        $loc = trim($location);
        if ($loc === '' || strcasecmp($loc, 'All Locations') === 0) {
            return true;
        }
        $normLoc = self::normalizeLocation($loc);
        $evMode = strtolower((string) ($ev['mode'] ?? 'on-campus'));
        if (str_contains($normLoc, 'online')) {
            return $evMode === 'online';
        }
        if ($evMode === 'online') {
            return false;
        }
        $haystack = self::normalizeLocation(
            ($ev['venueLocation'] ?? '') . ' ' . ($ev['venueBuilding'] ?? '') . ' ' . ($ev['venueName'] ?? '')
        );
        $parts = array_filter(array_map('trim', explode(',', $normLoc)));
        foreach ($parts as $part) {
            if ($part !== '' && !str_contains($haystack, $part)) {
                return false;
            }
        }
        return true;
    }

    private static function normalizeLocation(string $value): string
    {
        $s = strtolower(trim($value));
        $s = str_replace(['tar umt', 'tunku abdul rahman'], 'tarumt', $s);
        $s = preg_replace('/\bkl\b/', 'kuala lumpur', $s) ?? $s;
        $s = preg_replace('/\bmy\b/', '', $s) ?? $s;
        return trim(preg_replace('/\s+/', ' ', $s) ?? $s, " ,");
    }

    /**
     * @param list<array<string, mixed>> $events
     * @return array{forYou: list<array<string, mixed>>, fromSocieties: list<array<string, mixed>>}
     */
    public function personalizeFeeds(int $userId, array $events): array
    {
        $resp = $this->apiClient->get("/api/v1/users/{$userId}/context");
        $tags = array_map('strtolower', (array) ($resp['data']['interestTags'] ?? []));
        $joinedIds = [];
        foreach ((array) ($resp['data']['societies'] ?? []) as $s) {
            if (($s['status'] ?? '') === 'active') {
                $joinedIds[] = (int) ($s['societyId'] ?? 0);
            }
        }

        $fromSocieties = array_values(array_filter(
            $events,
            static fn (array $ev): bool => in_array((int) ($ev['societyId'] ?? 0), $joinedIds, true)
        ));
        $forYou = array_values(array_filter($events, static function (array $ev) use ($tags, $joinedIds): bool {
            if (in_array((int) ($ev['societyId'] ?? 0), $joinedIds, true)) {
                return true;
            }
            return in_array(strtolower((string) ($ev['category'] ?? '')), $tags, true);
        }));

        return ['forYou' => $forYou !== [] ? $forYou : $events, 'fromSocieties' => $fromSocieties];
    }

    public function toggleBookmark(int $userId, int $eventId): bool
    {
        /** @var User|null $user */
        $user = $this->em->find(User::class, $userId);
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        if ($user === null || $event === null) {
            throw WebException::notFound('User or event not found.');
        }

        $existing = $this->em->getRepository(Bookmark::class)->findOneBy(['user' => $user, 'event' => $event]);
        if ($existing instanceof Bookmark) {
            $this->em->remove($existing);
            $this->em->flush();
            return false;
        }

        $this->em->persist(new Bookmark($user, $event));
        $this->em->flush();
        return true;
    }

    public function isQaLocked(DateTimeImmutable $endTime): bool
    {
        return Clock::now() > $endTime->modify('+24 hours');
    }

    public function postComment(int $eventId, int $userId, string $body, bool $isPinned = false): EventComment
    {
        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $author */
        $author = $this->em->find(User::class, $userId);
        if ($event === null || $author === null) {
            throw WebException::notFound('Event or user not found.');
        }
        if ($this->isQaLocked($event->getEndTime())) {
            throw WebException::forbidden('Event Q&A is automatically locked 24 hours after the event ended.');
        }
        if (trim($body) === '') {
            throw WebException::unprocessable('Comment cannot be empty.');
        }

        $comment = new EventComment($event, $author, trim($body), $isPinned);
        $this->em->persist($comment);
        $this->em->flush();
        return $comment;
    }

    public function submitVerifiedReview(int $eventId, int $userId, int $rating, string $comment): EventReview
    {
        $verify = $this->apiClient->get('/api/v1/attendance/verify', ['userId' => $userId, 'eventId' => $eventId]);
        if (($verify['data']['checkedIn'] ?? false) !== true) {
            throw WebException::forbidden('Only QR-checked-in attendees can submit a verified review.');
        }

        /** @var Event|null $event */
        $event = $this->em->find(Event::class, $eventId);
        /** @var User|null $reviewer */
        $reviewer = $this->em->find(User::class, $userId);
        if ($event === null || $reviewer === null) {
            throw WebException::notFound('Event or user not found.');
        }

        if ($this->em->getRepository(EventReview::class)->findOneBy(['event' => $event, 'reviewer' => $reviewer]) !== null) {
            throw WebException::conflict('You have already reviewed this event.');
        }

        $review = new EventReview($event, $reviewer, $rating, trim($comment));
        $this->em->persist($review);
        $this->em->flush();
        return $review;
    }

    /**
     * @param list<int> $userIds
     */
    public function dispatchNotifications(array $userIds, string $title, string $message): int
    {
        $dispatcher = new NotificationDispatcher();
        $dispatcher->attach(new InAppNotificationObserver($this->em));
        $dispatcher->attach(new EmailOutboxObserver($this->em));
        return $dispatcher->dispatch($userIds, $title, $message);
    }
}
