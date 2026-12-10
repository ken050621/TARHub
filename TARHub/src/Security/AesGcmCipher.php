<?php

declare(strict_types=1);

/**
 * Author: Lee Kai Sheng (Module 5 — Threat 2: AES-256-GCM with CSPRNG IV & Record-Bound AAD)
 */

namespace App\Security;

use RuntimeException;

final readonly class AesGcmCipher
{
    private const CIPHER = 'aes-256-gcm';

    public function __construct(private string $rawKey)
    {
        if (strlen($rawKey) !== 32) {
            throw new RuntimeException('AES-256-GCM key must be exactly 32 bytes.');
        }
    }

    public static function fromKeyFile(string $keyFile): self
    {
        if (!is_file($keyFile)) {
            file_put_contents($keyFile, 'base64:' . base64_encode(random_bytes(32)));
        }

        $raw = trim((string) file_get_contents($keyFile));
        if (str_starts_with($raw, 'base64:')) {
            $decoded = base64_decode(substr($raw, 7), true);
            if ($decoded !== false && strlen($decoded) === 32) {
                return new self($decoded);
            }
        }

        throw new RuntimeException('Invalid encryption.key format; expected base64-encoded 32-byte key.');
    }

    public function encrypt(string $plaintext, string $aad = ''): string
    {
        $iv = random_bytes(12);
        $tag = '';
        $ciphertext = openssl_encrypt($plaintext, self::CIPHER, $this->rawKey, OPENSSL_RAW_DATA, $iv, $tag, $aad, 16);
        if ($ciphertext === false || strlen($tag) !== 16) {
            throw new RuntimeException('AES-256-GCM encryption failed.');
        }

        return base64_encode($iv . $tag . $ciphertext);
    }

    public function decrypt(string $encoded, string $aad = ''): string
    {
        $blob = base64_decode($encoded, true);
        if ($blob === false || strlen($blob) < 29) {
            throw new RuntimeException('Corrupted encrypted payload.');
        }

        $iv = substr($blob, 0, 12);
        $tag = substr($blob, 12, 16);
        $ciphertext = substr($blob, 28);
        $plain = openssl_decrypt($ciphertext, self::CIPHER, $this->rawKey, OPENSSL_RAW_DATA, $iv, $tag, $aad);
        if ($plain === false) {
            throw new RuntimeException('AES-256-GCM authentication tag or AAD verification failed.');
        }

        return $plain;
    }

    /** @return array<string, string> */
    public function __debugInfo(): array
    {
        return ['rawKey' => '[REDACTED]'];
    }
}
