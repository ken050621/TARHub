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
use DomainException;
use InvalidArgumentException;
use RuntimeException;
use Throwable;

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
            $this->json(['status' => 'error', 'message' => 'Authentication is required (Module 1 login session not found).'], 401);
        } catch (AuthorizationException | CsrfValidationException $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 403);
        } catch (DomainException $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 409);
        } catch (InvalidArgumentException $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 422);
        } catch (RuntimeException $e) {
            $this->json(['status' => 'error', 'message' => $e->getMessage()], 400);
        } catch (Throwable $e) {
            error_log('TARHub Controller Error: ' . $e->getMessage());
            $this->json(['status' => 'error', 'message' => 'An unexpected error occurred while processing the request.'], 500);
        }
    }

    protected function csrfToken(string $scope = CsrfTokenManager::DEFAULT_SCOPE): string
    {
        $this->startSecureSession();
        return (new CsrfTokenManager())->getToken($scope);
    }

    protected function currentUser(?AuthorizationService $auth = null): ?AuthenticatedUser
    {
        $this->startSecureSession();
        return ($auth ?? new AuthorizationService())->getIdentityProvider()->getCurrentUser();
    }

    /**
     * Require a valid Module 1 session, authorized role, and positive society scope.
     * Fails closed with AuthenticationException (401) or AuthorizationException (403).
     *
     * @param array<int, string> $allowedRoles
     * @return array{user: AuthenticatedUser, society_id: int}
     */
    protected function requireAuthenticatedSocietyUser(
        AuthorizationService $auth,
        array $allowedRoles,
        string $resourceDescription = 'financial records'
    ): array {
        $this->startSecureSession();
        $user = $auth->requireAnyRole($allowedRoles, $resourceDescription);
        $societyId = $user->getSocietyId();
        if ($societyId === null || $societyId <= 0) {
            throw new AuthorizationException('Authenticated user lacks a valid society scope context.');
        }

        return ['user' => $user, 'society_id' => $societyId];
    }

    /**
     * Guard HTML page controllers against anonymous (401) or unauthorized (403) access
     * without running any financial queries or revealing database records.
     *
     * @param array<int, string> $allowedRoles
     * @param callable(AuthenticatedUser, int): void $onAuthorized
     */
    protected function executeProtectedHtmlPage(
        AuthorizationService $auth,
        array $allowedRoles,
        string $resourceDescription,
        callable $onAuthorized
    ): void {
        if (!headers_sent()) {
            header('Cache-Control: private, no-store, no-cache, must-revalidate');
            header('Pragma: no-cache');
        }

        try {
            $ctx = $this->requireAuthenticatedSocietyUser($auth, $allowedRoles, $resourceDescription);
            $onAuthorized($ctx['user'], $ctx['society_id']);
        } catch (AuthenticationException) {
            $this->render('module5/auth_required', [
                'pageTitle'   => 'Authentication Required — TARHub Module 5',
                'statusCode'  => 401,
                'currentUser' => null,
                'message'     => 'Society treasury records require an authenticated Module 1 session.',
            ], null, 401);
        } catch (AuthorizationException $e) {
            $this->render('module5/auth_required', [
                'pageTitle'   => 'Access Denied — TARHub Module 5',
                'statusCode'  => 403,
                'currentUser' => $this->currentUser($auth),
                'message'     => $e->getMessage(),
            ], null, 403);
        }
    }

    /**
     * Parse JSON request body or $_POST form input safely.
     *
     * @return array<string, mixed>
     */
    protected function getRequestData(?array $overrideData = null): array
    {
        if ($overrideData !== null) {
            return $overrideData;
        }

        if (!empty($_POST)) {
            return $_POST;
        }

        $contentType = strtolower((string) ($_SERVER['CONTENT_TYPE'] ?? ''));
        if (str_contains($contentType, 'application/json')) {
            $raw = file_get_contents('php://input');
            if (is_string($raw) && trim($raw) !== '') {
                $decoded = json_decode($raw, true);
                if (is_array($decoded)) {
                    return $decoded;
                }
            }
        }

        return [];
    }

    /**
     * Neutralize spreadsheet formula triggers before outputting CSV cells.
     */
    protected function formatCsvSafeCell(string $value): string
    {
        $clean = str_replace(["\r", "\n"], ' ', $value);
        if ($clean !== '' && in_array($clean[0], ['=', '+', '-', '@', "\t"], true)) {
            return "'" . $clean;
        }
        return $clean;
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
        if (!headers_sent()) {
            http_response_code($statusCode);
        }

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
