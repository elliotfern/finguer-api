<?php

declare(strict_types=1);

namespace App\Domain\Pago\Service;

use App\Domain\Pago\ValueObjects\PagoRedsysParams;

interface PasarelaPagoInterface
{
    public function prepararPago(
        string $localizador,
        float $importeConIva,
    ): PagoRedsysParams;
}
