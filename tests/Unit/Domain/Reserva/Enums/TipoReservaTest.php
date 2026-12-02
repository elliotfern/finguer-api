<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Reserva\Enums;

use App\Domain\Reserva\Enums\TipoReserva;
use PHPUnit\Framework\TestCase;

class TipoReservaTest extends TestCase
{
    public function testMapeaReservaFinguerAFinguerClass(): void
    {
        $this->assertSame(
            TipoReserva::FinguerClass,
            TipoReserva::fromCodigoServicio('RESERVA_FINGUER'),
        );
    }

    public function testMapeaReservaFinguerGoldAGoldClass(): void
    {
        $this->assertSame(
            TipoReserva::GoldClass,
            TipoReserva::fromCodigoServicio('RESERVA_FINGUER_GOLD'),
        );
    }

    public function testMapeaReservaClienteAnualAAnual(): void
    {
        $this->assertSame(
            TipoReserva::Anual,
            TipoReserva::fromCodigoServicio('RESERVA_CLIENTE_ANUAL'),
        );
    }

    public function testMapeoNoDistingueMayusculasMinusculas(): void
    {
        $this->assertSame(
            TipoReserva::FinguerClass,
            TipoReserva::fromCodigoServicio('reserva_finguer'),
        );
    }

    public function testCodigoDesconocidoLanzaExcepcion(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        TipoReserva::fromCodigoServicio('CODIGO_INEXISTENTE');
    }

    public function testValoresEnterosCoincidenConLegacy(): void
    {
        // Estos valores deben coincidir con la columna `tipo` en parking_reservas
        $this->assertSame(1, TipoReserva::FinguerClass->value);
        $this->assertSame(2, TipoReserva::GoldClass->value);
        $this->assertSame(3, TipoReserva::Anual->value);
    }
}
