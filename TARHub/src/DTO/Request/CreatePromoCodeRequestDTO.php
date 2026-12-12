<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 4 - Promo Code Request DTO) */

namespace App\DTO\Request;

use App\Core\Clock;
use App\Exception\WebException;
use DateTimeImmutable;

final readonly class CreatePromoCodeRequestDTO
{
    public function __construct(
        public int $actorId,
        public int $eventId,
        public string $code,
        public int $discountPercent,
        public int $maxUses,
        public DateTimeImmutable $expiresAt,
    ) {}

    /** @param array<string, mixed> $post */
    public static function fromPost(array $post, int $actorId, int $eventId): self
    {
        $now = Clock::now();
        $code = strtoupper(trim((string) ($post['code'] ?? '')));
        $discount = filter_var($post['discount_percent'] ?? null, FILTER_VALIDATE_INT);
        $maxUses = filter_var($post['max_uses'] ?? null, FILTER_VALIDATE_INT);
        $expires = trim((string) ($post['expires_at'] ?? ''));
        $date = DateTimeImmutable::createFromFormat('!Y-m-d\\TH:i', $expires, $now->getTimezone());
        if (!preg_match('/^[A-Z0-9_-]{3,40}$/D', $code) || $discount === false || $discount < 1 || $discount > 90
            || $maxUses === false || $maxUses < 1 || $date === false || $date <= $now) {
            throw WebException::unprocessable('Enter a valid code, discount (1-90%), usage limit, and future expiry.');
        }
        return new self($actorId, $eventId, $code, $discount, $maxUses, $date);
    }
}
