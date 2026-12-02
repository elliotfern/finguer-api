<?php

declare(strict_types=1);

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use PHPUnit\Framework\TestCase;

class UsuarioTest extends TestCase
{
    private UsuarioUuid $uuid;
    private Email $email;

    protected function setUp(): void
    {
        $this->uuid = UsuarioUuid::generate();
        $this->email = Email::fromString('test@finguer.com');
    }

    public function testCrearUsuarioNuevo(): void
    {
        $usuario = Usuario::create($this->uuid, $this->email);
        $this->assertSame(UsuarioEstado::Activo, $usuario->estado()); // ← Pendiente → Activo
        $this->assertSame(Rol::Cliente, $usuario->rol());
        $this->assertSame(Locale::Es, $usuario->locale());
        $this->assertFalse($usuario->hasPassword());
    }

    public function testUsuarioAdmin(): void
    {
        $usuario = Usuario::create($this->uuid, $this->email, Rol::Admin);
        $this->assertTrue($usuario->esAdmin());
        $this->assertTrue($usuario->esTrabajador());
        $this->assertFalse($usuario->esCliente());
    }

    public function testUsuarioCliente(): void
    {
        $usuario = Usuario::create($this->uuid, $this->email, Rol::Cliente);
        $this->assertTrue($usuario->esCliente());
        $this->assertFalse($usuario->esAdmin());
    }

    public function testUsuarioConPassword(): void
    {
        $usuario = Usuario::create(
            $this->uuid,
            $this->email,
            Rol::Cliente,
            Locale::Es,
            'hash123',
        );
        $this->assertTrue($usuario->hasPassword());
    }

    public function testRestaurarDesdeBd(): void
    {
        $usuario = Usuario::fromDatabase(
            $this->uuid,
            $this->email,
            UsuarioEstado::Activo,
            Rol::Admin,
            Locale::Ca,
            null,
        );
        $this->assertSame(UsuarioEstado::Activo, $usuario->estado());
        $this->assertSame(Rol::Admin, $usuario->rol());
        $this->assertSame(Locale::Ca, $usuario->locale());
    }

    public function testCrearUsuarioNuevoFijaCreatedYUpdatedAt(): void
    {
        $usuario = Usuario::create($this->uuid, $this->email);

        $this->assertNotNull($usuario->createdAt());
        $this->assertNotNull($usuario->updatedAt());
        $this->assertEquals($usuario->createdAt(), $usuario->updatedAt());
    }

    public function testRestaurarDesdeBdSinFechasDevuelveNull(): void
    {
        $usuario = Usuario::fromDatabase(
            $this->uuid,
            $this->email,
            UsuarioEstado::Activo,
            Rol::Admin,
            Locale::Ca,
            null,
        );

        $this->assertNull($usuario->createdAt());
        $this->assertNull($usuario->updatedAt());
    }

    public function testRestaurarDesdeBdConFechas(): void
    {
        $createdAt = new DateTimeImmutable('2025-01-15 10:00:00');
        $updatedAt = new DateTimeImmutable('2026-03-20 14:30:00');

        $usuario = Usuario::fromDatabase(
            $this->uuid,
            $this->email,
            UsuarioEstado::Activo,
            Rol::Admin,
            Locale::Ca,
            null,
            $createdAt,
            $updatedAt,
        );

        $this->assertSame($createdAt, $usuario->createdAt());
        $this->assertSame($updatedAt, $usuario->updatedAt());
    }

    public function testBloquearPreservaCreatedAtYRefrescaUpdatedAt(): void
    {
        $createdAt = new DateTimeImmutable('2025-01-15 10:00:00');
        $updatedAt = new DateTimeImmutable('2025-01-15 10:00:00');

        $usuario = Usuario::fromDatabase(
            $this->uuid,
            $this->email,
            UsuarioEstado::Activo,
            Rol::Cliente,
            Locale::Es,
            null,
            $createdAt,
            $updatedAt,
        );

        $bloqueado = $usuario->bloquear();

        $this->assertSame($createdAt, $bloqueado->createdAt());
        $this->assertNotSame($updatedAt, $bloqueado->updatedAt());
        $this->assertGreaterThan($updatedAt, $bloqueado->updatedAt());
    }
}
