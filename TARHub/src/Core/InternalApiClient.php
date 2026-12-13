<?php

declare(strict_types=1);

/** Author: TARHub Team */

namespace App\Core;

use App\Router\Router;

/**
 * IFA-compliant inter-module REST client.
 * Uses cURL for external/Apache HTTP calls and safely dispatches in-process
 * when running inside PHP's single-threaded built-in cli-server on Windows.
 */
final class InternalApiClient
{
    private ?Router $inProcessRouter = null;

    public function __construct(
        private readonly string $baseUrl,
        private readonly string $apiKey,
        private readonly int $timeoutSeconds = 5,
    ) {
    }

    public function bindInProcessRouter(Router $router): void
    {
        $this->inProcessRouter = $router;
    }

    /**
     * @param array<string, scalar> $query
     * @return array<string, mixed>
     */
    public function get(string $path, array $query = []): array
    {
        $query['requestID'] ??= $this->generateRequestId();
        $query['timeStamp'] ??= Clock::ifaTimestamp();
        $qs = http_build_query($query);
        $fullPath = $path . ($qs !== '' ? '?' . $qs : '');

        if ($this->shouldUseInProcess()) {
            return $this->dispatchInProcess('GET', $path, $query, []);
        }

        return $this->sendCurl('GET', rtrim($this->baseUrl, '/') . $fullPath, null);
    }

    /**
     * @param array<string, mixed> $payload
     * @return array<string, mixed>
     */
    public function post(string $path, array $payload = [], bool $shareTransaction = false): array
    {
        $payload['requestID'] ??= $this->generateRequestId();
        $payload['timeStamp'] ??= Clock::ifaTimestamp();

        if ($shareTransaction && $this->inProcessRouter === null) {
            throw new \LogicException('A shared transaction requires the local IFA router.');
        }
        if ($shareTransaction || $this->shouldUseInProcess()) {
            return $this->dispatchInProcess('POST', $path, [], $payload);
        }

        return $this->sendCurl('POST', rtrim($this->baseUrl, '/') . $path, $payload);
    }

    private function shouldUseInProcess(): bool
    {
        return in_array(PHP_SAPI, ['cli-server', 'cli'], true) && $this->inProcessRouter !== null;
    }

    /**
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    private function dispatchInProcess(string $method, string $path, array $query, array $body): array
    {
        $response = $this->inProcessRouter->dispatchInternal($method, $path, $query, $body, $this->apiKey);
        return is_array($response) ? $response : ['status' => 'E', 'message' => 'Invalid internal response'];
    }

    /**
     * @param array<string, mixed>|null $payload
     * @return array<string, mixed>
     */
    private function sendCurl(string $method, string $url, ?array $payload): array
    {
        $ch = curl_init($url);
        if ($ch === false) {
            return ['status' => 'E', 'timeStamp' => Clock::ifaTimestamp(), 'message' => 'cURL init failed'];
        }

        $headers = ['Accept: application/json', 'X-TARHUB-API-KEY: ' . $this->apiKey];
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_TIMEOUT, $this->timeoutSeconds);

        if ($method === 'POST') {
            $headers[] = 'Content-Type: application/json';
            curl_setopt($ch, CURLOPT_POST, true);
            curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($payload ?? [], JSON_THROW_ON_ERROR));
        }

        curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
        $raw = curl_exec($ch);
        curl_close($ch);

        if (!is_string($raw) || $raw === '') {
            return ['status' => 'E', 'timeStamp' => Clock::ifaTimestamp(), 'message' => 'Empty API response'];
        }

        $decoded = json_decode($raw, true);
        return is_array($decoded) ? $decoded : ['status' => 'E', 'timeStamp' => Clock::ifaTimestamp(), 'message' => 'Malformed JSON'];
    }

    private function generateRequestId(): string
    {
        return 'REQ-' . bin2hex(random_bytes(6));
    }
}
