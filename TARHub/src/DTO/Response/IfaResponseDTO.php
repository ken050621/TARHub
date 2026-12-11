<?php

declare(strict_types=1);

namespace App\DTO\Response;

use App\Core\Clock;

/**
 * Standardized IFA-compliant JSON response envelope.
 * status: 'S' (Success), 'F' (Business/Validation Fail), 'E' (System Error)
 */
final readonly class IfaResponseDTO
{
    /**
     * @param array<string, mixed> $data
     */
    public function __construct(
        public string $status,
        public string $requestID,
        public string $timeStamp,
        public string $message,
        public array $data = [],
    ) {
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function success(array $data = [], string $message = 'OK', string $requestId = ''): self
    {
        return new self('S', $requestId !== '' ? $requestId : self::fallbackId(), Clock::ifaTimestamp(), $message, $data);
    }

    /**
     * @param array<string, mixed> $data
     */
    public static function fail(string $message, array $data = [], string $requestId = ''): self
    {
        return new self('F', $requestId !== '' ? $requestId : self::fallbackId(), Clock::ifaTimestamp(), $message, $data);
    }

    public static function error(string $message, string $requestId = ''): self
    {
        return new self('E', $requestId !== '' ? $requestId : self::fallbackId(), Clock::ifaTimestamp(), $message, []);
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'status'    => $this->status,
            'requestID' => $this->requestID,
            'timeStamp' => $this->timeStamp,
            'message'   => $this->message,
            'data'      => $this->data,
        ];
    }

    private static function fallbackId(): string
    {
        return 'REQ-' . bin2hex(random_bytes(6));
    }
}
