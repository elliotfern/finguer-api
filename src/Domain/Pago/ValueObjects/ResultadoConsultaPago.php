<?php

declare(strict_types=1);

namespace App\Domain\Pago\ValueObjects;

use App\Domain\Pago\Enums\EstadoConsultaPago;

final readonly class ResultadoConsultaPago
{
    public function __construct(
        public EstadoConsultaPago $estado,
        public ?string $codigoRespuesta = null,
        public ?string $codigoError = null,
        public ?string $mensajeError = null,
        public ?int $importeCentimos = null,
    ) {}
}
