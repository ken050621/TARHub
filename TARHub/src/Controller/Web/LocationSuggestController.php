<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

namespace App\Controller\Web;

use App\Controller\Controller;
use App\Router\Route;
use App\Service\Discovery\GeoapifyClient;
use App\Service\Discovery\GeoapifyQuota;
use App\Service\Discovery\LocationSuggestService;

final readonly class LocationSuggestController extends Controller
{
    #[Route('GET', '/locations/suggest')]
    public function suggest(): string
    {
        $root = dirname(__DIR__, 3);
        $config = require $root . '/config/locations.php';
        $client = new GeoapifyClient($config['geoapify_key'], new GeoapifyQuota($root . '/storage/geoapify-quota.json'));

        header('Cache-Control: private, max-age=120');
        $query = $this->queryString('q');
        return $this->jsonResponse((new LocationSuggestService($client))->suggest($query));
    }
}
