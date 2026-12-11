<?php

declare(strict_types=1);

/**
 * Central security configuration loader for TARHub.
 * Merges safe defaults with gitignored overrides in security.local.php.
 */
$base = [
    'app_env'          => getenv('TARHUB_APP_ENV') ?: 'local',
    'app_url'          => getenv('TARHUB_APP_URL') ?: 'http://127.0.0.1:8000',
    'public_url'       => getenv('TARHUB_PUBLIC_URL') ?: (getenv('TARHUB_APP_URL') ?: 'http://127.0.0.1:8000'),
    'cipher'           => 'aes-256-gcm',
    'key_file'         => __DIR__ . '/encryption.key',
    'internal_api_key' => getenv('TARHUB_INTERNAL_API_KEY') ?: 'tarhub-dev-internal-key-change-me',
    'qr_hmac_secret'   => getenv('TARHUB_QR_HMAC_SECRET') ?: 'tarhub-dev-qr-secret-change-me',
    'stripe_secret_key' => getenv('STRIPE_SECRET_KEY') ?: '',
    'stripe_webhook_secret' => getenv('STRIPE_WEBHOOK_SECRET') ?: '',
    'stripe_currency' => strtolower(getenv('STRIPE_CURRENCY') ?: 'myr'),
];

$localFile = __DIR__ . '/security.local.php';
if (is_file($localFile)) {
    $local = require $localFile;
    if (is_array($local)) {
        $base = array_merge($base, $local);
    }
}

return $base;
