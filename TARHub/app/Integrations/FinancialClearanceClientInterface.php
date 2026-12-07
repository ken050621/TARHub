<?php
declare(strict_types=1);

namespace App\Integrations;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

interface FinancialClearanceClientInterface
{
    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function evaluateClearance(array $payload): array;
}
