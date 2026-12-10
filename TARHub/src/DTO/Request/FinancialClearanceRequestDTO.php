<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;
use App\Utils\MoneyMath;

final readonly class FinancialClearanceRequestDTO
{
    public function __construct(
        public string $requestId,
        public int $societyId,
        public ?int $eventId,
        public string $requestedAmount,
    ) {
    }

    /** @param array<string, mixed> $body */
    public static function fromJson(array $body, string $fallbackRequestId): self
    {
        $reqId = trim((string) ($body['request_id'] ?? $fallbackRequestId));
        $societyId = (int) ($body['external_society_id'] ?? 0);
        $eventId = isset($body['external_event_id']) ? (int) $body['external_event_id'] : null;
        $amount = MoneyMath::normalize($body['requested_amount'] ?? '0.00');

        if ($societyId <= 0) {
            throw WebException::unprocessable('external_society_id must be a positive integer.');
        }
        if (MoneyMath::cmp($amount, '0.00') <= 0) {
            throw WebException::unprocessable('requested_amount must be greater than 0.00.');
        }

        return new self($reqId, $societyId, $eventId, $amount);
    }
}
