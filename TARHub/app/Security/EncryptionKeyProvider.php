<?php
/**
 * EncryptionKeyProvider
 *
 * Loads versioned 256-bit symmetric keys from outside the public webroot
 * (gitignored config/encryption.key, security.local.php, or environment variable)
 * without ever hardcoding fallback cryptographic keys in source code.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class EncryptionKeyProvider
{
    private const REQUIRED_KEY_BYTES = 32;

    private int $activeKeyVersion;

    /** @var array<int, string> */
    private array $keys = [];

    /**
     * @param array<string, mixed>|null $config
     */
    public function __construct(?array $config = null)
    {
        $cfg = $config ?? $this->loadSecurityConfig();
        $this->activeKeyVersion = max(1, (int) ($cfg['active_key_version'] ?? 1));

        if (isset($cfg['keys']) && is_array($cfg['keys'])) {
            foreach ($cfg['keys'] as $version => $encoded) {
                $ver = (int) $version;
                if ($ver > 0 && is_string($encoded) && trim($encoded) !== '') {
                    $this->keys[$ver] = $this->decodeKeyMaterial($encoded);
                }
            }
        }

        if (!isset($this->keys[$this->activeKeyVersion])) {
            $envKey = getenv('TARHUB_ENCRYPTION_KEY');
            if (is_string($envKey) && trim($envKey) !== '') {
                $this->keys[$this->activeKeyVersion] = $this->decodeKeyMaterial($envKey);
            }
        }

        if (!isset($this->keys[$this->activeKeyVersion])) {
            $keyFile = (string) ($cfg['key_file'] ?? '');
            if ($keyFile !== '' && is_file($keyFile) && is_readable($keyFile)) {
                $raw = file_get_contents($keyFile);
                if ($raw !== false && $raw !== '') {
                    $this->keys[$this->activeKeyVersion] = $this->decodeKeyMaterial($raw);
                }
            }
        }
    }

    public function getActiveKeyVersion(): int
    {
        return $this->activeKeyVersion;
    }

    public function getKey(int $version): string
    {
        if (!isset($this->keys[$version])) {
            throw new RuntimeException(
                sprintf('Encryption key version %d is not provisioned. Configure TARHub/config/encryption.key outside webroot.', $version)
            );
        }

        return $this->keys[$version];
    }

    /**
     * Prevent accidental key disclosure in var_dump() or debug logs.
     *
     * @return array<string, mixed>
     */
    public function __debugInfo(): array
    {
        return [
            'active_key_version' => $this->activeKeyVersion,
            'loaded_versions'    => array_keys($this->keys),
            'keys'               => '[REDACTED]',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function loadSecurityConfig(): array
    {
        $configPath = TARHUB_ROOT . '/config/security.php';
        if (!is_file($configPath)) {
            throw new RuntimeException('Security configuration file is missing.');
        }

        $cfg = require $configPath;
        return is_array($cfg) ? $cfg : [];
    }

    private function decodeKeyMaterial(string $material): string
    {
        if (strlen($material) === self::REQUIRED_KEY_BYTES) {
            return $material;
        }

        $trimmed = trim($material);
        if (str_starts_with($trimmed, 'base64:')) {
            $trimmed = substr($trimmed, 7);
        }

        $decoded = base64_decode($trimmed, true);
        if ($decoded !== false && strlen($decoded) === self::REQUIRED_KEY_BYTES) {
            return $decoded;
        }

        if (preg_match('/^[a-fA-F0-9]{64}$/', $trimmed) === 1) {
            $hex = hex2bin($trimmed);
            if ($hex !== false && strlen($hex) === self::REQUIRED_KEY_BYTES) {
                return $hex;
            }
        }

        throw new RuntimeException('Invalid encryption key material: exact 256-bit (32-byte) key required.');
    }
}
