<?php

declare(strict_types=1);

namespace App\Domain\Reserva\ValueObjects;

final readonly class ReservaServicioLinea
{
    public function __construct(
        public int $servicioId,
        public string $descripcion,
        public float $cantidad,
        public float $precioUnitario,
        public float $impuestoPercent,
        public float $totalBase,
        public float $totalImpuesto,
        public float $totalLinea,
    ) {}
}
