<?php

declare(strict_types=1);

use App\Domain\Usuario\ValueObjects\Nif;
use PHPUnit\Framework\TestCase;

class NifTest extends TestCase
{
    public function testNifEspanolValido(): void
    {
        $nif = Nif::fromString('12345678Z');
        $this->assertSame('12345678Z', $nif->value());
    }

    public function testNifAlemanValido(): void
    {
        $nif = Nif::fromString('DE123456789');
        $this->assertSame('DE123456789', $nif->value());
    }

    public function testNifSeNormalizaAMayusculas(): void
    {
        $nif = Nif::fromString('12345678z');
        $this->assertSame('12345678Z', $nif->value());
    }

    public function testNifVacioLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Nif::fromString('');
    }

    public function testNifDemasiadoLargoLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Nif::fromString(str_repeat('A', 31));
    }

    public function testNifConCaracteresInvalidosLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Nif::fromString('12345@#$%');
    }

    public function testDosNifIguales(): void
    {
        $a = Nif::fromString('12345678Z');
        $b = Nif::fromString('12345678z');
        $this->assertTrue($a->equals($b));
    }
}
