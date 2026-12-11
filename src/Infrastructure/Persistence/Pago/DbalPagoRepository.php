<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Pago;

use App\Domain\Pago\Repository\PagoRepositoryInterface;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final readonly class DbalPagoRepository implements PagoRepositoryInterface
{
    private const TIMEZONE = 'Europe/Madrid';

    private const METODO = 'tarjeta';

    private const PASARELA = 'REDSYS';

    public function __construct(
        private Connection $connection,
    ) {}

    public function registrarCobroConfirmado(
        int $reservaId,
        string $localizador,
        float $importe,
    ): void {
        if (!$this->connection->isTransactionActive()) {
            throw new \LogicException('El registro del cobro requiere una transacción activa.');
        }

        $fecha = $this->ahora()->format('Y-m-d H:i:s');

        $pagoExistente = $this->connection->fetchAssociative(
            sprintf(
                'SELECT id
                FROM %s
                WHERE reserva_id = :reserva_id
                LIMIT 1
                FOR UPDATE',
                Tables::PAGOS,
            ),
            ['reserva_id' => $reservaId],
        );

        $datos = [
            'fecha' => $fecha,
            'metodo' => self::METODO,
            'importe' => number_format($importe, 2, '.', ''),
            'estado' => 'confirmado',
            'pasarela' => self::PASARELA,
            'pedido_pasarela' => $localizador,
        ];

        if (false !== $pagoExistente) {
            $this->connection->update(
                Tables::PAGOS,
                $datos,
                ['id' => (int) $pagoExistente['id']],
            );

            return;
        }

        $this->connection->insert(
            Tables::PAGOS,
            [
                'reserva_id' => $reservaId,
                'factura_id' => null,
                ...$datos,
            ],
        );
    }

    private function ahora(): \DateTimeImmutable
    {
        return new \DateTimeImmutable(
            'now',
            new \DateTimeZone(self::TIMEZONE),
        );
    }
}
