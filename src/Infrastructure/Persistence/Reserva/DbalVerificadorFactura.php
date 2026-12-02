<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Reserva;

use App\Domain\Reserva\Service\VerificadorFacturaInterface;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final class DbalVerificadorFactura implements VerificadorFacturaInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function existeFacturaParaReserva(int $reservaId): bool
    {
        return false !== $this->connection->fetchOne(
            sprintf(
                'SELECT 1 FROM %s WHERE reserva_id = :reserva_id LIMIT 1',
                Tables::FACTURAS,
            ),
            ['reserva_id' => $reservaId],
        );
    }
}
