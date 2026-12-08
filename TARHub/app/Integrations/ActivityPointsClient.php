<?php

/*
 * Click nbfs://nbhost/SystemFileSystem/Templates/Licenses/license-default.txt to change this license
 * Click nbfs://nbhost/SystemFileSystem/Templates/Scripting/PHPClass.php to edit this template
 */
declare(strict_types=1);

namespace app\Integrations;

/**
 * Description of ActivityPointsClient
 *
 * @author Loh Sin Yung
 */
if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

class ActivityPointsClient {

    private string $endpointUrl;
    private string $serviceToken;

    public function __construct(?string $endpointUrl = null, ?string $serviceToken = null) {
        $config = [];
        $configPath = TARHUB_ROOT . '/config/security.php';
        if (is_file($configPath)) {
            $loaded = require $configPath;
            $config = is_array($loaded) ? $loaded : [];
        }
        $this->endpointUrl = rtrim($endpointUrl ?? (string) ($config['activity_points_api_base_url'] ?? ''), '/');
        $this->serviceToken = $serviceToken ?? (string) ($config['activity_points_api_token'] ?? $config['module4_demo_token'] ?? '');
    }

    /**
     * @return array{status: string, totalPoints: int, eventsAttended: int, records: array<int, array<string, mixed>>, source: string}
     */
    public function fetchMemberEngagement(string $studentStaffId): array {
        $url = $this->endpointUrl . '/' . rawurlencode(trim($studentStaffId));

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_HTTPHEADER => [
                    'Accept: application/json',
                    'X-TARHUB-SERVICE-TOKEN: ' . $this->serviceToken,
                ],
            ]);
            $raw = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (is_string($raw) && $httpCode === 200) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && ($decoded['status'] ?? '') === 'success') {
                    $summary = is_array($decoded['summary'] ?? null) ? $decoded['summary'] : [];
                    $history = is_array($decoded['participation_history'] ?? null) ? $decoded['participation_history'] : [];
                    return [
                        'status' => 'S',
                        'totalPoints' => (int) ($summary['total_points'] ?? 0),
                        'eventsAttended' => (int) ($summary['attended_events'] ?? 0),
                        'records' => array_map(static fn (array $row): array => [
                            'eventTitle' => (string) ($row['title'] ?? ''),
                            'points' => (int) ($row['points'] ?? 0),
                            'status' => 'Checked-In',
                            'venue' => (string) ($row['venue_name'] ?? ''),
                            'attendedAt' => (string) ($row['awarded_at'] ?? ''),
                        ], $history),
                        'source' => 'Module 4 Live API',
                    ];
                }
            }
        }

        // Fail closed: never fabricate participation records or points.
        return [
            'status' => 'E',
            'totalPoints' => 0,
            'eventsAttended' => 0,
            'records' => [],
            'source' => 'Module 4 API unavailable',
        ];
    }
}
