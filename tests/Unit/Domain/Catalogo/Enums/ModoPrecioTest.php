<?php

declare(strict_types=1);

use App\Domain\Catalogo\Enums\ModoPrecio;
use PHPUnit\Framework\TestCase;

class ModoPrecioTest extends TestCase
{
    public function testDesdeStringValido(): void
    {
        $this->assertSame(ModoPrecio::Fijo, ModoPrecio::from('FIJO'));
        $this->assertSame(
            ModoPrecio::PorcentajeCondicional,
            ModoPrecio::from('PORCENTAJE_CONDICIONAL'),
        );
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(ValueError::class);
        ModoPrecio::from('invalido');
    }
}
