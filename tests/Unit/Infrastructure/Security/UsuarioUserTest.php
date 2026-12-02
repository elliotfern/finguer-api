<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Security;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Infrastructure\Security\UsuarioUser;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class UsuarioUserTest extends TestCase
{
    #[DataProvider('rolesProvider')]
    public function testGetRolesReturnsSymfonyRole(
        Rol $rol,
        string $expectedRole,
    ): void {
        $user = $this->createUsuarioUser($rol);

        self::assertSame([$expectedRole], $user->getRoles());
    }

    public function testGetUserIdentifierReturnsUsuarioUuid(): void
    {
        $uuid = UsuarioUuid::generate();
        $user = $this->createUsuarioUser(Rol::Admin, $uuid);

        self::assertSame(
            $uuid->toString(),
            $user->getUserIdentifier(),
        );
    }

    public function testUsuarioReturnsOriginalEntity(): void
    {
        $usuario = Usuario::fromDatabase(
            UsuarioUuid::generate(),
            Email::fromString('admin@finguer.com'),
            UsuarioEstado::Activo,
            Rol::Admin,
            Locale::Es,
            'hashed-password',
        );

        $user = new UsuarioUser($usuario);

        self::assertSame($usuario, $user->usuario());
    }

    /**
     * @return iterable<string, array{Rol, string}>
     */
    public static function rolesProvider(): iterable
    {
        yield 'admin' => [Rol::Admin, 'ROLE_ADMIN'];
        yield 'trabajador' => [Rol::Trabajador, 'ROLE_TRABAJADOR'];
        yield 'cliente' => [Rol::Cliente, 'ROLE_CLIENTE'];
        yield 'cliente anual' => [Rol::ClienteAnual, 'ROLE_CLIENTE_ANUAL'];
    }

    private function createUsuarioUser(
        Rol $rol,
        ?UsuarioUuid $uuid = null,
    ): UsuarioUser {
        $usuario = Usuario::fromDatabase(
            $uuid ?? UsuarioUuid::generate(),
            Email::fromString('usuario@finguer.com'),
            UsuarioEstado::Activo,
            $rol,
            Locale::Es,
            'hashed-password',
        );

        return new UsuarioUser($usuario);
    }
}
