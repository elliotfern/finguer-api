<?php

declare(strict_types=1);

namespace App\Application\Notificacion\DTO;

use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Shared\ValueObjects\Email;

final readonly class DatosConfirmacionReserva
{
    public function __construct(
        public int $reservaId,
        public EstadoReserva $estado,
        public string $localizador,
        public Email $email,
        public string $nombre,
        public \DateTimeImmutable $entrada,
        public \DateTimeImmutable $salida,
        public string $tipo,
        public string $limpieza,
        public float $importe,
    ) {
        if ($this->reservaId <= 0) {
            throw new \InvalidArgumentException('El ID de la reserva debe ser mayor que cero.');
        }

        if ('' === trim($this->localizador)) {
            throw new \InvalidArgumentException('El localizador de la reserva es obligatorio.');
        }

        if ('' === trim($this->nombre)) {
            throw new \InvalidArgumentException('El nombre del cliente es obligatorio.');
        }

        if ($this->salida <= $this->entrada) {
            throw new \InvalidArgumentException('La fecha de salida debe ser posterior a la entrada.');
        }

        if ($this->importe < 0) {
            throw new \InvalidArgumentException('El importe no puede ser negativo.');
        }
    }
}
