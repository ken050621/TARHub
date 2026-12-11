<?php

declare(strict_types=1);

/** Author: TARHub Team (Module 2) */

$localPath = __DIR__ . '/locations.local.php';
$local = is_file($localPath) ? require $localPath : [];

return ['geoapify_key' => trim((string) (getenv('GEOAPIFY_API_KEY') ?: ($local['geoapify_key'] ?? '')))];
