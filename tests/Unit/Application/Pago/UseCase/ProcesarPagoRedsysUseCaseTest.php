<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoRegistroPago;
use App\Application\Pago\Enums\EstadoVerificacionPago;
use App\Application\Pago\UseCase\ProcesarPagoRedsysUseCase;
use App\Application\Pago\UseCase\RegistrarCobroConfirmadoUseCase;
use App\Application\Pago\UseCase\VerificarPagoRedsysUseCase;
use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Domain\Pago\Repository\PagoRepositoryInterface;
use App\Domain\Pago\Service\VerificadorPagoInterface;
use App\Domain\Pago\ValueObjects\ResultadoConsultaPago;
use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\CanalReserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\EstadoVehiculo;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use PHPUnit\Framework\TestCase;

final class ProcesarPagoRedsysUseCaseTest extends TestCase
{
    public function testRegistraElCobroCuandoRedsysConfirmaElPago(): void
    {
        $localizador = '0708261234';
        $reserva = $this->crearReserva();

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn($reserva);

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizadorForUpdate')
            ->with($localizador)
            ->willReturn($reserva);

        $reservaRepository
            ->expects(self::once())
            ->method('actualizarEstado')
            ->with(
                1,
                EstadoReserva::Pendiente,
                EstadoReserva::Pagada,
            );

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::once())
            ->method('consultar')
            ->with($localizador)
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Confirmado,
                codigoRespuesta: '0000',
                importeCentimos: 12100,
            ));

        $pagoRepository = $this->createMock(
            PagoRepositoryInterface::class,
        );

        $pagoRepository
            ->expects(self::once())
            ->method('registrarCobroConfirmado')
            ->with(1, $localizador, 121.0);

        $transactionManager = $this->createMock(
            TransactionManagerInterface::class,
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

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $resultado = $useCase->execute($localizador);

        self::assertSame(
            EstadoVerificacionPago::Confirmado,
            $resultado->verificacion->estado,
        );

        self::assertSame(
            EstadoRegistroPago::Registrado,
            $resultado->registro->estado,
        );
    }

    public function testNoRegistraElCobroCuandoRedsysNoConfirmaElPago(): void
    {
        $localizador = '0708261234';
        $reserva = $this->crearReserva();

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn($reserva);

        $reservaRepository
            ->expects(self::never())
            ->method('findByLocalizadorForUpdate');

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::once())
            ->method('consultar')
            ->with($localizador)
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::NoConfirmado,
                codigoRespuesta: '0184',
            ));

        $pagoRepository = $this->createMock(
            PagoRepositoryInterface::class,
        );

        $pagoRepository
            ->expects(self::never())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(
            TransactionManagerInterface::class,
        );

        $transactionManager
            ->expects(self::never())
            ->method('beginTransaction');

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $resultado = $useCase->execute($localizador);

        self::assertSame(
            EstadoVerificacionPago::NoConfirmado,
            $resultado->verificacion->estado,
        );

        self::assertSame(
            EstadoRegistroPago::NoConfirmado,
            $resultado->registro->estado,
        );
    }

    public function testNoRegistraElCobroCuandoElImporteNoCoincide(): void
    {
        $localizador = '0708261234';
        $reserva = $this->crearReserva();

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn($reserva);

        $reservaRepository
            ->expects(self::never())
            ->method('findByLocalizadorForUpdate');

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::once())
            ->method('consultar')
            ->with($localizador)
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Confirmado,
                codigoRespuesta: '0000',
                importeCentimos: 12000,
            ));

        $pagoRepository = $this->createMock(
            PagoRepositoryInterface::class,
        );

        $pagoRepository
            ->expects(self::never())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(
            TransactionManagerInterface::class,
        );

        $transactionManager
            ->expects(self::never())
            ->method('beginTransaction');

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $resultado = $useCase->execute($localizador);

        self::assertSame(
            EstadoVerificacionPago::ImporteNoCoincide,
            $resultado->verificacion->estado,
        );

        self::assertSame(
            EstadoRegistroPago::ImporteNoCoincide,
            $resultado->registro->estado,
        );
    }

    private function crearUseCase(
        ReservaRepositoryInterface $reservaRepository,
        VerificadorPagoInterface $verificadorPago,
        PagoRepositoryInterface $pagoRepository,
        TransactionManagerInterface $transactionManager,
    ): ProcesarPagoRedsysUseCase {
        $verificar = new VerificarPagoRedsysUseCase(
            $reservaRepository,
            $verificadorPago,
        );

        $registrar = new RegistrarCobroConfirmadoUseCase(
            $reservaRepository,
            $pagoRepository,
            $transactionManager,
        );

        return new ProcesarPagoRedsysUseCase(
            $verificar,
            $registrar,
        );
    }

    private function crearReserva(
        EstadoReserva $estado = EstadoReserva::Pendiente,
    ): Reserva {
        $ahora = new \DateTimeImmutable();

        return Reserva::fromDatabase(
            id: 1,
            usuarioUuid: UsuarioUuid::generate(),
            localizador: '0708261234',
            estado: $estado,
            estadoVehiculo: EstadoVehiculo::PendienteEntrada,
            fechaReserva: $ahora,
            entradaPrevista: $ahora,
            salidaPrevista: $ahora->modify('+1 day'),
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
            createdAt: $ahora,
            updatedAt: $ahora,
        );
    }

    public function testNoRegistraElCobroCuandoRedsysDevuelveUnError(): void
    {
        $localizador = '0708261234';
        $reserva = $this->crearReserva();

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn($reserva);

        $reservaRepository
            ->expects(self::never())
            ->method('findByLocalizadorForUpdate');

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::once())
            ->method('consultar')
            ->with($localizador)
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                codigoError: 'SOAP_ERROR',
                mensajeError: 'Error de comunicación',
            ));

        $pagoRepository = $this->createMock(
            PagoRepositoryInterface::class,
        );

        $pagoRepository
            ->expects(self::never())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(
            TransactionManagerInterface::class,
        );

        $transactionManager
            ->expects(self::never())
            ->method('beginTransaction');

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $resultado = $useCase->execute($localizador);

        self::assertSame(
            EstadoVerificacionPago::Error,
            $resultado->verificacion->estado,
        );

        self::assertSame(
            EstadoRegistroPago::Error,
            $resultado->registro->estado,
        );
    }

    public function testNoConsultaRedsysCuandoLaReservaNoEstaPendiente(): void
    {
        $localizador = '0708261234';
        $reserva = $this->crearReserva(
            EstadoReserva::Pagada,
        );

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn($reserva);

        $reservaRepository
            ->expects(self::never())
            ->method('findByLocalizadorForUpdate');

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::never())
            ->method('consultar');

        $pagoRepository = $this->createMock(
            PagoRepositoryInterface::class,
        );

        $pagoRepository
            ->expects(self::never())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(
            TransactionManagerInterface::class,
        );

        $transactionManager
            ->expects(self::never())
            ->method('beginTransaction');

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $resultado = $useCase->execute($localizador);

        self::assertSame(
            EstadoVerificacionPago::ReservaNoPendiente,
            $resultado->verificacion->estado,
        );

        self::assertSame(
            EstadoRegistroPago::ReservaNoPendiente,
            $resultado->registro->estado,
        );
    }

    public function testPropagaLaExcepcionCuandoLaReservaNoExiste(): void
    {
        $localizador = '0708261234';

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn(null);

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::never())
            ->method('consultar');

        $pagoRepository = $this->createStub(
            PagoRepositoryInterface::class,
        );

        $transactionManager = $this->createStub(
            TransactionManagerInterface::class,
        );

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $this->expectException(
            \App\Domain\Reserva\Exception\ReservaNotFoundException::class,
        );

        $useCase->execute($localizador);
    }

    public function testNoRegistraElCobroSiLaReservaDejaDeEstarPendiente(): void
    {
        $localizador = '0708261234';
        $reservaPendiente = $this->crearReserva();
        $reservaPagada = $this->crearReserva(
            EstadoReserva::Pagada,
        );

        $reservaRepository = $this->createMock(
            ReservaRepositoryInterface::class,
        );

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizador')
            ->with($localizador)
            ->willReturn($reservaPendiente);

        $reservaRepository
            ->expects(self::once())
            ->method('findByLocalizadorForUpdate')
            ->with($localizador)
            ->willReturn($reservaPagada);

        $reservaRepository
            ->expects(self::never())
            ->method('actualizarEstado');

        $verificadorPago = $this->createMock(
            VerificadorPagoInterface::class,
        );

        $verificadorPago
            ->expects(self::once())
            ->method('consultar')
            ->with($localizador)
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Confirmado,
                codigoRespuesta: '0000',
                importeCentimos: 12100,
            ));

        $pagoRepository = $this->createMock(
            PagoRepositoryInterface::class,
        );

        $pagoRepository
            ->expects(self::never())
            ->method('registrarCobroConfirmado');

        $transactionManager = $this->createMock(
            TransactionManagerInterface::class,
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

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $verificadorPago,
            $pagoRepository,
            $transactionManager,
        );

        $resultado = $useCase->execute($localizador);

        self::assertSame(
            EstadoVerificacionPago::Confirmado,
            $resultado->verificacion->estado,
        );

        self::assertSame(
            EstadoRegistroPago::ReservaNoPendiente,
            $resultado->registro->estado,
        );
    }
}
