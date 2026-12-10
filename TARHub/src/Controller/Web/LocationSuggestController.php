<?php

declare(strict_types=1);

/**
 * Author: TARHub Team (Module 2 — Live Location Autocomplete)
 */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Router\Route;

final readonly class LocationSuggestController extends Controller
{
    /** @var list<array{label: string, sub: string, value: string, mode: string, badge: string, icon: string, kw: string}> */
    private const CAMPUSES = [
        ['label' => 'TARUMT', 'sub' => 'Setapak Main Campus, Kuala Lumpur', 'value' => 'TARUMT', 'mode' => '', 'badge' => 'Default', 'icon' => 'coral', 'kw' => 'tarumt tar umt setapak main campus kuala lumpur kl'],
        ['label' => 'Online Events', 'sub' => 'Live virtual & hybrid sessions anywhere', 'value' => 'Online Events', 'mode' => 'online', 'badge' => 'Virtual', 'icon' => 'teal', 'kw' => 'online virtual remote zoom hybrid anywhere'],
        ['label' => 'TARUMT Penang Branch', 'sub' => 'Tanjung Bungah, Pulau Pinang', 'value' => 'Penang', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt penang pulau pinang tanjung bungah'],
        ['label' => 'TARUMT Perak Branch', 'sub' => 'Kampar, Perak', 'value' => 'Perak', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt perak kampar'],
        ['label' => 'TARUMT Johor Branch', 'sub' => 'Segamat, Johor', 'value' => 'Johor', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt johor segamat'],
        ['label' => 'TARUMT Pahang Branch', 'sub' => 'Kuantan, Pahang', 'value' => 'Pahang', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt pahang kuantan'],
        ['label' => 'TARUMT Sabah Branch', 'sub' => 'Kota Kinabalu, Sabah', 'value' => 'Sabah', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt sabah kota kinabalu kk'],
        ['label' => 'All Locations', 'sub' => 'Show every campus, city & online event', 'value' => 'All Locations', 'mode' => '', 'badge' => '', 'icon' => 'globe', 'kw' => 'all everywhere any malaysia global'],
    ];

    /** @var list<array{label: string, sub: string, value: string}> */
    private const CITIES = [
        ['label' => 'Kuala Lumpur', 'sub' => 'Federal Territory, Malaysia', 'value' => 'Kuala Lumpur'],
        ['label' => 'Petaling Jaya', 'sub' => 'Selangor, Malaysia', 'value' => 'Petaling Jaya'],
        ['label' => 'Subang Jaya', 'sub' => 'Selangor, Malaysia', 'value' => 'Subang Jaya'],
        ['label' => 'Shah Alam', 'sub' => 'Selangor, Malaysia', 'value' => 'Shah Alam'],
        ['label' => 'Cyberjaya', 'sub' => 'Selangor, Malaysia', 'value' => 'Cyberjaya'],
        ['label' => 'Putrajaya', 'sub' => 'Federal Territory, Malaysia', 'value' => 'Putrajaya'],
        ['label' => 'George Town, Penang', 'sub' => 'Pulau Pinang, Malaysia', 'value' => 'Penang'],
        ['label' => 'Ipoh', 'sub' => 'Perak, Malaysia', 'value' => 'Ipoh'],
        ['label' => 'Johor Bahru', 'sub' => 'Johor, Malaysia', 'value' => 'Johor Bahru'],
        ['label' => 'Melaka', 'sub' => 'Malacca, Malaysia', 'value' => 'Melaka'],
        ['label' => 'Seremban', 'sub' => 'Negeri Sembilan, Malaysia', 'value' => 'Seremban'],
        ['label' => 'Kuantan', 'sub' => 'Pahang, Malaysia', 'value' => 'Kuantan'],
        ['label' => 'Kuching', 'sub' => 'Sarawak, Malaysia', 'value' => 'Kuching'],
        ['label' => 'Kota Kinabalu', 'sub' => 'Sabah, Malaysia', 'value' => 'Kota Kinabalu'],
        ['label' => 'Klang', 'sub' => 'Selangor, Malaysia', 'value' => 'Klang'],
        ['label' => 'Puchong', 'sub' => 'Selangor, Malaysia', 'value' => 'Puchong'],
        ['label' => 'Bangsar, Kuala Lumpur', 'sub' => 'Kuala Lumpur, Malaysia', 'value' => 'Bangsar'],
        ['label' => 'Damansara', 'sub' => 'Selangor, Malaysia', 'value' => 'Damansara'],
        ['label' => 'Ampang', 'sub' => 'Selangor / Kuala Lumpur, Malaysia', 'value' => 'Ampang'],
        ['label' => 'Cheras', 'sub' => 'Kuala Lumpur, Malaysia', 'value' => 'Cheras'],
        ['label' => 'Kajang', 'sub' => 'Selangor, Malaysia', 'value' => 'Kajang'],
        ['label' => 'Singapore', 'sub' => 'Singapore', 'value' => 'Singapore'],
    ];

    #[Route('GET', '/locations/suggest')]
    public function suggest(): null
    {
        $q = trim($this->queryString('q'));
        $lower = strtolower($q);

        $campuses = $this->filterCampuses($lower);
        $places = $this->filterCities($lower);

        if (strlen($q) >= 2 && count($places) < 5) {
            $places = $this->mergeExternalPlaces($q, $places);
        }

        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: public, max-age=120');
        echo json_encode([
            'query'    => $q,
            'campuses' => $campuses,
            'places'   => array_slice($places, 0, 6),
        ], JSON_THROW_ON_ERROR);
        return null;
    }

    /** @return list<array<string, string>> */
    private function filterCampuses(string $lower): array
    {
        if ($lower === '' || $lower === 'tarumt') {
            return self::CAMPUSES;
        }
        $out = [];
        foreach (self::CAMPUSES as $c) {
            if (str_contains(strtolower($c['label']), $lower) || str_contains($c['kw'], $lower)) {
                $out[] = $c;
            }
        }
        return $out;
    }

    /** @return list<array<string, string>> */
    private function filterCities(string $lower): array
    {
        $out = [];
        foreach (self::CITIES as $city) {
            $match = $lower === '' || $lower === 'tarumt'
                || str_contains(strtolower($city['label'] . ' ' . $city['sub']), $lower);
            if ($match) {
                $out[] = $city + ['mode' => '', 'badge' => '', 'icon' => 'pin'];
            }
        }
        return array_slice($out, 0, 6);
    }

    /**
     * Fetches broader real-world places via OpenStreetMap Nominatim (1.5s timeout, graceful fallback).
     *
     * @param list<array<string, string>> $existing
     * @return list<array<string, string>>
     */
    private function mergeExternalPlaces(string $q, array $existing): array
    {
        $seen = [];
        foreach ($existing as $item) {
            $seen[strtolower($item['value'])] = true;
        }

        $url = 'https://nominatim.openstreetmap.org/search?format=json&addressdetails=1&limit=5&q=' . rawurlencode($q);
        $ctx = stream_context_create([
            'http' => [
                'method'  => 'GET',
                'timeout' => 1.5,
                'header'  => "User-Agent: TARHub/2.0 (campus-event-platform)\r\nAccept-Language: en\r\n",
            ],
        ]);

        $raw = @file_get_contents($url, false, $ctx);
        if (!is_string($raw) || $raw === '') {
            return $existing;
        }
        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            return $existing;
        }

        foreach ($decoded as $row) {
            $display = trim((string) ($row['display_name'] ?? ''));
            if ($display === '') {
                continue;
            }
            $parts = array_values(array_filter(array_map('trim', explode(',', $display))));
            $primary = $parts[0] ?? $display;
            $sub = implode(', ', array_slice($parts, 1, 2));
            $key = strtolower($primary);
            if (isset($seen[$key])) {
                continue;
            }
            $seen[$key] = true;
            $existing[] = [
                'label' => $primary,
                'sub'   => $sub !== '' ? $sub : 'Suggested place',
                'value' => $primary,
                'mode'  => '',
                'badge' => 'Place',
                'icon'  => 'pin',
            ];
        }
        return $existing;
    }
}
