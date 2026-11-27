<?php

declare(strict_types=1);

use App\Domain\Catalogo\Enums\TipoServicio;
use PHPUnit\Framework\TestCase;

class TipoServicioTest extends TestCase
{
    public function testDesdeStringValido(): void
    {
        $this->assertSame(TipoServicio::Parking, TipoServicio::from('parking'));
        $this->assertSame(TipoServicio::Extra, TipoServicio::from('extra'));
        $this->assertSame(TipoServicio::Seguro, TipoServicio::from('seguro'));
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(ValueError::class);
        TipoServicio::from('invalido');
    }
}
