<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

final readonly class ProcesarPagoRedsysUseCase
{
    public function __construct(
        private VerificarPagoRedsysUseCase $verificarPago,
        private RegistrarCobroConfirmadoUseCase $registrarCobro,
    ) {}

    public function execute(string $localizador): ProcesarPagoRedsysResult
    {
        $verificacion = $this->verificarPago->execute($localizador);

        $registro = $this->registrarCobro->execute(
            $localizador,
            $verificacion,
        );

        return new ProcesarPagoRedsysResult(
            verificacion: $verificacion,
            registro: $registro,
        );
    }
}
