<?php

declare(strict_types=1);

namespace App\Domain\Pago\Enums;

enum EstadoConsultaPago: string
{
    case Confirmado = 'confirmado';
    case NoConfirmado = 'no_confirmado';
    case Error = 'error';
}
