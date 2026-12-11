<?php

declare(strict_types=1);

/** Author: TARHub Team */

namespace App\Router;

use App\Core\InternalApiClient;
use App\Core\View;
use App\DTO\Response\IfaResponseDTO;
use App\Entity\Auth\User;
use App\Exception\WebException;
use App\Security\CsrfGuard;
use App\Security\SessionManager;
use Doctrine\ORM\EntityManagerInterface;
use ReflectionClass;
use ReflectionMethod;

final class Router
{
    /** @var list<array{method: string, pattern: string, controller: class-string, action: string, meta: Route}> */
    private array $routes = [];

    /**
     * @param array<string, mixed> $securityConfig
     */
    public function __construct(
        private readonly EntityManagerInterface $em,
        private readonly View $view,
        private readonly InternalApiClient $apiClient,
        private readonly array $securityConfig,
    ) {
    }

    /**
     * @param class-string $controllerClass
     */
    public function register(string $controllerClass): void
    {
        $ref = new ReflectionClass($controllerClass);
        $prefix = '';
        $classPaths = $ref->getAttributes(Path::class);
        if ($classPaths !== []) {
            $prefix = rtrim($classPaths[0]->newInstance()->path, '/');
        }

        foreach ($ref->getMethods(ReflectionMethod::IS_PUBLIC) as $method) {
            foreach ($method->getAttributes(Route::class) as $attr) {
                /** @var Route $route */
                $route = $attr->newInstance();
                $fullPath = $prefix . '/' . ltrim($route->path, '/');
                $normalized = $fullPath === '/' ? '/' : rtrim($fullPath, '/');
                $pattern = '#^' . preg_replace('/\{([a-zA-Z_][a-zA-Z0-9_]*)\}/', '(?P<$1>[^/]+)', $normalized) . '$#';

                $this->routes[] = [
                    'method'     => strtoupper($route->method),
                    'pattern'    => $pattern,
                    'controller' => $controllerClass,
                    'action'     => $method->getName(),
                    'meta'       => $route,
                ];
            }
        }
    }

    public function dispatch(string $httpMethod, string $uri): void
    {
        $method = strtoupper($httpMethod);
        $path = $uri === '/' ? '/' : rtrim($uri, '/');
        $isApi = str_starts_with($path, '/api/');

        $match = $this->matchRoute($method, $path);
        if ($match === null) {
            throw WebException::notFound("Route not found: {$method} {$path}");
        }

        $user = SessionManager::user();
        if ($user !== null) {
            $account = $this->em->find(User::class, $user['id']);
            if (!$account instanceof User || $account->getStatus() !== 'active') {
                SessionManager::logout();
            }
        }
        $this->enforceGuards($match['meta'], $isApi);

        $controller = new ($match['controller'])($this->em, $this->view, $this->apiClient, $this->securityConfig);
        $result = $controller->{$match['action']}(...$match['params']);

        $this->emitResponse($result, $isApi);
    }

    /**
     * In-process IFA dispatch for single-threaded PHP built-in cli-server.
     *
     * @param array<string, mixed> $query
     * @param array<string, mixed> $body
     * @return array<string, mixed>
     */
    public function dispatchInternal(string $method, string $path, array $query, array $body, string $apiKey): array
    {
        $normalized = $path === '/' ? '/' : rtrim($path, '/');
        $match = $this->matchRoute(strtoupper($method), $normalized);
        if ($match === null) {
            return IfaResponseDTO::error("Internal route not found: {$path}")->toArray();
        }

        $prevGet = $_GET;
        $prevServerKey = $_SERVER['HTTP_X_TARHUB_API_KEY'] ?? null;
        $prevInternalBody = $GLOBALS['__TARHUB_INTERNAL_BODY'] ?? null;

        $_GET = $query;
        $_SERVER['HTTP_X_TARHUB_API_KEY'] = $apiKey;
        $GLOBALS['__TARHUB_INTERNAL_BODY'] = $body;

        try {
            $this->enforceGuards($match['meta'], true);
            $controller = new ($match['controller'])($this->em, $this->view, $this->apiClient, $this->securityConfig);
            $result = $controller->{$match['action']}(...$match['params']);
            if ($result instanceof IfaResponseDTO) {
                return $result->toArray();
            }
            return is_array($result) ? $result : IfaResponseDTO::success()->toArray();
        } catch (WebException $e) {
            return IfaResponseDTO::fail($e->getMessage())->toArray();
        } finally {
            $_GET = $prevGet;
            if ($prevServerKey === null) {
                unset($_SERVER['HTTP_X_TARHUB_API_KEY']);
            } else {
                $_SERVER['HTTP_X_TARHUB_API_KEY'] = $prevServerKey;
            }
            $GLOBALS['__TARHUB_INTERNAL_BODY'] = $prevInternalBody;
        }
    }

    /**
     * @return array{controller: class-string, action: string, meta: Route, params: array<string, string>}|null
     */
    private function matchRoute(string $method, string $path): ?array
    {
        foreach ($this->routes as $route) {
            if ($route['method'] !== $method) {
                continue;
            }
            if (!preg_match($route['pattern'], $path, $matches)) {
                continue;
            }
            $params = array_filter($matches, static fn ($k): bool => is_string($k), ARRAY_FILTER_USE_KEY);
            return [
                'controller' => $route['controller'],
                'action'     => $route['action'],
                'meta'       => $route['meta'],
                'params'     => $params,
            ];
        }

        return null;
    }

    private function enforceGuards(Route $meta, bool $isApi): void
    {
        if ($meta->apiKey) {
            $expected = (string) ($this->securityConfig['internal_api_key'] ?? '');
            $provided = (string) ($_SERVER['HTTP_X_TARHUB_API_KEY'] ?? '');
            if ($expected === '' || !hash_equals($expected, $provided)) {
                throw WebException::unauthorized('Invalid or missing X-TARHUB-API-KEY.');
            }
        }

        if ($meta->auth) {
            $user = SessionManager::user();
            if ($user === null) {
                if ($isApi) {
                    throw WebException::unauthorized();
                }
                $target = urlencode((string) ($_SERVER['REQUEST_URI'] ?? '/'));
                header('Location: /login?redirect=' . $target);
                exit;
            }
            if ($meta->roles !== [] && !in_array($user['account_role'], $meta->roles, true)) {
                throw WebException::forbidden('Insufficient privileges for this action.');
            }
        }

        if ($meta->csrf && !$isApi) {
            CsrfGuard::verify((string) ($_POST['_csrf'] ?? ''));
        }
    }

    private function emitResponse(mixed $result, bool $isApi): void
    {
        if ($result === null) {
            return;
        }
        if ($result instanceof IfaResponseDTO) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result->toArray(), JSON_THROW_ON_ERROR);
            return;
        }
        if ($isApi && is_array($result)) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode($result, JSON_THROW_ON_ERROR);
            return;
        }
        if (is_string($result)) {
            echo $result;
        }
    }
}
