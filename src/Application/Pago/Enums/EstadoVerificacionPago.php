<?php

declare(strict_types=1);

namespace App\Application\Pago\Enums;

enum EstadoVerificacionPago: string
{
    case Confirmado = 'confirmado';
    case NoConfirmado = 'no_confirmado';
    case Error = 'error';
    case ReservaNoPendiente = 'reserva_no_pendiente';
    case ImporteNoCoincide = 'importe_no_coincide';
}
