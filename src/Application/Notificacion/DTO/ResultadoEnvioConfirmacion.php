<?php

declare(strict_types=1);

namespace App\Application\Notificacion\DTO;

final readonly class ResultadoEnvioConfirmacion
{
    private function __construct(
        public bool $enviado,
        public bool $omitido,
        public ?string $error,
    ) {}

    public static function enviado(): self
    {
        return new self(true, false, null);
    }

    public static function omitido(): self
    {
        return new self(false, true, null);
    }

    public static function error(string $mensaje): self
    {
        return new self(false, false, $mensaje);
    }
}
