<?php
/**
 * Central database configuration loader for TARHub.
 * Merges base defaults with optional gitignored database.local.php overrides.
 */
$baseConfig = [
    'driver'   => 'mysql',
    'host'     => '127.0.0.1',
    'port'     => 3306,
    'dbname'   => 'tarhub',
    'charset'  => 'utf8mb4',
    'username' => '',
    'password' => '',
];

$localConfigFile = __DIR__ . '/database.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $baseConfig = array_merge($baseConfig, $localConfig);
    }
}

return $baseConfig;
