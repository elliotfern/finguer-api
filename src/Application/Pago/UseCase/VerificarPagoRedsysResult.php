<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoVerificacionPago;
use App\Domain\Pago\ValueObjects\ResultadoConsultaPago;

final readonly class VerificarPagoRedsysResult
{
    public function __construct(
        public EstadoVerificacionPago $estado,
        public ?ResultadoConsultaPago $consulta = null,
    ) {}
}
