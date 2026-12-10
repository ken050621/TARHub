<?php

declare(strict_types=1);

namespace App\Security;

/**
 * Module 4 Mitigation: HMAC-SHA256 cryptographically signed QR payloads
 * to prevent ticket forgery and tampering.
 */
final readonly class QrHmacSigner
{
    public function __construct(private string $secret)
    {
    }

    public function sign(int $ticketId, int $eventId, int $userId, string $nonce): string
    {
        $payload = "{$ticketId}|{$eventId}|{$userId}|{$nonce}";
        $mac = hash_hmac('sha256', $payload, $this->secret);
        return base64_encode($payload . '|' . $mac);
    }

    /**
     * @return array{ticket_id: int, event_id: int, user_id: int, nonce: string}|null
     */
    public function verify(string $token): ?array
    {
        $decoded = base64_decode($token, true);
        if ($decoded === false) {
            return null;
        }

        $parts = explode('|', $decoded);
        if (count($parts) !== 5) {
            return null;
        }

        [$ticketId, $eventId, $userId, $nonce, $providedMac] = $parts;
        $expectedMac = hash_hmac('sha256', "{$ticketId}|{$eventId}|{$userId}|{$nonce}", $this->secret);
        if (!hash_equals($expectedMac, $providedMac)) {
            return null;
        }

        return [
            'ticket_id' => (int) $ticketId,
            'event_id'  => (int) $eventId,
            'user_id'   => (int) $userId,
            'nonce'     => $nonce,
        ];
    }
}
