<?php

declare(strict_types=1);

namespace App\Application\Pago\UseCase;

use App\Domain\Pago\ValueObjects\PagoRedsysParams;

final readonly class PrepararPagoResult
{
    public function __construct(
        public PagoRedsysParams $params,
        public string $localizador,
    ) {
        if ('' === trim($localizador)) {
            throw new \InvalidArgumentException('El localizador no puede estar vacío.');
        }
    }
}
