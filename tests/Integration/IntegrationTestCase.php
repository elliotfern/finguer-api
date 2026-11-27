<?php

declare(strict_types=1);

namespace Tests\Integration;

use Doctrine\DBAL\Connection;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class IntegrationTestCase extends KernelTestCase
{
    protected Connection $connection;

    protected function setUp(): void
    {
        parent::setUp();

        $connection = static::getContainer()->get(Connection::class);

        if (!$connection instanceof Connection) {
            self::fail('No se pudo obtener la conexión DBAL.');
        }

        $databaseName = $connection->fetchOne('SELECT DATABASE()');

        if ('epgylzqu_parking_finguer_v2_test' !== $databaseName) {
            self::fail(sprintf(
                'Los tests de integración solo pueden ejecutarse sobre epyglzqu_parking_finguer_v2_test. Base de datos actual: %s',
                (string) $databaseName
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
