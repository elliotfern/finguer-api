<?php

declare(strict_types=1);

namespace App\Domain\Notificacion\Enums;

enum EstadoNotificacion: string
{
    case Enviada = 'enviada';
    case Omitida = 'omitida';
    case Error = 'error';
}
