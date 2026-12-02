<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\UseCase\AltaClienteUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class AltaClienteUseCaseTest extends TestCase
{
    public function testDevuelveUuidExistenteSinModificarDatos(): void
    {
        $uuid = UsuarioUuid::generate();

        $existente = Usuario::create(
            uuid: $uuid,
            email: Email::fromString('existente@finguer.com'),
            rol: Rol::Admin,
        );

        $repository = $this->createMock(UsuarioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($existente);

        $repository
            ->expects(self::never())
            ->method('crearConPerfil');

        $useCase = new AltaClienteUseCase($repository);

        $resultado = $useCase->execute(
            'existente@finguer.com',
            Locale::Es,
            new ActualizarPerfilDTO(nombre: 'Nombre no utilizado'),
        );

        self::assertSame($uuid->toBytes(), $resultado->toBytes());
    }

    public function testCreaClienteYPerfilCuandoEmailNoExiste(): void
    {
        $usuarioGuardado = null;
        $perfilGuardado = null;

        $repository = $this->createMock(UsuarioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $repository
            ->expects(self::once())
            ->method('crearConPerfil')
            ->willReturnCallback(
                static function (Usuario $usuario, Perfil $perfil) use (
                    &$usuarioGuardado,
                    &$perfilGuardado,
                ): void {
                    $usuarioGuardado = $usuario;
                    $perfilGuardado = $perfil;
                },
            );

        $useCase = new AltaClienteUseCase($repository);

        $resultado = $useCase->execute(
            'nuevo@finguer.com',
            Locale::Es,
            new ActualizarPerfilDTO(
                nombre: 'Maria Garcia',
                telefono: '600123456',
            ),
        );

        self::assertInstanceOf(Usuario::class, $usuarioGuardado);
        self::assertInstanceOf(Perfil::class, $perfilGuardado);
        self::assertSame(Rol::Cliente, $usuarioGuardado->rol());
        self::assertSame('nuevo@finguer.com', $usuarioGuardado->email()->value());
        self::assertSame(
            $usuarioGuardado->uuid()->toBytes(),
            $perfilGuardado->usuarioUuid()->toBytes(),
        );
        self::assertSame(
            $usuarioGuardado->uuid()->toBytes(),
            $resultado->toBytes(),
        );
    }
}
