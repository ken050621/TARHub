<?php

declare(strict_types=1);

/**
 * Author: TARHub Team / Lee Kai Sheng
 * Idempotent Fresh-Device Demo Seeder (Modules 1-5, Doctrine ORM 3, AES-256-GCM & FileUploadGuard).
 */

use App\Controller\Api\EventApiController;
use App\Controller\Api\NotificationApiController;
use App\Controller\Api\TicketingApiController;
use App\Controller\Api\TreasuryApiController;
use App\Controller\Api\UserApiController;
use App\Core\InternalApiClient;
use App\Core\View;
use App\Router\Router;
use App\Security\AesGcmCipher;
use App\Security\QrHmacSigner;

require_once __DIR__ . '/seed/helpers.php';
require_once __DIR__ . '/seed/core_and_module1.php';
require_once __DIR__ . '/seed/modules2_to_4.php';
require_once __DIR__ . '/seed/module5.php';

$container = require dirname(__DIR__) . '/config/bootstrap.php';
$sec = $container['securityConfig'];
if (($sec['app_env'] ?? 'local') === 'production') {
    fwrite(STDERR, "[TARHub] Refusing to seed demo data when TARHUB_APP_ENV=production.\n");
    exit(1);
}

$em = $container['em'];
$rootPath = $container['rootPath'];
$receiptDir = (string) (getenv('TARHUB_RECEIPTS_DIR') ?: ($rootPath . '/storage/receipts'));
if (!is_dir($receiptDir)) {
    mkdir($receiptDir, 0755, true);
}

$apiClient = new InternalApiClient(
    (string) ($sec['app_url'] ?? 'http://127.0.0.1:8000'),
    (string) ($sec['internal_api_key'] ?? ''),
);
$router = new Router($em, new View($rootPath . '/views'), $apiClient, $sec);
foreach ([
    UserApiController::class,
    NotificationApiController::class,
    EventApiController::class,
    TicketingApiController::class,
    TreasuryApiController::class,
] as $apiController) {
    $router->register($apiController);
}
$apiClient->bindInProcessRouter($router);

$cipher = AesGcmCipher::fromKeyFile((string) $sec['key_file']);
$qrSigner = new QrHmacSigner((string) $sec['qr_hmac_secret']);

$core = seedCoreAndModule1($em);
$events = seedModules2To4($em, $apiClient, $qrSigner, $core);
seedModule5($em, $apiClient, $cipher, $receiptDir, $core, $events);

echo "TARHub demo database seeded idempotently across Modules 1-5.\n";
