<?php
/**
 * CsrfTokenManager
 *
 * Generates cryptographically unpredictable per-session CSRF tokens and validates
 * incoming POST financial actions using constant-time `hash_equals()` comparison.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace Core;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class CsrfTokenManager
{
    public const DEFAULT_SCOPE = 'default';
    public const DEFAULT_FIELD_NAME = '_csrf_token';
    private const SESSION_KEY = '_tarhub_csrf_tokens';
    private const DEFAULT_TTL_SECONDS = 7200;

    /** @var array<string, mixed>|null */
    private ?array $injectedStore = null;
    private int $ttlSeconds;

    /**
     * @param array<string, mixed>|null $store Optional explicit session-like array for CLI unit testing.
     */
    public function __construct(?array &$store = null, int $ttlSeconds = self::DEFAULT_TTL_SECONDS)
    {
        if ($store !== null) {
            $this->injectedStore = &$store;
        }
        $this->ttlSeconds = max(60, $ttlSeconds);
    }

    public function getToken(string $scope = self::DEFAULT_SCOPE): string
    {
        $cleanScope = $this->normalizeScope($scope);
        $store = &$this->resolveStore();

        $existing = $store[self::SESSION_KEY][$cleanScope] ?? null;
        if (is_array($existing) && $this->isRecordFresh($existing)) {
            return (string) $existing['token'];
        }

        return $this->rotateToken($cleanScope);
    }

    public function rotateToken(string $scope = self::DEFAULT_SCOPE): string
    {
        $cleanScope = $this->normalizeScope($scope);
        $store = &$this->resolveStore();

        if (!isset($store[self::SESSION_KEY]) || !is_array($store[self::SESSION_KEY])) {
            $store[self::SESSION_KEY] = [];
        }

        $token = bin2hex(random_bytes(32));
        $store[self::SESSION_KEY][$cleanScope] = [
            'token'     => $token,
            'issued_at' => time(),
        ];

        return $token;
    }

    public function field(string $scope = self::DEFAULT_SCOPE, string $fieldName = self::DEFAULT_FIELD_NAME): string
    {
        $token = $this->getToken($scope);
        $safeName = htmlspecialchars($fieldName, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        $safeValue = htmlspecialchars($token, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
        return '<input type="hidden" name="' . $safeName . '" value="' . $safeValue . '">';
    }

    public function validate(?string $submittedToken, string $scope = self::DEFAULT_SCOPE, bool $rotateOnSuccess = false): bool
    {
        if ($submittedToken === null || !preg_match('/^[a-f0-9]{64}$/', $submittedToken)) {
            return false;
        }

        $cleanScope = $this->normalizeScope($scope);
        $store = &$this->resolveStore();
        $record = $store[self::SESSION_KEY][$cleanScope] ?? null;

        if (!is_array($record) || !$this->isRecordFresh($record)) {
            return false;
        }

        $expected = (string) $record['token'];
        if (!hash_equals($expected, $submittedToken)) {
            return false;
        }

        if ($rotateOnSuccess) {
            $this->rotateToken($cleanScope);
        }

        return true;
    }

    /**
     * Validate a POST financial action strictly (rejects non-POST or bad/missing tokens).
     *
     * @param array<string, mixed> $postData
     */
    public function assertValidPostRequest(
        string $requestMethod,
        array $postData,
        string $scope = self::DEFAULT_SCOPE,
        string $fieldName = self::DEFAULT_FIELD_NAME,
        ?string $headerToken = null,
        bool $rotateOnSuccess = false
    ): void {
        if (strtoupper($requestMethod) !== 'POST') {
            throw new CsrfValidationException('Financial mutation requests must use HTTP POST.');
        }

        $raw = $postData[$fieldName] ?? $headerToken;
        $submitted = is_string($raw) ? trim($raw) : null;

        if (!$this->validate($submitted, $scope, $rotateOnSuccess)) {
            throw new CsrfValidationException('Invalid or missing CSRF security token.');
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function &resolveStore(): array
    {
        if ($this->injectedStore !== null) {
            return $this->injectedStore;
        }

        SessionManager::start();
        return $_SESSION;
    }

    private function isRecordFresh(array $record): bool
    {
        $token = $record['token'] ?? null;
        $issuedAt = $record['issued_at'] ?? null;

        if (!is_string($token) || !preg_match('/^[a-f0-9]{64}$/', $token)) {
            return false;
        }
        if (!is_int($issuedAt) || (time() - $issuedAt) > $this->ttlSeconds) {
            return false;
        }

        return true;
    }

    private function normalizeScope(string $scope): string
    {
        $trimmed = trim($scope);
        return $trimmed !== '' ? $trimmed : self::DEFAULT_SCOPE;
    }
}
