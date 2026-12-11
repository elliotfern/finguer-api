<?php

declare(strict_types=1);

namespace App\Application\Pago\Enums;

enum EstadoRegistroPago: string
{
    case Registrado = 'registrado';
    case NoConfirmado = 'no_confirmado';
    case Error = 'error';
    case ReservaNoPendiente = 'reserva_no_pendiente';
    case ImporteNoCoincide = 'importe_no_coincide';
}
