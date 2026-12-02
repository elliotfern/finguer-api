<?php

// RolTest.php
declare(strict_types=1);

use App\Domain\Usuario\Enums\Rol;
use PHPUnit\Framework\TestCase;

class RolTest extends TestCase
{
    public function testDesdeStringValido(): void
    {
        $rol = Rol::from('admin');
        $this->assertSame(Rol::Admin, $rol);
    }

    public function testClienteAnual(): void
    {
        $rol = Rol::from('cliente_anual');
        $this->assertSame(Rol::ClienteAnual, $rol);
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(ValueError::class);
        Rol::from('invalido');
    }
}
