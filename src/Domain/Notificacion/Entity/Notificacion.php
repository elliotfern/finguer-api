<?php

declare(strict_types=1);

namespace App\Domain\Notificacion\Entity;

use App\Domain\Notificacion\Enums\EstadoNotificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;
use App\Domain\Shared\ValueObjects\Email;

final readonly class Notificacion
{
    /**
     * @param array<string, mixed> $payload
     */
    public function __construct(
        public ?int $id,
        public int $reservaId,
        public TipoNotificacion $tipo,
        public EstadoNotificacion $estado,
        public ?Email $email,
        public array $payload,
        public ?string $errorText,
        public \DateTimeImmutable $createdAt,
    ) {
        if (null !== $this->id && $this->id <= 0) {
            throw new \InvalidArgumentException('El identificador de la notificación debe ser positivo.');
        }

        if ($this->reservaId <= 0) {
            throw new \InvalidArgumentException('El identificador de la reserva debe ser positivo.');
        }
    }
}
