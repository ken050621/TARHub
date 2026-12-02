<?php
/**
 * Base Controller Class
 *
 * Provides secure session initialization, safe view rendering inside
 * shared layouts, contextual HTML output escaping, and JSON responses.
 * Controllers must never embed raw SQL queries.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

use App\Security\AuthenticatedUser;
use App\Security\AuthenticationException;
use App\Security\AuthorizationException;
use App\Security\AuthorizationService;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

abstract class BaseController
{
    /**
     * Initialize PHP session with hardened cookie settings.
     */
    protected function startSecureSession(): void
    {
        SessionManager::start();
    }

    protected function csrfField(string $scope = CsrfTokenManager::DEFAULT_SCOPE): string
    {
        $this->startSecureSession();
        return (new CsrfTokenManager())->field($scope);
    }

    /**
     * Verify CSRF token on a mutating POST financial action.
     *
     * @param array<string, mixed>|null $postData
     */
    protected function verifyCsrfPost(
        string $scope = CsrfTokenManager::DEFAULT_SCOPE,
        ?array $postData = null,
        ?string $requestMethod = null,
        ?string $headerToken = null
    ): void {
        $this->startSecureSession();
        $manager = new CsrfTokenManager();
        $manager->assertValidPostRequest(
            $requestMethod ?? (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET'),
            $postData ?? $_POST,
            $scope,
            CsrfTokenManager::DEFAULT_FIELD_NAME,
            $headerToken ?? ($_SERVER['HTTP_X_CSRF_TOKEN'] ?? null)
        );
    }

    /**
     * Execute an authorization-protected controller callback and translate
     * authentication/authorization/CSRF failures into safe HTTP responses.
     */
    protected function executeProtected(callable $callback): void
    {
        try {
            $callback();
        } catch (AuthenticationException) {
            $this->json(['status' => 'error', 'message' => 'Authentication required.'], 401);
        } catch (AuthorizationException | CsrfValidationException $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 403);
        }
    }

    protected function requireAuthorizedRole(AuthorizationService $auth, string ...$roles): AuthenticatedUser
    {
        return $auth->requireAnyRole($roles);
    }

    /**
     * Render a view template wrapped inside an optional layout template.
     */
    protected function render(string $view, array $data = [], ?string $layout = 'layouts/main', int $statusCode = 200): void
    {
        http_response_code($statusCode);

        $viewFile = $this->resolveViewPath($view);
        if (!is_file($viewFile)) {
            throw new RuntimeException('Requested view template not found.');
        }

        $renderTemplate = function (string $__path, array $__vars): string {
            extract($__vars, EXTR_SKIP);
            $e = fn (?string $val): string => $this->e($val);
            ob_start();
            require $__path;
            return (string) ob_get_clean();
        };

        $content = $renderTemplate($viewFile, $data);

        if ($layout !== null) {
            $layoutFile = $this->resolveViewPath($layout);
            if (!is_file($layoutFile)) {
                throw new RuntimeException('Requested layout template not found.');
            }
            $data['content'] = $content;
            echo $renderTemplate($layoutFile, $data);
            return;
        }

        echo $content;
    }

    /**
     * Escape output safely for HTML contexts.
     */
    public function e(?string $value): string
    {
        return htmlspecialchars((string) ($value ?? ''), ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    /**
     * Send a JSON response with proper header and status code.
     */
    protected function json(array $payload, int $statusCode = 200): void
    {
        if (!headers_sent()) {
            http_response_code($statusCode);
            header('Content-Type: application/json; charset=utf-8');
        }
        echo json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    }

    private function resolveViewPath(string $view): string
    {
        $sanitized = str_replace(['..', '\\'], ['', '/'], trim($view, '/'));
        return TARHUB_ROOT . '/app/Views/' . $sanitized . '.php';
    }
}
