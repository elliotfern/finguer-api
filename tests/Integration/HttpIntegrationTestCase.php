<?php

declare(strict_types=1);

namespace Tests\Integration;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Bundle\FrameworkBundle\Test\WebTestCase;

abstract class HttpIntegrationTestCase extends WebTestCase
{
    protected Connection $connection;

    protected KernelBrowser $client;

    protected function setUp(): void
    {
        parent::setUp();

        $this->client = static::createClient();
        $this->client->disableReboot();

        $connection = static::getContainer()->get(Connection::class);

        if (!$connection instanceof Connection) {
            self::fail('No se pudo obtener la conexión DBAL.');
        }

        $expectedDatabase = $_SERVER['TEST_DATABASE_NAME']
            ?? $_ENV['TEST_DATABASE_NAME']
            ?? null;

        if (!is_string($expectedDatabase) || '' === trim($expectedDatabase)) {
            self::fail(
                'La variable TEST_DATABASE_NAME no está configurada.',
            );
        }

        $databaseName = $connection->fetchOne('SELECT DATABASE()');

        if ($expectedDatabase !== $databaseName) {
            self::fail(sprintf(
                'Los tests HTTP de integración solo pueden ejecutarse sobre %s. Base de datos actual: %s',
                $expectedDatabase,
                (string) $databaseName,
            ));
        }

        $this->connection = $connection;
        $this->connection->beginTransaction();
    }

    protected function tearDown(): void
    {
        if (
            isset($this->connection)
            && $this->connection->isTransactionActive()
        ) {
            $this->connection->rollBack();
        }

        parent::tearDown();
    }
}
