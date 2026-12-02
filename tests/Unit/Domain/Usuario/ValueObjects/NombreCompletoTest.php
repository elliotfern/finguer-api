<?php

declare(strict_types=1);

use App\Domain\Usuario\ValueObjects\NombreCompleto;
use PHPUnit\Framework\TestCase;

class NombreCompletoTest extends TestCase
{
    public function testNombreValido(): void
    {
        $nombre = NombreCompleto::fromString('Joan Miró');
        $this->assertSame('Joan Miró', $nombre->value());
    }

    public function testNombreSeNormalizaQuitandoEspacios(): void
    {
        $nombre = NombreCompleto::fromString('  Joan Miró  ');
        $this->assertSame('Joan Miró', $nombre->value());
    }

    public function testNombreVacioLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NombreCompleto::fromString('');
    }

    public function testNombreDemasiadoLargoLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        NombreCompleto::fromString(str_repeat('a', 256));
    }

    public function testDosNombresIguales(): void
    {
        $a = NombreCompleto::fromString('Joan Miró');
        $b = NombreCompleto::fromString('Joan Miró');
        $this->assertTrue($a->equals($b));
    }
}
