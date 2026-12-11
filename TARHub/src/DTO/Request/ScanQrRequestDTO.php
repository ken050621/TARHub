<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 4 — Request DTO)
 */

namespace App\DTO\Request;

use App\Exception\WebException;

final readonly class ScanQrRequestDTO
{
    public function __construct(
        public int $eventId,
        public string $qrPayload,
        public int $scannerUserId,
    ) {
    }

    /**
     * @param array<string, mixed> $post
     */
    public static function fromPost(array $post, int $eventId, int $scannerUserId): self
    {
        if ($eventId <= 0 || $scannerUserId <= 0) {
            throw WebException::unprocessable('Invalid event or scanner session.');
        }

        $payload = trim((string) ($post['qr_payload'] ?? ''));
        if ($payload === '') {
            throw WebException::unprocessable('Please scan or enter a signed QR ticket payload.');
        }

        return new self($eventId, $payload, $scannerUserId);
    }
}
