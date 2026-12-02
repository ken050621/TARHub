<?php
/**
 * Example security & encryption configuration template for TARHub.
 *
 * 1. Encryption key setup (Option A - Recommended):
 *   php -r "file_put_contents('TARHub/config/encryption.key', 'base64:' . base64_encode(random_bytes(32)));"
 *
 * 2. Module 2 Financial Clearance API Token & Local Settings (Option B):
 *   Copy this file to TARHub/config/security.local.php (gitignored) and set a
 *   strong random `clearance_api_token`, e.g.:
 *   php -r "echo bin2hex(random_bytes(32));"
 *
 * By default `require_clearance_api_token` is true and `app_env` is 'production',
 * so POST /api/v1/financial-clearance fails closed when no token is configured.
 * Setting `require_clearance_api_token => false` only applies if BOTH
 * `app_env === 'local'` AND the client connects via loopback (127.0.0.1 / ::1).
 */
return [
    'app_env'                     => 'local',
    'active_key_version'          => 1,
    'key_file'                    => __DIR__ . '/encryption.key',
    'require_clearance_api_token' => true,
    'clearance_api_token'         => 'REPLACE_WITH_64_HEX_SERVICE_TOKEN',
    'keys'                        => [
        // 1 => 'base64:REPLACE_WITH_32_BYTE_BASE64_KEY',
    ],
];
