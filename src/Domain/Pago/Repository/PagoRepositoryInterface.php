<?php

declare(strict_types=1);

namespace App\Domain\Pago\Repository;

interface PagoRepositoryInterface
{
    public function registrarCobroConfirmado(
        int $reservaId,
        string $localizador,
        float $importe,
    ): void;
}
