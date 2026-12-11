<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Notificacion;

use App\Application\Notificacion\DTO\DatosConfirmacionReserva;
use App\Application\Notificacion\Provider\DatosConfirmacionReservaProviderInterface;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Shared\ValueObjects\Email;
use App\Infrastructure\Persistence\Database\Tables;

final readonly class DbalDatosConfirmacionReservaProvider implements DatosConfirmacionReservaProviderInterface
{
    private const array LIMPIEZAS = [
        'LIMPIEZA_EXT' => 'Servicio de limpieza exterior',
        'LIMPIEZA_EXT_INT' => 'Servicio de lavado exterior + aspirado tapicería interior',
        'LIMPIEZA_PRO' => 'Limpieza PRO',
    ];

    public function __construct(
        private \Doctrine\DBAL\Connection $connection,
    ) {}

    public function obtener(int $reservaId): ?DatosConfirmacionReserva
    {
        if ($reservaId <= 0) {
            return null;
        }

        $sql = sprintf(
            <<<'SQL'
                SELECT
                    r.id,
                    r.localizador,
                    u.email,
                    p.nombre,
                    r.entrada_prevista,
                    r.salida_prevista,
                    r.tipo,
                    r.total_calculado,
                    r.estado AS estado
                FROM %s r
                INNER JOIN %s u
                    ON u.uuid = r.usuario_uuid
                LEFT JOIN %s p
                    ON p.usuario_uuid = r.usuario_uuid
                WHERE r.id = :reserva_id
                LIMIT 1
            SQL,
            Tables::PARKING_RESERVAS,
            Tables::USUARIOS,
            Tables::USUARIOS_PERFIL,
        );

        $row = $this->connection->fetchAssociative(
            $sql,
            ['reserva_id' => $reservaId],
        );

        if (false === $row) {
            return null;
        }

        if (
            null === $row['nombre']
            || '' === trim((string) $row['nombre'])
            || null === $row['email']
            || '' === trim((string) $row['email'])
            || null === $row['total_calculado']
        ) {
            return null;
        }

        return new DatosConfirmacionReserva(
            reservaId: (int) $row['id'],
            localizador: (string) $row['localizador'],
            email: Email::fromString((string) $row['email']),
            nombre: (string) $row['nombre'],
            entrada: new \DateTimeImmutable((string) $row['entrada_prevista']),
            salida: new \DateTimeImmutable((string) $row['salida_prevista']),
            tipo: $this->obtenerTipoReserva($row['tipo']),
            limpieza: $this->obtenerServiciosLimpieza($reservaId),
            importe: (float) $row['total_calculado'],
            estado: EstadoReserva::from((string) $row['estado']),
        );
    }

    private function obtenerTipoReserva(mixed $tipo): string
    {
        return match ((int) $tipo) {
            2 => 'Gold Finguer Class',
            3 => 'Reserva Anual',
            default => 'Finguer Class',
        };
    }

    private function obtenerServiciosLimpieza(int $reservaId): string
    {
        $sql = sprintf(
            <<<'SQL'
                SELECT
                    c.codigo,
                    c.nombre
                FROM %s rs
                INNER JOIN %s c
                    ON c.id = rs.servicio_id
                WHERE rs.reserva_id = :reserva_id
                ORDER BY rs.id ASC
            SQL,
            Tables::PARKING_RESERVAS_SERVICIOS,
            Tables::SERVICIOS_CATALOGO,
        );

        $rows = $this->connection->fetchAllAssociative(
            $sql,
            ['reserva_id' => $reservaId],
        );

        if ([] === $rows) {
            return 'Sin servicio de limpieza';
        }

        $servicios = [];

        foreach ($rows as $row) {
            $codigo = (string) $row['codigo'];

            $servicios[] = self::LIMPIEZAS[$codigo]
                ?? (string) $row['nombre'];
        }

        return implode(', ', array_unique($servicios));
    }
}
