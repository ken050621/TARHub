<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 3 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;
use App\Utils\MoneyMath;
use DateTimeImmutable;

final readonly class CreateEventRequestDTO
{
    public function __construct(
        public int $actorId,
        public int $societyId,
        public ?int $venueId,
        public int $categoryId,
        public string $title,
        public string $description,
        public string $mode,
        public string $accessPolicy,
        public DateTimeImmutable $startTime,
        public DateTimeImmutable $endTime,
        public int $capacity,
        public string $ticketPrice,
        public string $requestedBudget,
        public bool $publishNow,
    ) {
    }

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $actorId, int $societyId): self
    {
        $title = trim((string) ($post['title'] ?? ''));
        $description = trim((string) ($post['description'] ?? ''));
        if ($title === '' || mb_strlen($title, 'UTF-8') > 180 || $description === '' || strlen($description) > 65535) {
            throw WebException::unprocessable('Enter a title of up to 180 characters and a valid event description.');
        }

        $start = self::parseLocalTime((string) ($post['start_time'] ?? ''));
        $end = self::parseLocalTime((string) ($post['end_time'] ?? ''));
        if ($end <= $start) {
            throw WebException::unprocessable('End time must be after start time.');
        }

        $mode = trim((string) ($post['mode'] ?? 'on-campus'));
        $access = trim((string) ($post['access_policy'] ?? 'public'));
        $submit = (string) ($post['submit_mode'] ?? 'publish');
        if (!in_array($mode, ['on-campus', 'online'], true) || !in_array($access, ['public', 'members_only'], true)
            || !in_array($submit, ['draft', 'publish'], true)) {
            throw WebException::unprocessable('Select a valid event mode, audience, and action.');
        }

        $venueId = $mode === 'on-campus' ? (int) ($post['venue_id'] ?? 0) : null;
        $categoryId = (int) ($post['category_id'] ?? 0);
        $capacity = filter_var($post['capacity'] ?? 50, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1, 'max_range' => 2147483647]]);
        if ($venueId === 0 || $categoryId <= 0 || $capacity === false) {
            throw WebException::unprocessable('Select a category and, for on-campus events, a venue. Enter a positive whole-number capacity.');
        }

        return new self(
            $actorId,
            $societyId,
            $venueId,
            $categoryId,
            $title,
            $description,
            $mode,
            $access,
            $start,
            $end,
            $capacity,
            self::readMoney($post['ticket_price'] ?? '', 8, 'Ticket price'),
            self::readMoney($post['requested_budget'] ?? '', 10, 'Requested budget'),
            $submit === 'publish',
        );
    }

    private static function parseLocalTime(string $value): DateTimeImmutable
    {
        $value = str_replace('T', ' ', trim($value));
        $format = strlen($value) === 16 ? 'Y-m-d H:i' : 'Y-m-d H:i:s';
        $time = str_contains($value, "\0") ? false : DateTimeImmutable::createFromFormat('!' . $format, $value);
        if ($time === false || $time->format($format) !== $value) {
            throw WebException::unprocessable('Enter a valid start and end date and time.');
        }
        return $time;
    }

    private static function readMoney(mixed $value, int $wholeDigits, string $label): string
    {
        $amount = is_scalar($value) ? trim((string) $value) : '-';
        if ($amount === '') {
            return '0.00';
        }
        if (!preg_match('/^\d{1,' . $wholeDigits . '}(?:\.\d{1,2})?$/D', $amount)) {
            throw WebException::unprocessable($label . ' must be a non-negative RM amount with up to two decimal places.');
        }
        return MoneyMath::normalize($amount);
    }
}
