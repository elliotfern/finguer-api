<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Application\Usuario\UseCase\ActualizarClienteAnualUseCase;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Abono;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\AbonoEstado;
use App\Domain\Usuario\Repository\AbonoRepositoryInterface;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Domain\Usuario\ValueObjects\Matricula;
use PHPUnit\Framework\TestCase;

final class ActualizarClienteAnualUseCaseTest extends TestCase
{
    private const UUID = '01900000-0000-7000-8000-000000000001';

    public function testActualizaPerfilYAbonoExistenteConservandoIdYEstado(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createMock(AbonoRepositoryInterface::class);

        $uuid = UsuarioUuid::fromString(self::UUID);
        $usuario = $this->crearUsuario();

        $abonoExistente = Abono::fromDatabase(
            id: UsuarioUuid::generate(),
            usuarioUuid: $uuid,
            estado: AbonoEstado::Activo,
            fechaInicio: new \DateTimeImmutable('2025-01-01'),
            fechaFin: new \DateTimeImmutable('2026-01-01'),
            limiteReservas: 10,
            matricula: Matricula::fromString('1234ABC'),
            vehiculo: null,
            observaciones: null,
        );

        $transactionManager
            ->expects(self::once())
            ->method('beginTransaction');

        $transactionManager
            ->expects(self::once())
            ->method('commit');

        $transactionManager
            ->expects(self::never())
            ->method('rollBack');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->with(self::callback(
                static fn (UsuarioUuid $value): bool => self::UUID === $value->toString(),
            ))
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil')
            ->with(self::isInstanceOf(Perfil::class));

        $abonoRepository
            ->expects(self::once())
            ->method('findByUsuarioUuid')
            ->with($uuid)
            ->willReturn([$abonoExistente]);

        $abonoRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static function (Abono $abono) use ($abonoExistente): bool {
                    self::assertSame(
                        $abonoExistente->id()->toString(),
                        $abono->id()->toString(),
                    );

                    self::assertSame(
                        AbonoEstado::Activo,
                        $abono->estado(),
                    );

                    self::assertSame(
                        '2026-01-01',
                        $abono->fechaInicio()->format('Y-m-d'),
                    );

                    self::assertSame(
                        '2027-01-01',
                        $abono->fechaFin()->format('Y-m-d'),
                    );

                    self::assertSame(
                        '5678DEF',
                        (string) $abono->matricula(),
                    );

                    return true;
                },
            ));

        $useCase = new ActualizarClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $resultado = $useCase->execute($this->datosCliente());

        self::assertSame($usuario, $resultado);
    }

    public function testCreaUnAbonoNuevoCuandoElUsuarioNoTieneNinguno(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createMock(AbonoRepositoryInterface::class);

        $uuid = UsuarioUuid::fromString(self::UUID);
        $usuario = $this->crearUsuario();

        $transactionManager
            ->expects(self::once())
            ->method('beginTransaction');

        $transactionManager
            ->expects(self::once())
            ->method('commit');

        $transactionManager
            ->expects(self::never())
            ->method('rollBack');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil')
            ->with(self::isInstanceOf(Perfil::class));

        $abonoRepository
            ->expects(self::once())
            ->method('findByUsuarioUuid')
            ->with($uuid)
            ->willReturn([]);

        $abonoRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::callback(
                static function (Abono $abono): bool {
                    self::assertSame(
                        AbonoEstado::Activo,
                        $abono->estado(),
                    );

                    self::assertSame(
                        '5678DEF',
                        (string) $abono->matricula(),
                    );

                    return true;
                },
            ));

        $useCase = new ActualizarClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $resultado = $useCase->execute($this->datosCliente());

        self::assertSame($usuario, $resultado);
    }

    public function testRechazaLaActualizacionCuandoFaltaElUuid(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createStub(AbonoRepositoryInterface::class);

        $transactionManager
            ->expects(self::never())
            ->method('beginTransaction');

        $usuarioRepository
            ->expects(self::never())
            ->method('findByUuid');

        $useCase = new ActualizarClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MISSING_UUID');

        $useCase->execute([
            'nombre' => 'Juan Pérez',
        ]);
    }

    public function testRechazaLaActualizacionCuandoElUsuarioNoExiste(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createStub(AbonoRepositoryInterface::class);

        $transactionManager
            ->expects(self::never())
            ->method('beginTransaction');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn(null);

        $useCase = new ActualizarClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('NOT_FOUND');

        $useCase->execute($this->datosCliente());
    }

    public function testRevierteLaTransaccionSiFallaElGuardadoDelAbono(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createMock(AbonoRepositoryInterface::class);

        $uuid = UsuarioUuid::fromString(self::UUID);
        $usuario = $this->crearUsuario();

        $transactionManager
            ->expects(self::once())
            ->method('beginTransaction');

        $transactionManager
            ->expects(self::never())
            ->method('commit');

        $transactionManager
            ->expects(self::once())
            ->method('rollBack');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByUuid')
            ->willReturn($usuario);

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil');

        $abonoRepository
            ->expects(self::once())
            ->method('findByUsuarioUuid')
            ->with($uuid)
            ->willReturn([]);

        $abonoRepository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(
                new \RuntimeException('Error al guardar el abono.'),
            );

        $useCase = new ActualizarClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Error al guardar el abono.');

        $useCase->execute($this->datosCliente());
    }

    private function crearUsuario(): Usuario
    {
        return UsuarioFactory::crear(
            CrearUsuarioDTO::fromArray([
                'email' => 'cliente.anual@example.com',
                'tipo_rol' => 'cliente_anual',
            ]),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function datosCliente(): array
    {
        return [
            'uuid' => self::UUID,
            'nombre' => 'Juan Pérez',
            'telefono' => '600123456',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2027-01-01',
            'matricula' => '5678DEF',
        ];
    }
}
