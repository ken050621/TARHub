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
    'username' => 'root',
    'password' => '',
];

$localConfigFile = __DIR__ . '/database.local.php';
if (is_file($localConfigFile)) {
    $localConfig = require $localConfigFile;
    if (is_array($localConfig)) {
        $baseConfig = array_merge($baseConfig, $localConfig);
    }
}

// Container / environment overrides (Docker) take precedence when explicitly provided
if (getenv('TARHUB_DB_HOST') !== false && getenv('TARHUB_DB_HOST') !== '') {
    $baseConfig['host'] = (string) getenv('TARHUB_DB_HOST');
    $baseConfig['port'] = (int) (getenv('TARHUB_DB_PORT') ?: 3306);
    $baseConfig['dbname'] = (string) (getenv('TARHUB_DB_NAME') ?: 'tarhub');
    $baseConfig['username'] = (string) (getenv('TARHUB_DB_USER') ?: 'tarhub');
    $baseConfig['password'] = (string) (getenv('TARHUB_DB_PASS') ?: '');
}

return $baseConfig;
