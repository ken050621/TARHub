<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

namespace Tests;

use App\Service\Discovery\DiscoveryService;
use App\Service\Discovery\EventVisibility;
use App\Service\Discovery\GeoapifyClient;
use App\Service\Discovery\GeoapifyQuota;
use App\Service\Discovery\LocationSuggestService;
use Doctrine\ORM\EntityManagerInterface;
use PHPUnit\Framework\TestCase;

final class DiscoveryTest extends TestCase
{
    public function testGeoapifyKeepsDifferentPlacesWithTheSameName(): void
    {
        $response = '{"results":[
            {"formatted":"George Town, Penang, Malaysia","address_line1":"George Town"},
            {"formatted":"George Town, Tasmania, Australia","address_line1":"George Town"},
            {"formatted":"George Town, Penang, Malaysia","address_line1":"George Town"}
        ]}';
        $places = GeoapifyClient::parseSuggestions($response);
        self::assertSame(['George Town, Penang, Malaysia', 'George Town, Tasmania, Australia'], array_column($places, 'value'));
        self::assertNull(GeoapifyClient::parseSuggestions('{"error":"unavailable"}'));
    }

    public function testNoKeyKeepsPresetsAndManualSearchAvailable(): void
    {
        $service = new LocationSuggestService(new GeoapifyClient('', new GeoapifyQuota('')));
        self::assertContains('Online Events', array_column($service->suggest('')['campuses'], 'value'));
        $remoteOnly = $service->suggest('Tokyo');
        self::assertSame([], $remoteOnly['places']);
        self::assertTrue($remoteOnly['unavailable']);
    }

    public function testProviderQuotaEnforcesBothWindows(): void
    {
        $file = tempnam(sys_get_temp_dir(), 'tarhub-geoapify-');
        self::assertIsString($file);
        try {
            $quota = new GeoapifyQuota($file);
            for ($i = 0; $i < 5; $i++) {
                self::assertTrue($quota->reserve(90000.0));
            }
            self::assertFalse($quota->reserve(90000.5));
            self::assertTrue($quota->reserve(90001.1));
            file_put_contents($file, json_encode(array_fill(0, 3000, 90000.0), JSON_THROW_ON_ERROR));
            self::assertFalse($quota->reserve(90010.0));
            self::assertTrue($quota->reserve(176401.0));
        } finally {
            unlink($file);
        }
    }

    public function testDiscoveryAppliesKeywordAndSelectedLocationAfterAccessFiltering(): void
    {
        $events = [
            ['title' => 'Robotics Meetup', 'venueLocation' => 'Setapak, Kuala Lumpur', 'accessPolicy' => 'public'],
            ['title' => 'Robotics Workshop', 'venueLocation' => 'Setapak, Kuala Lumpur', 'accessPolicy' => 'members_only'],
            ['title' => 'Music Meetup', 'venueLocation' => 'Setapak, Kuala Lumpur', 'accessPolicy' => 'public'],
        ];
        $visibility = new EventVisibility($this->createMock(EntityManagerInterface::class));
        $visible = $visibility->filterSummaries($events, null);
        $matches = DiscoveryService::filterEvents($visible, q: 'robotics', location: 'Kuala Lumpur, Malaysia');
        self::assertSame(['Robotics Meetup'], array_column($matches, 'title'));
        self::assertSame([], DiscoveryService::filterEvents($visible, q: 'robotics', location: 'Tokyo, Japan'));
    }
}
