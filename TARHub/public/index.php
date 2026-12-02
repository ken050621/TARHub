<?php
/**
 * TARHub Public Front Controller
 *
 * All application requests route through TARHub/public/index.php.
 * Internal folders (app/, config/, core/, storage/, database/) remain
 * outside the Apache public DocumentRoot.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

define('TARHUB_ROOT', dirname(__DIR__));

require_once TARHUB_ROOT . '/core/Autoloader.php';
Core\Autoloader::register();

try {
    $dbConfig = require TARHUB_ROOT . '/config/database.php';
    $database = new Core\Database($dbConfig);

    $router = new Core\Router();
    $homeController = new App\Controllers\HomeController($database);
    $receiptController = new App\Controllers\ReceiptController($database);

    $router->get('/', [$homeController, 'index']);
    $router->get('/budgets/{id}', [$homeController, 'budgetDetail']);
    $router->get('/receipts/{id}', [$receiptController, 'show']);
    $router->setNotFoundHandler([$homeController, 'notFound']);

    $router->dispatch(
        $_SERVER['REQUEST_METHOD'] ?? 'GET',
        $_SERVER['REQUEST_URI'] ?? '/',
        $_SERVER['SCRIPT_NAME'] ?? ''
    );
} catch (Throwable $e) {
    error_log('TARHub Front Controller Error: ' . $e->getMessage());
    http_response_code(500);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><title>Service Unavailable</title></head>';
    echo '<body style="font-family:system-ui,sans-serif;padding:2rem;"><h2>Something went wrong</h2>';
    echo '<p>An unexpected application error occurred. Please try again later.</p></body></html>';
}
