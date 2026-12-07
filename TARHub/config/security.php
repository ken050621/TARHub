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
