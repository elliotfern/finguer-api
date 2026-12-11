<?php

declare(strict_types=1);

namespace App\Domain\Pago\Service;

use App\Domain\Pago\ValueObjects\ResultadoConsultaPago;

interface VerificadorPagoInterface
{
    public function consultar(string $localizador): ResultadoConsultaPago;
}
