<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Abono;
use App\Domain\Usuario\Enums\AbonoEstado;
use App\Domain\Usuario\Repository\AbonoRepositoryInterface;
use App\Domain\Usuario\ValueObjects\Matricula;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final class DbalAbonoRepository implements AbonoRepositoryInterface
{
    public function __construct(
        private readonly Connection $connection,
    ) {}

    public function findById(UsuarioUuid $id): ?Abono
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    usuario_uuid,
                    estado,
                    fecha_inicio,
                    fecha_fin,
                    limite_reservas,
                    matricula,
                    vehiculo,
                    observaciones
                FROM %s
                WHERE id = :id
                LIMIT 1
                SQL,
            Tables::USUARIOS_ABONOS,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['id' => $id->toBytes()],
        );

        return false === $row ? null : $this->mapToAbono($row);
    }

    public function findByUsuarioUuid(UsuarioUuid $usuarioUuid): array
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    usuario_uuid,
                    estado,
                    fecha_inicio,
                    fecha_fin,
                    limite_reservas,
                    matricula,
                    vehiculo,
                    observaciones
                FROM %s
                WHERE usuario_uuid = :usuario_uuid
                ORDER BY fecha_inicio DESC
                SQL,
            Tables::USUARIOS_ABONOS,
        );

        $rows = $this->connection->fetchAllAssociative(
            $sql,
            ['usuario_uuid' => $usuarioUuid->toBytes()],
        );

        $abonos = [];

        foreach ($rows as $row) {
            $abonos[] = $this->mapToAbono($row);
        }

        return $abonos;
    }

    public function findActivoByUsuarioUuid(
        UsuarioUuid $usuarioUuid,
    ): ?Abono {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    usuario_uuid,
                    estado,
                    fecha_inicio,
                    fecha_fin,
                    limite_reservas,
                    matricula,
                    vehiculo,
                    observaciones
                FROM %s
                WHERE usuario_uuid = :usuario_uuid
                  AND estado = 'activo'
                  AND fecha_fin >= CURDATE()
                ORDER BY fecha_fin DESC
                LIMIT 1
                SQL,
            Tables::USUARIOS_ABONOS,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['usuario_uuid' => $usuarioUuid->toBytes()],
        );

        return false === $row ? null : $this->mapToAbono($row);
    }

    public function findActivoByMatricula(string $matricula): ?Abono
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    id,
                    usuario_uuid,
                    estado,
                    fecha_inicio,
                    fecha_fin,
                    limite_reservas,
                    matricula,
                    vehiculo,
                    observaciones
                FROM %s
                WHERE matricula = :matricula
                  AND estado = 'activo'
                  AND fecha_fin >= CURDATE()
                ORDER BY fecha_fin DESC
                LIMIT 1
                SQL,
            Tables::USUARIOS_ABONOS,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['matricula' => strtoupper(trim($matricula))],
        );

        return false === $row ? null : $this->mapToAbono($row);
    }

    public function save(Abono $abono): void
    {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO %s (
                    id,
                    usuario_uuid,
                    estado,
                    fecha_inicio,
                    fecha_fin,
                    limite_reservas,
                    matricula,
                    vehiculo,
                    observaciones
                )
                VALUES (
                    :id,
                    :usuario_uuid,
                    :estado,
                    :fecha_inicio,
                    :fecha_fin,
                    :limite_reservas,
                    :matricula,
                    :vehiculo,
                    :observaciones
                )
                ON DUPLICATE KEY UPDATE
                    estado = VALUES(estado),
                    fecha_inicio = VALUES(fecha_inicio),
                    fecha_fin = VALUES(fecha_fin),
                    limite_reservas = VALUES(limite_reservas),
                    matricula = VALUES(matricula),
                    vehiculo = VALUES(vehiculo),
                    observaciones = VALUES(observaciones)
                SQL,
            Tables::USUARIOS_ABONOS,
        );

        $this->connection->executeStatement(
            $sql,
            [
                'id' => $abono->id()->toBytes(),
                'usuario_uuid' => $abono->usuarioUuid()->toBytes(),
                'estado' => $abono->estado()->value,
                'fecha_inicio' => $abono->fechaInicio()->format('Y-m-d'),
                'fecha_fin' => $abono->fechaFin()->format('Y-m-d'),
                'limite_reservas' => $abono->limiteReservas(),
                'matricula' => $abono->matricula()->value(),
                'vehiculo' => $abono->vehiculo(),
                'observaciones' => $abono->observaciones(),
            ],
        );
    }

    /**
     * @param array<string, mixed> $row
     */
    private function mapToAbono(array $row): Abono
    {
        return Abono::fromDatabase(
            id: UsuarioUuid::fromBytes($row['id']),
            usuarioUuid: UsuarioUuid::fromBytes($row['usuario_uuid']),
            estado: AbonoEstado::from($row['estado']),
            fechaInicio: new \DateTimeImmutable((string) $row['fecha_inicio']),
            fechaFin: new \DateTimeImmutable((string) $row['fecha_fin']),
            limiteReservas: (int) $row['limite_reservas'],
            matricula: Matricula::fromString((string) $row['matricula']),
            vehiculo: null !== $row['vehiculo']
                ? (string) $row['vehiculo']
                : null,
            observaciones: null !== $row['observaciones']
                ? (string) $row['observaciones']
                : null,
        );
    }
}
