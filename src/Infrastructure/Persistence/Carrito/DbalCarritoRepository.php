<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Carrito;

use App\Domain\Carrito\Entity\Carrito;
use App\Domain\Carrito\Repository\CarritoRepositoryInterface;
use App\Domain\Carrito\ValueObjects\SeleccionReserva;
use App\Domain\Catalogo\Rules\ReglasReserva;
use App\Domain\Catalogo\ValueObjects\LineaPrecio;
use App\Infrastructure\Persistence\Database\Tables;
use DateTimeImmutable;
use DateTimeZone;
use Doctrine\DBAL\Connection;
use JsonException;
use RuntimeException;

final class DbalCarritoRepository implements CarritoRepositoryInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {
    }

    public function findBySession(string $session): ?Carrito
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    subtotal_sin_iva,
                    iva_total,
                    total_con_iva,
                    lineas_json,
                    hash,
                    updated_at
                FROM %s
                WHERE session = :session
                LIMIT 1
                SQL,
            Tables::CARRO_COMPRA,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['session' => $session],
        );

        if ($row === false) {
            return null;
        }

        try {
            $snapshot = json_decode(
                (string) $row['lineas_json'],
                true,
                512,
                JSON_THROW_ON_ERROR,
            );
        } catch (JsonException $exception) {
            throw new RuntimeException(
                "Snapshot de carrito inválido para session: {$session}",
                previous: $exception,
            );
        }

        if (!is_array($snapshot)) {
            throw new RuntimeException(
                "Snapshot de carrito inválido para session: {$session}",
            );
        }

        $seleccionData = $this->getArrayValue($snapshot, 'seleccion');
        $timezone = new DateTimeZone(ReglasReserva::TIMEZONE);

        $seleccion = new SeleccionReserva(
            tipoReserva: (string) ($seleccionData['tipoReserva'] ?? ''),
            limpiezaCodigo: (string) ($seleccionData['limpieza'] ?? '0'),
            seguroCancelacion: (bool) (
                $seleccionData['seguroCancelacion'] ?? false
            ),
            fechaEntrada: new DateTimeImmutable(
                (string) ($seleccionData['fechaEntrada'] ?? 'now'),
                $timezone,
            ),
            fechaSalida: new DateTimeImmutable(
                (string) ($seleccionData['fechaSalida'] ?? 'now'),
                $timezone,
            ),
        );

        $lineasData = $this->getArrayValue($snapshot, 'lineas');

        /** @var list<LineaPrecio> $lineas */
        $lineas = [];

        foreach ($lineasData as $lineaData) {
            if (!is_array($lineaData)) {
                throw new RuntimeException(
                    "Línea de carrito inválida para session: {$session}",
                );
            }

            $lineas[] = new LineaPrecio(
                codigo: (string) ($lineaData['codigo'] ?? ''),
                descripcion: (string) ($lineaData['descripcion'] ?? ''),
                cantidad: (float) ($lineaData['cantidad'] ?? 0),
                ivaPercent: (float) ($lineaData['iva_percent'] ?? 0),
                base: (float) ($lineaData['base'] ?? 0),
                iva: (float) ($lineaData['iva'] ?? 0),
                total: (float) ($lineaData['total'] ?? 0),
            );
        }

        return Carrito::fromDatabase(
            session: $session,
            seleccion: $seleccion,
            diasReserva: (int) ($snapshot['diasReserva'] ?? 0),
            lineas: $lineas,
            subtotalSinIva: (float) $row['subtotal_sin_iva'],
            ivaTotal: (float) $row['iva_total'],
            totalConIva: (float) $row['total_con_iva'],
            hash: (string) $row['hash'],
            updatedAt: $row['updated_at']
                ? new DateTimeImmutable((string) $row['updated_at'])
                : null,
        );
    }

    public function save(Carrito $carrito): void
    {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO %s (
                    session,
                    subtotal_sin_iva,
                    iva_total,
                    total_con_iva,
                    lineas_json,
                    hash
                )
                VALUES (
                    :session,
                    :subtotal,
                    :iva_total,
                    :total,
                    :lineas_json,
                    :hash
                )
                ON DUPLICATE KEY UPDATE
                    subtotal_sin_iva = VALUES(subtotal_sin_iva),
                    iva_total = VALUES(iva_total),
                    total_con_iva = VALUES(total_con_iva),
                    lineas_json = VALUES(lineas_json),
                    hash = VALUES(hash),
                    updated_at = CURRENT_TIMESTAMP
                SQL,
            Tables::CARRO_COMPRA,
        );

        $this->connection->executeStatement(
            $sql,
            [
                'session' => $carrito->session(),
                'subtotal' => $carrito->subtotalSinIva(),
                'iva_total' => $carrito->ivaTotal(),
                'total' => $carrito->totalConIva(),
                'lineas_json' => $carrito->lineasJson(),
                'hash' => $carrito->hash(),
            ],
        );
    }

    /**
     * @param array<mixed> $data
     *
     * @return array<mixed>
     */
    private function getArrayValue(array $data, string $key): array
    {
        $value = $data[$key] ?? [];

        return is_array($value) ? $value : [];
    }
}
