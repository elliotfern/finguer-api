<?php

declare(strict_types=1);

namespace App\Domain\Notificacion\Repository;

use App\Domain\Notificacion\Entity\Notificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;

interface NotificacionRepositoryInterface
{
    public function existeEnviada(
        int $reservaId,
        TipoNotificacion $tipo,
    ): bool;

    public function registrar(Notificacion $notificacion): void;
}
