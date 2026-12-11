<?php

declare(strict_types=1);

namespace App\Application\Notificacion\Provider;

use App\Application\Notificacion\DTO\DatosConfirmacionReserva;

interface DatosConfirmacionReservaProviderInterface
{
    public function obtener(int $reservaId): ?DatosConfirmacionReserva;
}
