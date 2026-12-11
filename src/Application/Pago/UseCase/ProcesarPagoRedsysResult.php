<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

final readonly class ProcesarPagoRedsysResult
{
    public function __construct(
        public VerificarPagoRedsysResult $verificacion,
        public RegistrarCobroConfirmadoResult $registro,
    ) {}
}
