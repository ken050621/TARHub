<?php
/**
 * Central security & encryption configuration loader for TARHub.
 * Merges safe defaults with gitignored overrides in security.local.php.
 * Never store plaintext keys in this tracked file.
 *
 * @author Lee Kai Sheng
 */
$baseSecurityConfig = [
    'cipher'             => 'aes-256-gcm',
    'active_key_version' => 1,
    'key_file'           => __DIR__ . '/encryption.key',
    'keys'               => [],
];

$localSecurityFile = __DIR__ . '/security.local.php';
if (is_file($localSecurityFile)) {
    $localConfig = require $localSecurityFile;
    if (is_array($localConfig)) {
        $baseSecurityConfig = array_merge($baseSecurityConfig, $localConfig);
    }
}

return $baseSecurityConfig;
