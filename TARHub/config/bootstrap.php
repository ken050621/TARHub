<?php

declare(strict_types=1);

use App\Core\EntityManagerFactory;
use Doctrine\ORM\EntityManagerInterface;

require_once dirname(__DIR__) . '/vendor/autoload.php';

date_default_timezone_set('Asia/Kuala_Lumpur');

/**
 * Bootstraps and returns the application container array.
 *
 * @return array{
 *   em: EntityManagerInterface,
 *   dbConfig: array<string, mixed>,
 *   securityConfig: array<string, mixed>,
 *   rootPath: string
 * }
 */
return (static function (): array {
    $rootPath = dirname(__DIR__);
    /** @var array<string, mixed> $dbConfig */
    $dbConfig = require $rootPath . '/config/database.php';
    /** @var array<string, mixed> $securityConfig */
    $securityConfig = require $rootPath . '/config/security.php';

    $em = EntityManagerFactory::create($dbConfig, $rootPath, ($securityConfig['app_env'] ?? 'local') === 'local');

    return [
        'em'             => $em,
        'dbConfig'       => $dbConfig,
        'securityConfig' => $securityConfig,
        'rootPath'       => $rootPath,
    ];
})();
