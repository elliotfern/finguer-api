<?php

declare(strict_types=1);

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use PHPUnit\Framework\TestCase;

class UsuarioUuidTest extends TestCase
{
    public function testGenerarUuid(): void
    {
        $uuid = UsuarioUuid::generate();
        $this->assertNotEmpty($uuid->toString());
    }

    public function testDesdeStringValido(): void
    {
        $uuid = UsuarioUuid::generate();
        $restored = UsuarioUuid::fromString($uuid->toString());
        $this->assertTrue($uuid->equals($restored));
    }

    public function testDesdeBytesValidos(): void
    {
        $uuid = UsuarioUuid::generate();
        $restored = UsuarioUuid::fromBytes($uuid->toBytes());
        $this->assertTrue($uuid->equals($restored));
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UsuarioUuid::fromString('no-es-un-uuid');
    }

    public function testBytesInvalidosLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        UsuarioUuid::fromBytes('corto');
    }

    public function testDosUuidIguales(): void
    {
        $uuid = UsuarioUuid::generate();
        $other = UsuarioUuid::fromString($uuid->toString());
        $this->assertTrue($uuid->equals($other));
    }
}
