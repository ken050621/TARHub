<?php
declare(strict_types=1);

namespace App\Integrations;

use Throwable;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class FinancialClearanceApiClient implements FinancialClearanceClientInterface
{
    private string $baseUrl;
    private string $serviceToken;
    private int $timeoutSeconds;
    /** @var callable(string, array<int, string>, string, int): array{status: int, body: string}|null */
    private $transport;

    /**
     * An optional transport callback allows deterministic integration tests
     * without replacing PHP's HTTP stream implementation in production.
     *
     * @param array<string, mixed>|null $config
     * @param callable(string, array<int, string>, string, int): array{status: int, body: string}|null $transport
     */
    public function __construct(?array $config = null, ?callable $transport = null)
    {
        if ($config === null) {
            $configPath = TARHUB_ROOT . '/config/security.php';
            $loaded = is_file($configPath) ? require $configPath : [];
            $config = is_array($loaded) ? $loaded : [];
        }

        $this->baseUrl = trim((string) ($config['clearance_api_base_url'] ?? ''));
        $this->serviceToken = trim((string) ($config['clearance_api_token'] ?? ''));
        $rawTimeout = $config['clearance_api_timeout_seconds'] ?? 5;
        $timeout = filter_var($rawTimeout, FILTER_VALIDATE_INT);
        if ($timeout === false || $timeout < 1 || $timeout > 30) {
            throw new FinancialClearanceApiException(
                'configuration',
                'Financial Clearance API timeout must be between 1 and 30 seconds.'
            );
        }
        $this->timeoutSeconds = $timeout;
        $this->transport = $transport;
    }

    public function evaluateClearance(array $payload): array
    {
        if ($this->baseUrl === '' || $this->serviceToken === '') {
            throw new FinancialClearanceApiException(
                'configuration',
                'Financial Clearance API base URL or service token is not configured.'
            );
        }
        if (preg_match('/[\r\n]/', $this->serviceToken) === 1) {
            throw new FinancialClearanceApiException(
                'configuration',
                'Financial Clearance API service token contains invalid header characters.'
            );
        }

        $url = $this->buildEndpointUrl();
        try {
            $body = json_encode($payload, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new FinancialClearanceApiException(
                'invalid_request',
                'Financial Clearance request could not be encoded as JSON.'
            );
        }

        $headers = [
            'Content-Type: application/json',
            'Accept: application/json',
            'X-TARHUB-SERVICE-TOKEN: ' . $this->serviceToken,
        ];

        try {
            $response = $this->transport !== null
                ? ($this->transport)($url, $headers, $body, $this->timeoutSeconds)
                : $this->sendRequest($url, $headers, $body);
        } catch (FinancialClearanceApiException $e) {
            throw $e;
        } catch (Throwable $e) {
            throw new FinancialClearanceApiException(
                'network',
                'Financial Clearance API request failed before a response was received.'
            );
        }

        if (!is_array($response)
            || !isset($response['status'], $response['body'])
            || !is_int($response['status'])
            || !is_string($response['body'])) {
            throw new FinancialClearanceApiException(
                'network',
                'Financial Clearance API transport returned an invalid response.'
            );
        }

        $status = $response['status'];
        try {
            $result = json_decode($response['body'], true, 512, JSON_THROW_ON_ERROR);
        } catch (Throwable $e) {
            throw new FinancialClearanceApiException(
                'invalid_json',
                'Financial Clearance API returned invalid JSON.',
                $status
            );
        }

        $expectedStatuses = [
            'approved' => 200,
            'insufficient_funds' => 409,
            'society_not_found' => 404,
            'invalid_request' => 422,
        ];
        if (!is_array($result)) {
            throw new FinancialClearanceApiException(
                'invalid_response',
                'Financial Clearance API response must be a JSON object.',
                $status
            );
        }
        if (!in_array($status, array_values($expectedStatuses), true)) {
            throw new FinancialClearanceApiException(
                'http_status',
                'Financial Clearance API returned an unsuccessful HTTP status.',
                $status
            );
        }
        if (!isset($result['decision_status'], $result['response_timestamp'])
            || !is_string($result['decision_status'])
            || !is_string($result['response_timestamp'])
            || trim($result['response_timestamp']) === '') {
            throw new FinancialClearanceApiException(
                'invalid_response',
                'Financial Clearance API response is missing its decision or response timestamp.',
                $status
            );
        }

        $decision = $result['decision_status'];
        if (!isset($expectedStatuses[$decision]) || $expectedStatuses[$decision] !== $status) {
            throw new FinancialClearanceApiException(
                'http_status',
                'Financial Clearance API returned an unsuccessful or inconsistent response.',
                $status
            );
        }

        $result['http_status'] = $status;
        return $result;
    }

    private function buildEndpointUrl(): string
    {
        $parts = parse_url($this->baseUrl);
        if ($parts === false
            || !isset($parts['scheme'], $parts['host'])
            || !in_array(strtolower($parts['scheme']), ['http', 'https'], true)
            || isset($parts['user'])
            || isset($parts['pass'])
            || isset($parts['query'])
            || isset($parts['fragment'])
            || preg_match('/[\r\n]/', $this->baseUrl) === 1) {
            throw new FinancialClearanceApiException(
                'configuration',
                'Financial Clearance API base URL must be a valid HTTP or HTTPS URL.'
            );
        }

        return rtrim($this->baseUrl, '/') . '/api/v1/financial-clearance';
    }

    /**
     * @param array<int, string> $headers
     * @return array{status: int, body: string}
     */
    private function sendRequest(string $url, array $headers, string $body): array
    {
        $context = stream_context_create([
            'http' => [
                'method' => 'POST',
                'header' => implode("\r\n", $headers),
                'content' => $body,
                'timeout' => $this->timeoutSeconds,
                'ignore_errors' => true,
                'follow_location' => 0,
                'max_redirects' => 0,
                'protocol_version' => 1.1,
            ],
        ]);
        $responseBody = @file_get_contents($url, false, $context);
        if ($responseBody === false) {
            throw new FinancialClearanceApiException(
                'network',
                'Unable to reach the configured Financial Clearance API.'
            );
        }

        $status = 0;
        foreach ($http_response_header ?? [] as $header) {
            if (preg_match('/^HTTP\/\S+\s+(\d{3})\b/i', $header, $matches) === 1) {
                $status = (int) $matches[1];
            }
        }
        if ($status < 100 || $status > 599) {
            throw new FinancialClearanceApiException(
                'network',
                'Financial Clearance API response did not contain a valid HTTP status.'
            );
        }

        return ['status' => $status, 'body' => $responseBody];
    }
}
