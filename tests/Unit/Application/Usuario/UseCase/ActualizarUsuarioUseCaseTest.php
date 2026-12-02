<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\ActualizarUsuarioDTO;
use App\Application\Usuario\Security\PasswordHasherInterface;
use App\Application\Usuario\UseCase\ActualizarUsuarioUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Exception\EmailUsuarioDuplicadoException;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ActualizarUsuarioUseCaseTest extends TestCase
{
    private UsuarioRepositoryInterface $usuarioRepository;

    private PasswordHasherInterface $passwordHasher;

    private ActualizarUsuarioUseCase $useCase;

    protected function setUp(): void
    {
        parent::setUp();

        $this->usuarioRepository = $this->createStub(
            UsuarioRepositoryInterface::class,
        );

        $this->passwordHasher = $this->createStub(
            PasswordHasherInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $this->usuarioRepository,
            $this->passwordHasher,
        );
    }

    public function testActualizaLosDatosDelUsuario(): void
    {
        $usuario = $this->crearUsuario();

        $usuarioRepository = $this->createMock(
            UsuarioRepositoryInterface::class,
        );

        $passwordHasher = $this->createMock(
            PasswordHasherInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $usuarioRepository,
            $passwordHasher,
        );

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $usuarioRepository
            ->expects(self::once())
            ->method('update')
            ->with(self::callback(
                static fn (Usuario $actualizado): bool => 'nuevo@example.com' === $actualizado->email()->value()
                    && Rol::Admin === $actualizado->rol()
                    && Locale::Es === $actualizado->locale()
                    && 'hash-anterior' === $actualizado->passwordHash(),
            ));

        $passwordHasher
            ->expects(self::never())
            ->method('hash');

        $dto = new ActualizarUsuarioDTO(
            email: 'nuevo@example.com',
            rol: Rol::Admin,
            locale: Locale::Es,
        );

        $resultado = $this->useCase->execute(
            $usuario->uuid()->toString(),
            $dto,
        );

        self::assertSame(
            'nuevo@example.com',
            $resultado->email()->value(),
        );
    }

    public function testActualizaLaPasswordGenerandoUnNuevoHash(): void
    {
        $usuario = $this->crearUsuario();

        $usuarioRepository = $this->createMock(
            UsuarioRepositoryInterface::class,
        );

        $passwordHasher = $this->createMock(
            PasswordHasherInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $usuarioRepository,
            $passwordHasher,
        );

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $passwordHasher
            ->expects(self::once())
            ->method('hash')
            ->with('nueva-password')
            ->willReturn('hash-nuevo');

        $usuarioRepository
            ->expects(self::once())
            ->method('update')
            ->with(self::callback(
                static fn (Usuario $actualizado): bool => 'hash-nuevo' === $actualizado->passwordHash(),
            ));

        $dto = new ActualizarUsuarioDTO(
            email: 'usuario@example.com',
            password: ' nueva-password ',
        );

        $this->useCase->execute(
            $usuario->uuid()->toString(),
            $dto,
        );
    }

    public function testConservaLaPasswordCuandoSeEnviaVacia(): void
    {
        $usuario = $this->crearUsuario();

        $usuarioRepository = $this->createMock(
            UsuarioRepositoryInterface::class,
        );

        $passwordHasher = $this->createMock(
            PasswordHasherInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $usuarioRepository,
            $passwordHasher,
        );

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $passwordHasher
            ->expects(self::never())
            ->method('hash');

        $usuarioRepository
            ->expects(self::once())
            ->method('update')
            ->with(self::callback(
                static fn (Usuario $actualizado): bool => 'hash-anterior' === $actualizado->passwordHash(),
            ));

        $dto = new ActualizarUsuarioDTO(
            email: 'usuario@example.com',
            password: '   ',
        );

        $this->useCase->execute(
            $usuario->uuid()->toString(),
            $dto,
        );
    }

    public function testActualizaElPerfilCuandoSeProporciona(): void
    {
        $usuario = $this->crearUsuario();

        $usuarioRepository = $this->createMock(
            UsuarioRepositoryInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $usuarioRepository,
            $this->passwordHasher,
        );

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $usuarioRepository
            ->expects(self::once())
            ->method('update');

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil')
            ->with(self::isInstanceOf(Perfil::class));

        $perfilDTO = new ActualizarPerfilDTO(
            nombre: 'Nombre actualizado',
            telefono: '600123456',
        );

        $this->useCase->execute(
            $usuario->uuid()->toString(),
            new ActualizarUsuarioDTO(
                email: 'usuario@example.com',
            ),
            $perfilDTO,
        );
    }

    public function testNoActualizaSiElEmailPerteneceAOtroUsuario(): void
    {
        $usuario = $this->crearUsuario();
        $otroUsuario = $this->crearUsuario();

        $usuarioRepository = $this->createMock(
            UsuarioRepositoryInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $usuarioRepository,
            $this->passwordHasher,
        );

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($otroUsuario);

        $usuarioRepository
            ->expects(self::never())
            ->method('update');

        $this->expectException(
            EmailUsuarioDuplicadoException::class,
        );

        $this->useCase->execute(
            $usuario->uuid()->toString(),
            new ActualizarUsuarioDTO(
                email: 'otro@example.com',
            ),
        );
    }

    public function testLanzaExcepcionSiElUsuarioNoExiste(): void
    {
        $usuarioRepository = $this->createMock(
            UsuarioRepositoryInterface::class,
        );

        $this->useCase = new ActualizarUsuarioUseCase(
            $usuarioRepository,
            $this->passwordHasher,
        );

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn(null);

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('NOT_FOUND');

        $this->useCase->execute(
            '01900000-0000-7000-8000-000000000001',
            new ActualizarUsuarioDTO(
                email: 'usuario@example.com',
            ),
        );
    }

    public function testLanzaExcepcionSiElUuidEstaVacio(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MISSING_UUID');

        $this->useCase->execute(
            '',
            new ActualizarUsuarioDTO(
                email: 'usuario@example.com',
            ),
        );
    }

    private function crearUsuario(): Usuario
    {
        return Usuario::fromDatabase(
            uuid: UsuarioUuid::generate(),
            email: Email::fromString('usuario@example.com'),
            estado: UsuarioEstado::Activo,
            rol: Rol::Cliente,
            locale: Locale::Ca,
            password: 'hash-anterior',
            createdAt: new \DateTimeImmutable('2026-01-01 10:00:00'),
            updatedAt: new \DateTimeImmutable('2026-01-02 10:00:00'),
        );
    }
}
