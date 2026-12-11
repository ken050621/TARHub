<?php

declare(strict_types=1);

namespace App\Core;

use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\ORMSetup;

final class EntityManagerFactory
{
    /**
     * @param array<string, mixed> $dbConfig
     */
    public static function create(array $dbConfig, string $rootPath, bool $isDevMode = true): EntityManagerInterface
    {
        $config = ORMSetup::createAttributeMetadataConfiguration(
            paths: [$rootPath . '/src/Entity'],
            isDevMode: $isDevMode,
            proxyDir: $rootPath . '/storage/proxies',
        );
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        }

        $connection = DriverManager::getConnection([
            'driver'   => 'pdo_mysql',
            'host'     => (string) ($dbConfig['host'] ?? '127.0.0.1'),
            'port'     => (int) ($dbConfig['port'] ?? 3306),
            'dbname'   => (string) ($dbConfig['dbname'] ?? 'tarhub'),
            'charset'  => (string) ($dbConfig['charset'] ?? 'utf8mb4'),
            'user'     => (string) ($dbConfig['username'] ?? 'root'),
            'password' => (string) ($dbConfig['password'] ?? ''),
        ], $config);

        return new EntityManager($connection, $config);
    }
}
