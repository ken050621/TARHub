<?php

declare(strict_types=1);

namespace App\Exception;

use RuntimeException;

class WebException extends RuntimeException
{
    public function __construct(
        public readonly int $statusCode,
        string $message,
        public readonly string $ifaStatus = 'F',
    ) {
        parent::__construct($message, $statusCode);
    }

    public static function badRequest(string $msg): self
    {
        return new self(400, $msg);
    }

    public static function unauthorized(string $msg = 'Authentication required.'): self
    {
        return new self(401, $msg);
    }

    public static function forbidden(string $msg = 'Access denied.'): self
    {
        return new self(403, $msg);
    }

    public static function notFound(string $msg = 'Resource not found.'): self
    {
        return new self(404, $msg);
    }

    public static function conflict(string $msg): self
    {
        return new self(409, $msg);
    }

    public static function unprocessable(string $msg): self
    {
        return new self(422, $msg);
    }

    public static function tooManyRequests(string $msg = 'Too many attempts. Please try again later.'): self
    {
        return new self(429, $msg);
    }
}
