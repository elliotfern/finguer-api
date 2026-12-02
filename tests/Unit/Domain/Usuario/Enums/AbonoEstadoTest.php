<?php

declare(strict_types=1);

use App\Domain\Usuario\Enums\AbonoEstado;
use PHPUnit\Framework\TestCase;

class AbonoEstadoTest extends TestCase
{
    public function testDesdeStringValido(): void
    {
        $estado = AbonoEstado::from('activo');
        $this->assertSame(AbonoEstado::Activo, $estado);
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(ValueError::class);
        AbonoEstado::from('invalido');
    }

    public function testTryFromInvalidoDevuelveNull(): void
    {
        $this->assertNull(AbonoEstado::tryFrom('invalido'));
    }

    public function testTodosLosEstados(): void
    {
        $this->assertSame('activo', AbonoEstado::Activo->value);
        $this->assertSame('caducado', AbonoEstado::Caducado->value);
        $this->assertSame('cancelado', AbonoEstado::Cancelado->value);
        $this->assertSame('suspendido', AbonoEstado::Suspendido->value);
    }
}
