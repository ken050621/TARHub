<?php
/**
 * Example security & encryption configuration template for TARHub.
 *
 * Option A (Recommended): Generate a 32-byte key file at
 *   TARHub/config/encryption.key (gitignored, outside public webroot):
 *   php -r "file_put_contents('TARHub/config/encryption.key', 'base64:' . base64_encode(random_bytes(32)));"
 *
 * Option B: Copy this file to security.local.php (gitignored) and provide
 *   versioned base64 keys, or set environment variable TARHUB_ENCRYPTION_KEY.
 */
return [
    'active_key_version' => 1,
    'key_file'           => __DIR__ . '/encryption.key',
    'keys'               => [
        // 1 => 'base64:REPLACE_WITH_32_BYTE_BASE64_KEY',
    ],
];
