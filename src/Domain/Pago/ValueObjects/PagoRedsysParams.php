<?php

declare(strict_types=1);

namespace App\Domain\Pago\ValueObjects;

final readonly class PagoRedsysParams
{
    public function __construct(
        public string $params,
        public string $signature,
    ) {
        if ('' === $params || '' === $signature) {
            throw new \InvalidArgumentException('Los parámetros y la firma de Redsys no pueden estar vacíos.');
        }
    }
}
