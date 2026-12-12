<?php

declare(strict_types=1);

namespace Tests;

use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class SocietyRoleQuotaTest extends TestCase
{
    public function testSocietyWithLegacyJsonNullCanBeLoadedAndUpdated(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('SQLite PDO is required for the Doctrine hydration test.');
        }

        $config = ORMSetup::createAttributeMetadataConfiguration([dirname(__DIR__) . '/src/Entity'], true);
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        }
        $db = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $em = new EntityManager($db, $config);
        (new SchemaTool($em))->createSchema([
            $em->getClassMetadata(User::class),
            $em->getClassMetadata(Society::class),
        ]);

        $owner = new User('Owner', 'owner@example.test', 'TEST01', 'unused');
        $society = new Society($owner, 'Test Society', 'test-society', 'Test', 'Technology', 'approved');
        $em->persist($owner);
        $em->persist($society);
        $em->flush();
        $id = $society->getId();
        $db->update('societies', ['role_quotas' => 'null'], ['id' => $id]);
        $em->clear();

        $legacy = $em->getReference(Society::class, $id);
        self::assertSame([], $legacy->getRoleQuotas());
        $legacy->setRoleQuotas(['co_organizer' => 0]);
        $em->flush();
        $em->clear();

        self::assertSame(['co_organizer' => 0], $em->find(Society::class, $id)->getRoleQuotas());
        $em->close();
    }
}
