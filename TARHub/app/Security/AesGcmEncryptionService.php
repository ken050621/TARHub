<?php
/**
 * AesGcmEncryptionService
 *
 * Security Threat 2 Mitigation — Provides authenticated symmetric encryption
 * via PHP OpenSSL AES-256-GCM with unique CSPRNG 12-byte nonces (IVs),
 * 16-byte authentication tags, and optional Additional Authenticated Data (AAD).
 * Matches schema.sql VARBINARY & OCTET_LENGTH CHECK constraints cleanly.
 *
 * @author Lee Kai Sheng
 */
declare(strict_types=1);

namespace App\Security;

use InvalidArgumentException;
use RuntimeException;

if (!defined('TARHUB_ROOT')) {
    http_response_code(403);
    exit('Direct access forbidden.');
}

final class AesGcmEncryptionService
{
    public const CIPHER_METHOD = 'aes-256-gcm';
    public const IV_BYTES = 12;
    public const TAG_BYTES = 16;

    private EncryptionKeyProvider $keyProvider;

    public function __construct(?EncryptionKeyProvider $keyProvider = null)
    {
        if (!extension_loaded('openssl') || !in_array(self::CIPHER_METHOD, openssl_get_cipher_methods(), true)) {
            throw new RuntimeException('OpenSSL AES-256-GCM cipher is unavailable in this PHP environment.');
        }

        $this->keyProvider = $keyProvider ?? new EncryptionKeyProvider();
    }

    /**
     * Encrypt UTF-8 plaintext into raw binary [ciphertext, iv (12B), tag (16B), key_version].
     *
     * @return array{ciphertext: string, iv: string, tag: string, key_version: int}
     */
    public function encrypt(string $plaintext, string $aad = '', ?int $keyVersion = null): array
    {
        if ($plaintext === '') {
            throw new InvalidArgumentException('Plaintext to encrypt cannot be empty.');
        }

        $version = $keyVersion ?? $this->keyProvider->getActiveKeyVersion();
        $key = $this->keyProvider->getKey($version);
        $iv = random_bytes(self::IV_BYTES);
        $tag = '';

        $ciphertext = openssl_encrypt(
            $plaintext,
            self::CIPHER_METHOD,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad,
            self::TAG_BYTES
        );

        if (!is_string($ciphertext) || $ciphertext === '' || strlen($tag) !== self::TAG_BYTES || strlen($iv) !== self::IV_BYTES) {
            throw new RuntimeException('AES-256-GCM encryption failed.');
        }

        return [
            'ciphertext'  => $ciphertext,
            'iv'          => $iv,
            'tag'         => $tag,
            'key_version' => $version,
        ];
    }

    /**
     * Decrypt binary AES-256-GCM tuple back into plaintext, failing loudly on any tampering.
     */
    public function decrypt(
        string $ciphertext,
        string $iv,
        string $tag,
        string $aad = '',
        int $keyVersion = 1
    ): string {
        if ($ciphertext === '') {
            throw new RuntimeException('Encrypted payload ciphertext is empty.');
        }
        if (strlen($iv) !== self::IV_BYTES) {
            throw new RuntimeException('AES-256-GCM IV must be exactly 12 bytes.');
        }
        if (strlen($tag) !== self::TAG_BYTES) {
            throw new RuntimeException('AES-256-GCM authentication tag must be exactly 16 bytes.');
        }

        $key = $this->keyProvider->getKey($keyVersion);

        $plaintext = openssl_decrypt(
            $ciphertext,
            self::CIPHER_METHOD,
            $key,
            OPENSSL_RAW_DATA,
            $iv,
            $tag,
            $aad
        );

        if (!is_string($plaintext)) {
            throw new RuntimeException('AES-256-GCM decryption failed: authentication tag mismatch or corrupted ciphertext.');
        }

        return $plaintext;
    }
}
