<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Database;

use App\Application\Shared\Transaction\TransactionManagerInterface;
use Doctrine\DBAL\Connection;

final class DbalTransactionManager implements TransactionManagerInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function beginTransaction(): void
    {
        $this->connection->beginTransaction();
    }

    public function commit(): void
    {
        $this->connection->commit();
    }

    public function rollBack(): void
    {
        $this->connection->rollBack();
    }
}
