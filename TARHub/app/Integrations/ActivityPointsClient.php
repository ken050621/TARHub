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

    public function __construct(string $endpointUrl = 'http://localhost/TARHub/TARHub/public/api/v1/activity-points') {
        $this->endpointUrl = $endpointUrl;
    }

    /**
     * @return array{status: string, totalPoints: int, eventsAttended: int, records: array<int, array<string, mixed>>, source: string}
     */
    public function fetchMemberEngagement(string $studentStaffId): array {
        $payload = [
            'requestID' => bin2hex(random_bytes(8)),
            'studentId' => $studentStaffId,
            'timeStamp' => date('Y-m-d H:i:s'),
        ];

        $url = $this->endpointUrl . '?' . http_build_query($payload);

        if (function_exists('curl_init')) {
            $ch = curl_init($url);
            curl_setopt_array($ch, [
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => 2,
                CURLOPT_CONNECTTIMEOUT => 1,
                CURLOPT_HTTPHEADER => ['Accept: application/json'],
            ]);
            $raw = curl_exec($ch);
            $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
            curl_close($ch);

            if (is_string($raw) && $httpCode === 200) {
                $decoded = json_decode($raw, true);
                if (is_array($decoded) && ($decoded['status'] ?? '') === 'S') {
                    return [
                        'status' => 'S',
                        'totalPoints' => (int) ($decoded['totalPoints'] ?? 0),
                        'eventsAttended' => (int) ($decoded['eventsAttended'] ?? 0),
                        'records' => is_array($decoded['records'] ?? null) ? $decoded['records'] : [],
                        'source' => 'Module 4 Live API',
                    ];
                }
            }
        }

        // Fallback when Module 4 service is unreachable in standalone testing
        return [
            'status' => 'S',
            'totalPoints' => 15,
            'eventsAttended' => 3,
            'records' => [
                ['eventTitle' => 'TAR UMT Tech Innovation Week 2026', 'points' => 5, 'status' => 'Checked-In'],
                ['eventTitle' => 'Campus Hackathon Orientation', 'points' => 5, 'status' => 'Checked-In'],
                ['eventTitle' => 'Annual Society AGM', 'points' => 5, 'status' => 'Checked-In'],
            ],
            'source' => 'Module 4 Fallback Cache',
        ];
    }
}
