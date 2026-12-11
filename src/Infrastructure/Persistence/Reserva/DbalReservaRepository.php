<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Reserva;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\CanalReserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\EstadoVehiculo;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Reserva\Exception\EstadoConflictException;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;
use App\Domain\Reserva\ValueObjects\ReservaServicioLinea;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final class DbalReservaRepository implements ReservaRepositoryInterface
{
    private const TIMEZONE = 'Europe/Madrid';

    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function save(Reserva $reserva): Reserva
    {
        $yaEnTransaccion = $this->connection->isTransactionActive();

        if (!$yaEnTransaccion) {
            $this->connection->beginTransaction();
        }

        try {
            $this->connection->insert(
                Tables::PARKING_RESERVAS,
                [
                    'usuario_uuid' => $reserva->usuarioUuid()->toBytes(),
                    'localizador' => $reserva->localizador(),
                    'estado' => $reserva->estado()->value,
                    'estado_vehiculo' => $reserva->estadoVehiculo()->value,
                    'fecha_reserva' => $reserva->fechaReserva()->format('Y-m-d H:i:s'),
                    'entrada_prevista' => $reserva->entradaPrevista()->format('Y-m-d H:i:s'),
                    'salida_prevista' => $reserva->salidaPrevista()->format('Y-m-d H:i:s'),
                    'subtotal_calculado' => $reserva->subtotalCalculado(),
                    'iva_calculado' => $reserva->ivaCalculado(),
                    'total_calculado' => $reserva->totalCalculado(),
                    'vehiculo' => $reserva->vehiculo(),
                    'matricula' => $reserva->matricula(),
                    'personas' => $reserva->personas(),
                    'tipo' => $reserva->tipo()->value,
                    'vuelo' => $reserva->vuelo(),
                    'notas' => $reserva->notas(),
                    'canal' => $reserva->canal()->value,
                    'created_at' => $reserva->createdAt()?->format('Y-m-d H:i:s'),
                    'updated_at' => $reserva->updatedAt()?->format('Y-m-d H:i:s'),
                ],
            );

            $reservaId = (int) $this->connection->lastInsertId();

            foreach ($reserva->lineas() as $linea) {
                $this->connection->insert(
                    Tables::PARKING_RESERVAS_SERVICIOS,
                    [
                        'reserva_id' => $reservaId,
                        'servicio_id' => $linea->servicioId,
                        'descripcion' => $linea->descripcion,
                        'cantidad' => $linea->cantidad,
                        'precio_unitario' => $linea->precioUnitario,
                        'impuesto_percent' => $linea->impuestoPercent,
                        'total_base' => $linea->totalBase,
                        'total_impuesto' => $linea->totalImpuesto,
                        'total_linea' => $linea->totalLinea,
                    ],
                );
            }

            if (!$yaEnTransaccion) {
                $this->connection->commit();
            }

            return $reserva->conId($reservaId);
        } catch (\Throwable $exception) {
            if (!$yaEnTransaccion && $this->connection->isTransactionActive()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    public function findById(int $id): ?Reserva
    {
        $row = $this->connection->fetchAssociative(
            sprintf(
                'SELECT * FROM %s WHERE id = :id LIMIT 1',
                Tables::PARKING_RESERVAS,
            ),
            ['id' => $id],
        );

        if (false === $row) {
            return null;
        }

        $lineasRows = $this->connection->fetchAllAssociative(
            sprintf(
                'SELECT * FROM %s WHERE reserva_id = :id ORDER BY id ASC',
                Tables::PARKING_RESERVAS_SERVICIOS,
            ),
            ['id' => $id],
        );

        $lineas = [];

        foreach ($lineasRows as $linea) {
            $lineas[] = new ReservaServicioLinea(
                servicioId: (int) $linea['servicio_id'],
                descripcion: (string) ($linea['descripcion'] ?? ''),
                cantidad: (float) $linea['cantidad'],
                precioUnitario: (float) $linea['precio_unitario'],
                impuestoPercent: (float) $linea['impuesto_percent'],
                totalBase: (float) $linea['total_base'],
                totalImpuesto: (float) $linea['total_impuesto'],
                totalLinea: (float) $linea['total_linea'],
            );
        }

        return Reserva::fromDatabase(
            id: (int) $row['id'],
            usuarioUuid: UsuarioUuid::fromBytes((string) $row['usuario_uuid']),
            localizador: (string) $row['localizador'],
            estado: EstadoReserva::from((string) $row['estado']),
            estadoVehiculo: EstadoVehiculo::from((string) $row['estado_vehiculo']),
            fechaReserva: new \DateTimeImmutable((string) $row['fecha_reserva']),
            entradaPrevista: new \DateTimeImmutable((string) $row['entrada_prevista']),
            salidaPrevista: new \DateTimeImmutable((string) $row['salida_prevista']),
            subtotalCalculado: (float) ($row['subtotal_calculado'] ?? 0),
            ivaCalculado: (float) ($row['iva_calculado'] ?? 0),
            totalCalculado: (float) ($row['total_calculado'] ?? 0),
            vehiculo: null !== $row['vehiculo'] ? (string) $row['vehiculo'] : null,
            matricula: null !== $row['matricula'] ? (string) $row['matricula'] : null,
            personas: null !== $row['personas'] ? (int) $row['personas'] : null,
            tipo: TipoReserva::from((int) $row['tipo']),
            vuelo: null !== $row['vuelo'] ? (string) $row['vuelo'] : null,
            notas: null !== $row['notas'] ? (string) $row['notas'] : null,
            canal: CanalReserva::from((string) $row['canal']),
            lineas: $lineas,
            createdAt: new \DateTimeImmutable((string) $row['created_at']),
            updatedAt: null !== $row['updated_at']
                ? new \DateTimeImmutable((string) $row['updated_at'])
                : null,
        );
    }

    public function actualizarEstadoVehiculo(
        int $id,
        EstadoVehiculo $anterior,
        EstadoVehiculo $nuevo,
    ): void {
        $affectedRows = $this->connection->executeStatement(
            sprintf(
                'UPDATE %s
                SET estado_vehiculo = :nuevo,
                    updated_at = :updated_at
                WHERE id = :id
                  AND estado_vehiculo = :anterior',
                Tables::PARKING_RESERVAS,
            ),
            [
                'nuevo' => $nuevo->value,
                'anterior' => $anterior->value,
                'updated_at' => $this->ahora()->format('Y-m-d H:i:s'),
                'id' => $id,
            ],
        );

        if (1 !== $affectedRows) {
            throw new EstadoConflictException(id: $id, expected: $anterior->value, current: $this->obtenerEstadoVehiculoActual($id), requested: $nuevo->value);
        }
    }

    private function obtenerEstadoVehiculoActual(int $id): ?string
    {
        $valor = $this->connection->fetchOne(
            sprintf(
                'SELECT estado_vehiculo FROM %s WHERE id = :id LIMIT 1',
                Tables::PARKING_RESERVAS,
            ),
            ['id' => $id],
        );

        return false !== $valor ? (string) $valor : null;
    }

    public function actualizarEstado(
        int $id,
        EstadoReserva $anterior,
        EstadoReserva $nuevo,
    ): void {
        $affectedRows = $this->connection->executeStatement(
            sprintf(
                'UPDATE %s
                SET estado = :nuevo,
                    updated_at = :updated_at
                WHERE id = :id
                  AND estado = :anterior',
                Tables::PARKING_RESERVAS,
            ),
            [
                'nuevo' => $nuevo->value,
                'anterior' => $anterior->value,
                'updated_at' => $this->ahora()->format('Y-m-d H:i:s'),
                'id' => $id,
            ],
        );

        if (1 !== $affectedRows) {
            throw new EstadoConflictException(id: $id, expected: $anterior->value, current: $this->obtenerEstadoActual($id), requested: $nuevo->value);
        }
    }

    private function obtenerEstadoActual(int $id): ?string
    {
        $valor = $this->connection->fetchOne(
            sprintf(
                'SELECT estado FROM %s WHERE id = :id LIMIT 1',
                Tables::PARKING_RESERVAS,
            ),
            ['id' => $id],
        );

        return false !== $valor ? (string) $valor : null;
    }

    public function findByLocalizador(string $localizador): ?Reserva
    {
        $id = $this->connection->fetchOne(
            sprintf(
                'SELECT id FROM %s WHERE localizador = :localizador LIMIT 1',
                Tables::PARKING_RESERVAS,
            ),
            ['localizador' => $localizador],
        );

        return false !== $id ? $this->findById((int) $id) : null;
    }

    public function actualizarDatosAnual(Reserva $reserva): void
    {
        $this->connection->executeStatement(
            sprintf(
                'UPDATE %s
                SET entrada_prevista = :entrada_prevista,
                    salida_prevista = :salida_prevista,
                    vehiculo = :vehiculo,
                    matricula = :matricula,
                    vuelo = :vuelo,
                    notas = :notas,
                    updated_at = :updated_at
                WHERE id = :id
                  AND estado = :estado',
                Tables::PARKING_RESERVAS,
            ),
            [
                'entrada_prevista' => $reserva->entradaPrevista()->format('Y-m-d H:i:s'),
                'salida_prevista' => $reserva->salidaPrevista()->format('Y-m-d H:i:s'),
                'vehiculo' => $reserva->vehiculo(),
                'matricula' => $reserva->matricula(),
                'vuelo' => $reserva->vuelo(),
                'notas' => $reserva->notas(),
                'updated_at' => $reserva->updatedAt()?->format('Y-m-d H:i:s'),
                'id' => $reserva->id(),
                'estado' => EstadoReserva::Anual->value,
            ],
        );
    }

    public function actualizarDatosGenerales(Reserva $reserva): void
    {
        $this->connection->executeStatement(
            sprintf(
                'UPDATE %s
                SET estado = :estado,
                    tipo = :tipo,
                    canal = :canal,
                    entrada_prevista = :entrada_prevista,
                    salida_prevista = :salida_prevista,
                    vehiculo = :vehiculo,
                    matricula = :matricula,
                    personas = :personas,
                    vuelo = :vuelo,
                    notas = :notas,
                    updated_at = :updated_at
                WHERE id = :id',
                Tables::PARKING_RESERVAS,
            ),
            [
                'estado' => $reserva->estado()->value,
                'tipo' => (string) $reserva->tipo()->value,
                'canal' => $reserva->canal()->value,
                'entrada_prevista' => $reserva->entradaPrevista()->format('Y-m-d H:i:s'),
                'salida_prevista' => $reserva->salidaPrevista()->format('Y-m-d H:i:s'),
                'vehiculo' => $reserva->vehiculo(),
                'matricula' => $reserva->matricula(),
                'personas' => $reserva->personas(),
                'vuelo' => $reserva->vuelo(),
                'notas' => $reserva->notas(),
                'updated_at' => $reserva->updatedAt()?->format('Y-m-d H:i:s'),
                'id' => $reserva->id(),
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

    public function findByLocalizadorForUpdate(string $localizador): ?Reserva
    {
        if (!$this->connection->isTransactionActive()) {
            throw new \LogicException('La búsqueda bloqueada de una reserva requiere una transacción activa.');
        }

        $id = $this->connection->fetchOne(
            sprintf(
                'SELECT id
            FROM %s
            WHERE localizador = :localizador
            LIMIT 1
            FOR UPDATE',
                Tables::PARKING_RESERVAS,
            ),
            ['localizador' => $localizador],
        );

        return false !== $id ? $this->findById((int) $id) : null;
    }
}
