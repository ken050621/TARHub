<?php

declare(strict_types=1);

use App\Controller\Api\EventApiController;
use App\Controller\Api\NotificationApiController;
use App\Controller\Api\TicketingApiController;
use App\Controller\Api\TreasuryApiController;
use App\Controller\Api\UserApiController;
use App\Controller\Web\AdminController;
use App\Controller\Web\AuthController;
use App\Controller\Web\ChatController;
use App\Controller\Web\CommunityController;
use App\Controller\Web\DiscoveryController;
use App\Controller\Web\LocationSuggestController;
use App\Controller\Web\MemberClaimController;
use App\Controller\Web\ProposalController;
use App\Controller\Web\PromoCodeController;
use App\Controller\Web\PaymentController;
use App\Controller\Web\SocietyController;
use App\Controller\Web\TicketingController;
use App\Controller\Web\TreasuryController;
use App\Core\InternalApiClient;
use App\Core\View;
use App\DTO\Response\IfaResponseDTO;
use App\Exception\WebException;
use App\Router\Router;
use App\Security\CspHeaders;
use App\Security\SessionManager;

$container = require dirname(__DIR__) . '/config/bootstrap.php';
$sec = $container['securityConfig'];

SessionManager::start();
CspHeaders::send(($sec['app_env'] ?? 'local') === 'local');

$view = new View($container['rootPath'] . '/views');
$apiClient = new InternalApiClient(
    (string) ($sec['app_url'] ?? 'http://127.0.0.1:8000'),
    (string) ($sec['internal_api_key'] ?? ''),
);

$router = new Router($container['em'], $view, $apiClient, $sec);
$apiClient->bindInProcessRouter($router);

$controllers = [
    // Web Controllers
    DiscoveryController::class,
    LocationSuggestController::class,
    ChatController::class,
    CommunityController::class,
    AuthController::class,
    SocietyController::class,
    ProposalController::class,
    PromoCodeController::class,
    PaymentController::class,
    TicketingController::class,
    MemberClaimController::class,
    TreasuryController::class,
    AdminController::class,
    // IFA REST API Controllers (Modules 1-5)
    UserApiController::class,
    NotificationApiController::class,
    EventApiController::class,
    TicketingApiController::class,
    TreasuryApiController::class,
];

foreach ($controllers as $controllerClass) {
    $router->register($controllerClass);
}

$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$uri = (string) ($_SERVER['REQUEST_URI'] ?? '/');
if (false !== ($qPos = strpos($uri, '?'))) {
    $uri = substr($uri, 0, $qPos);
}
$uri = rawurldecode($uri);
$isApi = str_starts_with($uri, '/api/');

try {
    $router->dispatch($method, $uri);
} catch (WebException $e) {
    http_response_code($e->statusCode);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(IfaResponseDTO::fail($e->getMessage())->toArray(), JSON_THROW_ON_ERROR);
    } else {
        echo $view->render('error', ['pageTitle' => "Error {$e->statusCode} — TARHub", 'code' => $e->statusCode, 'message' => $e->getMessage()]);
    }
} catch (Throwable $e) {
    http_response_code(500);
    if ($isApi) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(IfaResponseDTO::error($e->getMessage())->toArray(), JSON_THROW_ON_ERROR);
    } else {
        echo $view->render('error', ['pageTitle' => 'Server Error — TARHub', 'code' => 500, 'message' => $e->getMessage()]);
    }
}
