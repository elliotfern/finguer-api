<?php

// UsuarioEstadoTest.php
declare(strict_types=1);

use App\Domain\Usuario\Enums\UsuarioEstado;
use PHPUnit\Framework\TestCase;

class UsuarioEstadoTest extends TestCase
{
    public function testDesdeStringValido(): void
    {
        $estado = UsuarioEstado::from('activo');
        $this->assertSame(UsuarioEstado::Activo, $estado);
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(ValueError::class);
        UsuarioEstado::from('invalido');
    }

    public function testTryFromInvalidoDevuelveNull(): void
    {
        $this->assertNull(UsuarioEstado::tryFrom('invalido'));
    }
}
