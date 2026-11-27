<?php

declare(strict_types=1);

use App\Domain\Catalogo\ValueObjects\CodigoServicio;
use PHPUnit\Framework\TestCase;

class CodigoServicioTest extends TestCase
{
    public function testCodigoValido(): void
    {
        $codigo = CodigoServicio::fromString('RESERVA_FINGUER');
        $this->assertSame('RESERVA_FINGUER', $codigo->value());
    }

    public function testCodigoSeNormalizaAMayusculas(): void
    {
        $codigo = CodigoServicio::fromString('reserva_finguer');
        $this->assertSame('RESERVA_FINGUER', $codigo->value());
    }

    public function testCodigoVacioLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CodigoServicio::fromString('');
    }

    public function testCodigoDemasiadoLargoLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CodigoServicio::fromString(str_repeat('A', 51));
    }

    public function testCodigoConCaracteresInvalidosLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        CodigoServicio::fromString('RESERVA-FINGUER');
    }

    public function testDosCodigosIguales(): void
    {
        $a = CodigoServicio::fromString('RESERVA_FINGUER');
        $b = CodigoServicio::fromString('reserva_finguer');
        $this->assertTrue($a->equals($b));
    }
}
