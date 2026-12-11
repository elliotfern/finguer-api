<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Notificacion;

use App\Domain\Notificacion\Entity\Notificacion;
use App\Domain\Notificacion\Enums\EstadoNotificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;
use App\Domain\Notificacion\Repository\NotificacionRepositoryInterface;
use App\Infrastructure\Persistence\Database\Tables;
use Doctrine\DBAL\Connection;

final readonly class DbalNotificacionRepository implements NotificacionRepositoryInterface
{
    public function __construct(
        private Connection $connection,
    ) {}

    public function existeEnviada(
        int $reservaId,
        TipoNotificacion $tipo,
    ): bool {
        $sql = sprintf(
            <<<'SQL'
                SELECT 1
                FROM %s
                WHERE reserva_id = :reserva_id
                    AND tipo = :tipo
                    AND estado = :estado
                LIMIT 1
                SQL,
            Tables::RESERVAS_NOTIFICACIONES,
        );

        return false !== $this->connection->fetchOne(
            $sql,
            [
                'reserva_id' => $reservaId,
                'tipo' => $tipo->value,
                'estado' => EstadoNotificacion::Enviada->value,
            ],
        );
    }

    /**
     * @throws \JsonException
     */
    public function registrar(Notificacion $notificacion): void
    {
        $sql = sprintf(
            <<<'SQL'
                INSERT INTO %s (
                    reserva_id,
                    tipo,
                    estado,
                    email,
                    payload_json,
                    error_text,
                    created_at
                ) VALUES (
                    :reserva_id,
                    :tipo,
                    :estado,
                    :email,
                    :payload_json,
                    :error_text,
                    :created_at
                )
                SQL,
            Tables::RESERVAS_NOTIFICACIONES,
        );

        $payloadJson = json_encode(
            $notificacion->payload,
            JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR,
        );

        $this->connection->executeStatement(
            $sql,
            [
                'reserva_id' => $notificacion->reservaId,
                'tipo' => $notificacion->tipo->value,
                'estado' => $notificacion->estado->value,
                'email' => $notificacion->email?->value(),
                'payload_json' => $payloadJson,
                'error_text' => $notificacion->errorText,
                'created_at' => $notificacion->createdAt->format('Y-m-d H:i:s'),
            ],
        );
    }
}
