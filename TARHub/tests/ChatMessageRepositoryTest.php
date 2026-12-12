<?php

declare(strict_types=1);

namespace Tests;

use App\Entity\Auth\Society;
use App\Entity\Auth\User;
use App\Entity\Discovery\ChatMessage;
use App\Repository\ChatMessageRepository;
use Doctrine\DBAL\DriverManager;
use Doctrine\ORM\EntityManager;
use Doctrine\ORM\ORMSetup;
use Doctrine\ORM\Tools\SchemaTool;
use PHPUnit\Framework\TestCase;

final class ChatMessageRepositoryTest extends TestCase
{
    private EntityManager $em;
    private Society $society;

    protected function setUp(): void
    {
        if (!extension_loaded('pdo_sqlite')) {
            self::markTestSkipped('SQLite PDO is required for repository integration tests.');
        }

        $config = ORMSetup::createAttributeMetadataConfiguration(
            paths: [dirname(__DIR__) . '/src/Entity'],
            isDevMode: true,
        );
        if (PHP_VERSION_ID >= 80400) {
            $config->enableNativeLazyObjects(true);
        }
        $connection = DriverManager::getConnection(['driver' => 'pdo_sqlite', 'memory' => true], $config);
        $this->em = new EntityManager($connection, $config);

        $metadata = [
            $this->em->getClassMetadata(User::class),
            $this->em->getClassMetadata(Society::class),
            $this->em->getClassMetadata(ChatMessage::class),
        ];
        (new SchemaTool($this->em))->createSchema($metadata);

        $owner = new User('Chat Owner', 'chat-owner@example.test', 'CHAT-OWNER', 'unused');
        $this->society = new Society($owner, 'Chat Search Society', 'chat-search-society', 'Test', 'Test', 'approved');
        $this->em->persist($owner);
        $this->em->persist($this->society);
        $this->em->flush();
    }

    protected function tearDown(): void
    {
        $this->em->close();
    }

    public function testSearchReturnsSocietyScopedMessagesInPagesAndTreatsWildcardsLiterally(): void
    {
        $owner = $this->society->getOwner();
        $messages = [];
        foreach (['needle first', 'unrelated', 'needle second', 'needle third', 'percent % sign'] as $body) {
            $message = new ChatMessage($this->society, $owner, $body);
            $this->em->persist($message);
            $messages[] = $message;
        }

        $otherSociety = new Society($owner, 'Other Search Society', 'other-search-society', 'Test', 'Test', 'approved');
        $this->em->persist($otherSociety);
        $this->em->persist(new ChatMessage($otherSociety, $owner, 'needle outside this society'));
        $this->em->flush();

        /** @var ChatMessageRepository $repository */
        $repository = $this->em->getRepository(ChatMessage::class);
        $latest = $repository->findLatestForSociety((int) $this->society->getId(), 2, 'needle');
        self::assertSame(
            [(int) $messages[3]->getId(), (int) $messages[2]->getId()],
            array_map(static fn (ChatMessage $message): int => (int) $message->getId(), $latest),
        );

        $older = $repository->findBeforeForSociety(
            (int) $this->society->getId(),
            (int) $messages[2]->getId(),
            10,
            'needle',
        );
        self::assertSame([(int) $messages[0]->getId()], array_map(
            static fn (ChatMessage $message): int => (int) $message->getId(),
            $older,
        ));

        $literalPercent = $repository->findLatestForSociety((int) $this->society->getId(), 10, '%');
        self::assertSame([(int) $messages[4]->getId()], array_map(
            static fn (ChatMessage $message): int => (int) $message->getId(),
            $literalPercent,
        ));
    }
}
