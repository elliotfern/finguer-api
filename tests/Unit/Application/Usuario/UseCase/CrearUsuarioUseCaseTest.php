<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\UseCase\CrearUsuarioUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Exception\EmailUsuarioDuplicadoException;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class CrearUsuarioUseCaseTest extends TestCase
{
    public function testCreaUsuarioYPerfilCuandoEmailNoExiste(): void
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

        $useCase = new CrearUsuarioUseCase($repository);

        $usuario = $useCase->execute(
            new CrearUsuarioDTO('nuevo@finguer.com'),
            new ActualizarPerfilDTO(
                nombre: 'Maria Garcia',
                telefono: '600123456',
            ),
        );

        self::assertSame($usuario, $usuarioGuardado);
        self::assertInstanceOf(Perfil::class, $perfilGuardado);
        self::assertSame(
            $usuario->uuid()->toBytes(),
            $perfilGuardado->usuarioUuid()->toBytes(),
        );
        self::assertSame('nuevo@finguer.com', $usuario->email()->value());
    }

    public function testLanzaExcepcionCuandoEmailYaExiste(): void
    {
        $existente = Usuario::create(
            uuid: UsuarioUuid::generate(),
            email: Email::fromString('existente@finguer.com'),
        );

        $repository = $this->createMock(UsuarioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($existente);

        $repository
            ->expects(self::never())
            ->method('crearConPerfil');

        $useCase = new CrearUsuarioUseCase($repository);

        $this->expectException(EmailUsuarioDuplicadoException::class);

        $useCase->execute(
            new CrearUsuarioDTO('existente@finguer.com'),
            new ActualizarPerfilDTO(nombre: 'Otro nombre'),
        );
    }
}
