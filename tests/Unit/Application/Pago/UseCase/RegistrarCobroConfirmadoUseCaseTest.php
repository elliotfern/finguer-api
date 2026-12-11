<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoRegistroPago;
use App\Application\Pago\Enums\EstadoVerificacionPago;
use App\Application\Pago\UseCase\RegistrarCobroConfirmadoUseCase;
use App\Application\Pago\UseCase\VerificarPagoRedsysResult;
use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Domain\Pago\Repository\PagoRepositoryInterface;
use App\Domain\Pago\ValueObjects\ResultadoConsultaPago;
use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\CanalReserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\EstadoVehiculo;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use PHPUnit\Framework\TestCase;

final class RegistrarCobroConfirmadoUseCaseTest extends TestCase
{
    private function makeReserva(
        EstadoReserva $estado = EstadoReserva::Pendiente,
    ): Reserva {
        return Reserva::fromDatabase(
            id: 1,
            usuarioUuid: UsuarioUuid::generate(),
            localizador: '0708261234',
            estado: $estado,
            estadoVehiculo: EstadoVehiculo::PendienteEntrada,
            fechaReserva: new \DateTimeImmutable('2026-08-07 09:00:00'),
            entradaPrevista: new \DateTimeImmutable('2026-08-07 10:00:00'),
            salidaPrevista: new \DateTimeImmutable('2026-08-11 10:00:00'),
            subtotalCalculado: 100.0,
            ivaCalculado: 21.0,
            totalCalculado: 121.0,
            vehiculo: 'Seat Ibiza',
            matricula: '1234ABC',
            personas: 2,
            tipo: TipoReserva::FinguerClass,
            vuelo: 'IB1234',
            notas: null,
            canal: CanalReserva::Web,
            lineas: [],
            createdAt: new \DateTimeImmutable(),
            updatedAt: new \DateTimeImmutable(),
        );
    }

    private function makeVerificacion(
        EstadoVerificacionPago $estado = EstadoVerificacionPago::Confirmado,
        ?int $importeCentimos = 12100,
    ): VerificarPagoRedsysResult {
        $consulta = EstadoVerificacionPago::Confirmado === $estado
            ? new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Confirmado,
                codigoRespuesta: '0000',
                importeCentimos: $importeCentimos,
            )
            : null;

        return new VerificarPagoRedsysResult(
            estado: $estado,
            consulta: $consulta,
        );
    }

    private function makeUseCase(
        ReservaRepositoryInterface $reservaRepo,
        PagoRepositoryInterface $pagoRepo,
        TransactionManagerInterface $transactionManager,
    ): RegistrarCobroConfirmadoUseCase {
        return new RegistrarCobroConfirmadoUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );
    }

    public function testRegistraElCobroYMarcaLaReservaComoPagada(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->once())
            ->method('findByLocalizadorForUpdate')
            ->with('0708261234')
            ->willReturn($reserva);

        $reservaRepo
            ->expects($this->once())
            ->method('actualizarEstado')
            ->with(
                1,
                EstadoReserva::Pendiente,
                EstadoReserva::Pagada,
            );

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo
            ->expects($this->once())
            ->method('registrarCobroConfirmado')
            ->with(1, '0708261234', 121.0);

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->once())->method('beginTransaction');
        $transactionManager->expects($this->once())->method('commit');
        $transactionManager->expects($this->never())->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $resultado = $useCase->execute(
            '0708261234',
            $this->makeVerificacion(),
        );

        $this->assertSame(EstadoRegistroPago::Registrado, $resultado->estado);
    }

    public function testNoRegistraNadaCuandoElPagoNoEstaConfirmado(): void
    {
        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo->expects($this->never())->method('findByLocalizadorForUpdate');
        $reservaRepo->expects($this->never())->method('actualizarEstado');

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo->expects($this->never())->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->never())->method('beginTransaction');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $resultado = $useCase->execute(
            '0708261234',
            $this->makeVerificacion(EstadoVerificacionPago::NoConfirmado),
        );

        $this->assertSame(EstadoRegistroPago::NoConfirmado, $resultado->estado);
    }

    public function testNoRegistraNadaCuandoLaVerificacionHaFallado(): void
    {
        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo->expects($this->never())->method('findByLocalizadorForUpdate');

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo->expects($this->never())->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->never())->method('beginTransaction');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $resultado = $useCase->execute(
            '0708261234',
            $this->makeVerificacion(EstadoVerificacionPago::Error),
        );

        $this->assertSame(EstadoRegistroPago::Error, $resultado->estado);
    }

    public function testNoVuelveARegistrarUnaReservaYaPagada(): void
    {
        $reserva = $this->makeReserva(EstadoReserva::Pagada);

        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->once())
            ->method('findByLocalizadorForUpdate')
            ->willReturn($reserva);

        $reservaRepo->expects($this->never())->method('actualizarEstado');

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo->expects($this->never())->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->once())->method('beginTransaction');
        $transactionManager->expects($this->once())->method('commit');
        $transactionManager->expects($this->never())->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $resultado = $useCase->execute(
            '0708261234',
            $this->makeVerificacion(),
        );

        $this->assertSame(
            EstadoRegistroPago::ReservaNoPendiente,
            $resultado->estado,
        );
    }

    public function testNoRegistraElPagoSiElImporteNoCoincide(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->once())
            ->method('findByLocalizadorForUpdate')
            ->willReturn($reserva);

        $reservaRepo->expects($this->never())->method('actualizarEstado');

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo->expects($this->never())->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->once())->method('beginTransaction');
        $transactionManager->expects($this->once())->method('commit');
        $transactionManager->expects($this->never())->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $resultado = $useCase->execute(
            '0708261234',
            $this->makeVerificacion(
                EstadoVerificacionPago::Confirmado,
                12000,
            ),
        );

        $this->assertSame(
            EstadoRegistroPago::ImporteNoCoincide,
            $resultado->estado,
        );
    }

    public function testLanzaExcepcionSiLaReservaNoExisteYRevierteLaTransaccion(): void
    {
        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->once())
            ->method('findByLocalizadorForUpdate')
            ->willReturn(null);

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo->expects($this->never())->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->once())->method('beginTransaction');
        $transactionManager->expects($this->never())->method('commit');
        $transactionManager->expects($this->once())->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $this->expectException(ReservaNotFoundException::class);

        $useCase->execute('0708261234', $this->makeVerificacion());
    }

    public function testRevierteLaTransaccionSiFallaElRegistroDelPago(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->once())
            ->method('findByLocalizadorForUpdate')
            ->willReturn($reserva);

        $reservaRepo->expects($this->never())->method('actualizarEstado');

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo
            ->expects($this->once())
            ->method('registrarCobroConfirmado')
            ->willThrowException(new \RuntimeException('Error insertando el pago'));

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->once())->method('beginTransaction');
        $transactionManager->expects($this->never())->method('commit');
        $transactionManager->expects($this->once())->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Error insertando el pago');

        $useCase->execute('0708261234', $this->makeVerificacion());
    }

    public function testRevierteLaTransaccionSiFallaLaActualizacionDeLaReserva(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->once())
            ->method('findByLocalizadorForUpdate')
            ->willReturn($reserva);

        $reservaRepo
            ->expects($this->once())
            ->method('actualizarEstado')
            ->willThrowException(new \RuntimeException('Error actualizando la reserva'));

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo
            ->expects($this->once())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager->expects($this->once())->method('beginTransaction');
        $transactionManager->expects($this->never())->method('commit');
        $transactionManager->expects($this->once())->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $this->expectException(\RuntimeException::class);
        $this->expectExceptionMessage('Error actualizando la reserva');

        $useCase->execute('0708261234', $this->makeVerificacion());
    }

    public function testDevuelveErrorSiLaVerificacionConfirmadaNoIncluyeImporte(): void
    {
        $reservaRepo = $this->createMock(ReservaRepositoryInterface::class);
        $reservaRepo
            ->expects($this->never())
            ->method('findByLocalizadorForUpdate');

        $reservaRepo
            ->expects($this->never())
            ->method('actualizarEstado');

        $pagoRepo = $this->createMock(PagoRepositoryInterface::class);
        $pagoRepo
            ->expects($this->never())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $transactionManager
            ->expects($this->never())
            ->method('beginTransaction');

        $transactionManager
            ->expects($this->never())
            ->method('commit');

        $transactionManager
            ->expects($this->never())
            ->method('rollBack');

        $useCase = $this->makeUseCase(
            $reservaRepo,
            $pagoRepo,
            $transactionManager,
        );

        $resultado = $useCase->execute(
            '0708261234',
            $this->makeVerificacion(
                EstadoVerificacionPago::Confirmado,
                null,
            ),
        );

        $this->assertSame(
            EstadoRegistroPago::Error,
            $resultado->estado,
        );
    }
}
