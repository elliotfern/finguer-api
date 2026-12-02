<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Shared\Exception\AuthException;
use App\Application\Usuario\Security\JwtServiceInterface;
use App\Application\Usuario\Security\PasswordVerifierInterface;
use App\Application\Usuario\UseCase\LoginUserUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use PHPUnit\Framework\MockObject\MockObject;
use PHPUnit\Framework\TestCase;

final class LoginUserUseCaseTest extends TestCase
{
    private UsuarioRepositoryInterface&MockObject $repository;
    private PasswordVerifierInterface&MockObject $passwordVerifier;
    private JwtServiceInterface&MockObject $jwtService;

    private LoginUserUseCase $useCase;

    protected function setUp(): void
    {
        $this->repository = $this->createMock(UsuarioRepositoryInterface::class);
        $this->passwordVerifier = $this->createMock(PasswordVerifierInterface::class);
        $this->jwtService = $this->createMock(JwtServiceInterface::class);

        $this->useCase = new LoginUserUseCase(
            $this->repository,
            $this->passwordVerifier,
            $this->jwtService,
        );
    }

    public function testLoginExitosoDeAdministrador(): void
    {
        $user = $this->createUser(Rol::Admin);

        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($user);

        $this->passwordVerifier
            ->expects(self::once())
            ->method('verify')
            ->with('123456', 'hashed-password')
            ->willReturn(true);

        $this->jwtService
            ->expects(self::once())
            ->method('generate')
            ->with(self::callback(
                static fn (array $payload): bool => isset($payload['sub'], $payload['iat'], $payload['exp'])
                    && $payload['sub'] === $user->uuid()->toString()
                    && $payload['exp'] - $payload['iat'] === 864000
                    && !isset($payload['role']),
            ))
            ->willReturn('fake-token');

        $result = $this->useCase->execute('admin@finguer.com', '123456');

        self::assertSame('fake-token', $result['token']);
        self::assertSame('Accés autoritzat, accedint a la intranet...', $result['message']);
        self::assertGreaterThan(time(), $result['expiresAt']);
    }

    public function testLoginExitosoDeTrabajador(): void
    {
        $user = $this->createUser(Rol::Trabajador);

        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($user);

        $this->passwordVerifier
            ->expects(self::once())
            ->method('verify')
            ->willReturn(true);

        $this->jwtService
            ->expects(self::once())
            ->method('generate')
            ->willReturn('worker-token');

        $result = $this->useCase->execute('worker@finguer.com', '123456');

        self::assertSame('worker-token', $result['token']);
    }

    public function testUsuarioInexistenteLanzaExcepcion(): void
    {
        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $this->passwordVerifier->expects(self::never())->method('verify');
        $this->jwtService->expects(self::never())->method('generate');

        $this->expectException(AuthException::class);

        $this->useCase->execute('noexiste@finguer.com', '123456');
    }

    public function testPasswordIncorrectoLanzaExcepcion(): void
    {
        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($this->createUser(Rol::Admin));

        $this->passwordVerifier
            ->expects(self::once())
            ->method('verify')
            ->willReturn(false);

        $this->jwtService->expects(self::never())->method('generate');

        $this->expectException(AuthException::class);

        $this->useCase->execute('admin@finguer.com', 'incorrecta');
    }

    public function testRolClienteNoAutorizado(): void
    {
        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($this->createUser(Rol::Cliente));

        $this->passwordVerifier
            ->expects(self::once())
            ->method('verify')
            ->willReturn(true);

        $this->jwtService->expects(self::never())->method('generate');

        $this->expectException(AuthException::class);

        $this->useCase->execute('cliente@finguer.com', '123456');
    }

    public function testUsuarioSinPasswordNoInvocaVerificador(): void
    {
        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($this->createUser(Rol::Admin, password: null));

        $this->passwordVerifier->expects(self::never())->method('verify');
        $this->jwtService->expects(self::never())->method('generate');

        $this->expectException(AuthException::class);

        $this->useCase->execute('admin@finguer.com', '123456');
    }

    public function testUsuarioBloqueadoNoPuedeAcceder(): void
    {
        $this->assertEstadoNoAutorizado(UsuarioEstado::Bloqueado);
    }

    public function testUsuarioEliminadoNoPuedeAcceder(): void
    {
        $this->assertEstadoNoAutorizado(UsuarioEstado::Eliminado);
    }

    public function testUsuarioPendienteNoPuedeAcceder(): void
    {
        $this->assertEstadoNoAutorizado(UsuarioEstado::Pendiente);
    }

    private function assertEstadoNoAutorizado(UsuarioEstado $estado): void
    {
        $this->repository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($this->createUser(Rol::Admin, estado: $estado));

        $this->passwordVerifier->expects(self::never())->method('verify');
        $this->jwtService->expects(self::never())->method('generate');

        try {
            $this->useCase->execute('admin@finguer.com', '123456');
            self::fail('Se esperaba AuthException.');
        } catch (AuthException) {
            self::assertTrue(true);
        }
    }

    private function createUser(
        Rol $rol,
        ?string $password = 'hashed-password',
        UsuarioEstado $estado = UsuarioEstado::Activo,
    ): Usuario {
        return Usuario::fromDatabase(
            UsuarioUuid::generate(),
            Email::fromString('admin@finguer.com'),
            $estado,
            $rol,
            Locale::Es,
            $password,
        );
    }
}
