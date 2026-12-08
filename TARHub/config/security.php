<?php
/**
 * Central security & encryption configuration loader for TARHub.
 * Merges safe fail-closed defaults with gitignored overrides in security.local.php.
 * Never store plaintext keys or API tokens in this tracked file.
 *
 * @author Lee Kai Sheng
 */
$baseSecurityConfig = [
    'app_env'                     => (getenv('TARHUB_APP_ENV') ?: 'production'),
    'cipher'                      => 'aes-256-gcm',
    'active_key_version'          => 1,
    'key_file'                    => __DIR__ . '/encryption.key',
    'require_clearance_api_token' => true,
    'clearance_api_token'         => (getenv('TARHUB_CLEARANCE_API_TOKEN') ?: ''),
    'clearance_api_base_url'      => (getenv('TARHUB_CLEARANCE_API_BASE_URL') ?: ''),
    'clearance_api_timeout_seconds' => (getenv('TARHUB_CLEARANCE_API_TIMEOUT_SECONDS') ?: 5),
    'event_api_token'             => (getenv('TARHUB_EVENT_API_TOKEN') ?: ''),
    'activity_points_api_token'   => (getenv('TARHUB_ACTIVITY_POINTS_API_TOKEN') ?: ''),
    'activity_points_api_base_url' => (getenv('TARHUB_ACTIVITY_POINTS_API_BASE_URL') ?: 'http://localhost:8000/TARHub/TARHub/public/api/v1/module4/activity-points'),
    'module4_mail_mode'           => (getenv('TARHUB_MODULE4_MAIL_MODE') ?: 'local_log'),
    'module4_mail_from'           => (getenv('TARHUB_MODULE4_MAIL_FROM') ?: 'no-reply@tarhub.local'),
    'module4_smtp_host'           => (getenv('TARHUB_MODULE4_SMTP_HOST') ?: 'smtp.gmail.com'),
    'module4_smtp_port'           => (int) (getenv('TARHUB_MODULE4_SMTP_PORT') ?: 587),
    'module4_smtp_encryption'     => (getenv('TARHUB_MODULE4_SMTP_ENCRYPTION') ?: 'tls'),
    'module4_smtp_username'       => (getenv('TARHUB_MODULE4_SMTP_USERNAME') ?: ''),
    'module4_smtp_password'       => (getenv('TARHUB_MODULE4_SMTP_PASSWORD') ?: ''),
    'module4_demo_token'          => (getenv('TARHUB_MODULE4_DEMO_TOKEN') ?: ''),
    'module4_demo_user_id'        => (int) (getenv('TARHUB_MODULE4_DEMO_USER_ID') ?: 900001),
    'keys'                        => [],
];

$localSecurityFile = __DIR__ . '/security.local.php';
if (is_file($localSecurityFile)) {
    $localConfig = require $localSecurityFile;
    if (is_array($localConfig)) {
        $baseSecurityConfig = array_merge($baseSecurityConfig, $localConfig);
    }
}

return $baseSecurityConfig;
