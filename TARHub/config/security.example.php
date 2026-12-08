<?php
/**
 * Example security & encryption configuration template for TARHub.
 *
 * 1. Encryption key setup (Option A - Recommended):
 *   php -r "file_put_contents('TARHub/config/encryption.key', 'base64:' . base64_encode(random_bytes(32)));"
 *
 * 2. Module 2 Financial Clearance API Settings (Option B):
 *   Copy this file to TARHub/config/security.local.php (gitignored) and set a
 *   strong random `clearance_api_token`, e.g.:
 *   php -r "echo bin2hex(random_bytes(32));"
 *   Set `clearance_api_base_url` to the Module 5 origin (for example
 *   https://finance.example.edu), and `clearance_api_timeout_seconds` to 5.
 *   These can instead be supplied with TARHUB_CLEARANCE_API_TOKEN,
 *   TARHUB_CLEARANCE_API_BASE_URL, and TARHUB_CLEARANCE_API_TIMEOUT_SECONDS.
 *   Configure `event_api_token` separately for Module 1/4 consumers of approved
 *   Module 2 event status (also accepted from TARHUB_EVENT_API_TOKEN).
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
    'clearance_api_base_url'      => 'https://finance.example.edu',
    'clearance_api_timeout_seconds' => 5,
    'event_api_token'             => 'REPLACE_WITH_SEPARATE_64_HEX_EVENT_READ_TOKEN',
    'activity_points_api_token'   => 'REPLACE_WITH_SEPARATE_64_HEX_ACTIVITY_POINTS_TOKEN',
    'activity_points_api_base_url' => 'https://module4.example.edu/api/v1/module4/activity-points',
    'module4_mail_mode'           => 'smtp',
    'module4_mail_from'           => 'no-reply@example.edu',
    'module4_smtp_host'           => 'smtp.gmail.com',
    'module4_smtp_port'           => 587,
    'module4_smtp_encryption'     => 'tls',
    'module4_smtp_username'       => 'your-gmail-address@gmail.com',
    'module4_smtp_password'       => 'YOUR_GMAIL_APP_PASSWORD',
    // Module 4 fallback is accepted only in local mode from loopback clients.
    'module4_demo_token'          => 'REPLACE_WITH_LOCAL_ONLY_64_HEX_DEMO_TOKEN',
    'module4_demo_user_id'        => 900001,
    'keys'                        => [
        // 1 => 'base64:REPLACE_WITH_32_BYTE_BASE64_KEY',
    ],
];
