<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

namespace App\Service\Discovery;

final readonly class GeoapifyClient
{
    public function __construct(private string $key, private GeoapifyQuota $quota)
    {
    }

    /** @return list<array<string, string>>|null */
    public function suggest(string $query): ?array
    {
        if ($this->key === '' || !$this->quota->reserve(microtime(true))) {
            return null;
        }
        $params = http_build_query([
            'text' => $query,
            'bias' => 'countrycode:my',
            'format' => 'json',
            'limit' => 6,
            'apiKey' => $this->key,
        ], '', '&', PHP_QUERY_RFC3986);
        $handle = curl_init('https://api.geoapify.com/v1/geocode/autocomplete?' . $params);
        if ($handle === false) {
            return null;
        }
        curl_setopt_array($handle, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_CONNECTTIMEOUT_MS => 600,
            CURLOPT_TIMEOUT_MS => 1600,
            CURLOPT_HTTPHEADER => ['Accept: application/json'],
        ]);
        $response = curl_exec($handle);
        if (!is_string($response) || curl_getinfo($handle, CURLINFO_RESPONSE_CODE) !== 200) {
            return null;
        }
        return self::parseSuggestions($response);
    }

    /** @return list<array<string, string>>|null */
    public static function parseSuggestions(string $response): ?array
    {
        $results = json_decode($response, true)['results'] ?? null;
        if (!is_array($results)) {
            return null;
        }
        $places = [];
        foreach ($results as $row) {
            if (!is_array($row) || !is_string($row['formatted'] ?? null) || trim($row['formatted']) === '') {
                continue;
            }
            $value = trim($row['formatted']);
            $places[mb_strtolower($value, 'UTF-8')] = [
                'label' => is_string($row['address_line1'] ?? null) && $row['address_line1'] !== '' ? $row['address_line1'] : $value,
                'sub' => is_string($row['address_line2'] ?? null) ? $row['address_line2'] : '',
                'value' => $value,
                'mode' => '',
                'badge' => '',
                'icon' => 'pin',
            ];
        }
        return array_values($places);
    }
}
