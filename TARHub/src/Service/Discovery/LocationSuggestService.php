<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

namespace App\Service\Discovery;

final readonly class LocationSuggestService
{
    /** @var list<array{label: string, sub: string, value: string, mode: string, badge: string, icon: string, kw: string}> */
    private const CAMPUSES = [
        ['label' => DiscoveryService::ALL_LOCATIONS, 'sub' => 'Show every campus, city & online event', 'value' => DiscoveryService::ALL_LOCATIONS, 'mode' => '', 'badge' => 'Default', 'icon' => 'globe', 'kw' => 'all everywhere any malaysia global'],
        ['label' => 'TARUMT', 'sub' => 'Setapak Main Campus, Kuala Lumpur', 'value' => 'TARUMT', 'mode' => '', 'badge' => 'Campus', 'icon' => 'coral', 'kw' => 'tarumt tar umt setapak main campus kuala lumpur kl'],
        ['label' => 'Online Events', 'sub' => 'Live virtual & hybrid sessions anywhere', 'value' => 'Online Events', 'mode' => 'online', 'badge' => 'Virtual', 'icon' => 'teal', 'kw' => 'online virtual remote zoom hybrid anywhere'],
        ['label' => 'TARUMT Penang Branch', 'sub' => 'Tanjung Bungah, Pulau Pinang', 'value' => 'Penang', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt penang pulau pinang tanjung bungah'],
        ['label' => 'TARUMT Perak Branch', 'sub' => 'Kampar, Perak', 'value' => 'Perak', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt perak kampar'],
        ['label' => 'TARUMT Johor Branch', 'sub' => 'Segamat, Johor', 'value' => 'Johor', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt johor segamat'],
        ['label' => 'TARUMT Pahang Branch', 'sub' => 'Kuantan, Pahang', 'value' => 'Pahang', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt pahang kuantan'],
        ['label' => 'TARUMT Sabah Branch', 'sub' => 'Kota Kinabalu, Sabah', 'value' => 'Sabah', 'mode' => '', 'badge' => 'Campus', 'icon' => 'building', 'kw' => 'tarumt sabah kota kinabalu kk'],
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

    public function __construct(private GeoapifyClient $geoapify)
    {
    }

    /** @return array{campuses: list<array<string, string>>, places: list<array<string, string>>, geoapify: bool, unavailable: bool} */
    public function suggest(string $query): array
    {
        $query = mb_check_encoding($query, 'UTF-8') ? mb_substr(trim($query), 0, 160, 'UTF-8') : '';
        $term = mb_strtolower($query, 'UTF-8');
        $default = in_array($term, ['', 'all locations', 'tarumt'], true);
        $campuses = array_values(array_filter(
            self::CAMPUSES,
            static fn (array $campus): bool => $default || str_contains($campus['kw'], $term)
                || str_contains(strtolower($campus['label']), $term),
        ));
        $exactPreset = in_array($term, ['tarumt', 'all locations', 'online', 'online events'], true);
        $shouldSearch = mb_strlen($query, 'UTF-8') >= 3 && !$exactPreset;
        $remote = $shouldSearch ? $this->geoapify->suggest($query) : null;

        return [
            'campuses' => $campuses,
            'places' => $remote ?? $this->localCities($term, $default),
            'geoapify' => $remote !== null && $remote !== [],
            'unavailable' => $shouldSearch && $remote === null,
        ];
    }

    /** @return list<array<string, string>> */
    private function localCities(string $term, bool $default): array
    {
        $matches = array_filter(
            self::CITIES,
            static fn (array $city): bool => $default || str_contains(strtolower($city['label'] . ' ' . $city['sub']), $term),
        );
        return array_map(
            static fn (array $city): array => $city + ['mode' => '', 'badge' => '', 'icon' => 'pin'],
            array_slice($matches, 0, 6),
        );
    }
}
