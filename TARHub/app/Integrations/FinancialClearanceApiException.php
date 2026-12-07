<?php
declare(strict_types=1);

namespace App\Integrations;

use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class FinancialClearanceApiException extends RuntimeException
{
    private string $failureType;
    private ?int $httpStatus;

    public function __construct(string $failureType, string $message, ?int $httpStatus = null)
    {
        parent::__construct($message);
        $this->failureType = $failureType;
        $this->httpStatus = $httpStatus;
    }

    public function getFailureType(): string
    {
        return $this->failureType;
    }

    public function getHttpStatus(): ?int
    {
        return $this->httpStatus;
    }
}
