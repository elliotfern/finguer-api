<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoRegistroPago;

final readonly class RegistrarCobroConfirmadoResult
{
    public function __construct(
        public EstadoRegistroPago $estado,
    ) {}
}
