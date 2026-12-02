<?php
/**
 * Lightweight Front-Controller Router
 *
 * Supports GET and POST routes, named route parameters (e.g. /budgets/{id}),
 * Apache Alias base-path stripping, and proper HTTP 404 handling.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class Router
{
    /** @var array<int, array{method: string, pattern: string, regex: string, handler: callable|array}> */
    private array $routes = [];

    /** @var callable|array|null */
    private $notFoundHandler = null;

    public function get(string $path, callable|array $handler): void
    {
        $this->addRoute('GET', $path, $handler);
    }

    public function post(string $path, callable|array $handler): void
    {
        $this->addRoute('POST', $path, $handler);
    }

    public function setNotFoundHandler(callable|array $handler): void
    {
        $this->notFoundHandler = $handler;
    }

    private function addRoute(string $method, string $path, callable|array $handler): void
    {
        $normalized = '/' . trim($path, '/');
        if ($normalized === '//') {
            $normalized = '/';
        }

        $regex = preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized);
        $this->routes[] = [
            'method'  => strtoupper($method),
            'pattern' => $normalized,
            'regex'   => '#^' . $regex . '$#',
            'handler' => $handler,
        ];
    }

    public function dispatch(string $requestMethod, string $requestUri, string $scriptName = ''): void
    {
        $method = strtoupper($requestMethod);
        $path = $this->extractPath($requestUri, $scriptName);

        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (preg_match($route['regex'], $path, $matches) === 1) {
                $params = array_filter($matches, static fn ($k): bool => is_string($k), ARRAY_FILTER_USE_KEY);
                $this->invokeHandler($route['handler'], $params);
                return;
            }
        }

        if ($this->notFoundHandler !== null) {
            $this->invokeHandler($this->notFoundHandler, ['requestedPath' => $path]);
            return;
        }

        http_response_code(404);
        echo '404 Not Found';
    }

    public function extractPath(string $requestUri, string $scriptName = ''): string
    {
        $uriPath = (string) (parse_url($requestUri, PHP_URL_PATH) ?? '/');
        $baseDir = rtrim(str_replace('\\', '/', dirname($scriptName)), '/');

        if ($baseDir !== '' && $baseDir !== '/' && str_starts_with($uriPath, $baseDir)) {
            $uriPath = substr($uriPath, strlen($baseDir));
        }

        if ($uriPath === '' || $uriPath === false) {
            return '/';
        }

        return '/' . ltrim($uriPath, '/');
    }

    private function invokeHandler(callable|array $handler, array $params): void
    {
        if (is_array($handler) && count($handler) === 2) {
            [$controller, $action] = $handler;
            if (is_string($controller)) {
                $controller = new $controller();
            }
            $controller->$action($params);
            return;
        }

        $handler($params);
    }
}
