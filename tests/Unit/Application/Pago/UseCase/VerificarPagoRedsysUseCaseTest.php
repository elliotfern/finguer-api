<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Pago\UseCase;

use App\Application\Pago\Enums\EstadoVerificacionPago;
use App\Application\Pago\UseCase\VerificarPagoRedsysUseCase;
use App\Domain\Pago\Enums\EstadoConsultaPago;
use App\Domain\Pago\Service\VerificadorPagoInterface;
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

final class VerificarPagoRedsysUseCaseTest extends TestCase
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

    public function testDevuelveConfirmadoCuandoRedsysConfirmaElPago(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);

        $reservaRepo
            ->method('findByLocalizador')
            ->willReturnCallback(
                static function (string $localizador) use ($reserva): ?Reserva {
                    self::assertSame('0708261234', $localizador);

                    return $reserva;
                },
            );

        $verificador = $this->createMock(VerificadorPagoInterface::class);

        $verificador
            ->expects($this->once())
            ->method('consultar')
            ->willReturnCallback(
                static function (string $localizador): ResultadoConsultaPago {
                    self::assertSame('0708261234', $localizador);

                    return new ResultadoConsultaPago(
                        estado: EstadoConsultaPago::Confirmado,
                        codigoRespuesta: '0000',
                        importeCentimos: 12100,
                    );
                },
            );

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $resultado = $useCase->execute('0708261234');

        $this->assertSame(
            EstadoVerificacionPago::Confirmado,
            $resultado->estado,
        );
        $this->assertSame('0000', $resultado->consulta?->codigoRespuesta);
    }

    public function testDevuelveImporteNoCoincideCuandoRedsysConfirmaUnImporteDiferente(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);
        $reservaRepo
            ->method('findByLocalizador')
            ->willReturn($reserva);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->once())
            ->method('consultar')
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Confirmado,
                codigoRespuesta: '0000',
                importeCentimos: 12000,
            ));

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $resultado = $useCase->execute('0708261234');

        $this->assertSame(
            EstadoVerificacionPago::ImporteNoCoincide,
            $resultado->estado,
        );
    }

    public function testDevuelveErrorCuandoLaRespuestaConfirmadaNoContieneImporte(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);
        $reservaRepo
            ->method('findByLocalizador')
            ->willReturn($reserva);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->once())
            ->method('consultar')
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Confirmado,
                codigoRespuesta: '0000',
            ));

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $resultado = $useCase->execute('0708261234');

        $this->assertSame(
            EstadoVerificacionPago::Error,
            $resultado->estado,
        );
    }

    public function testDevuelveNoConfirmadoCuandoRedsysNoConfirmaElPago(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);
        $reservaRepo
            ->method('findByLocalizador')
            ->willReturn($reserva);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->once())
            ->method('consultar')
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::NoConfirmado,
                codigoRespuesta: '0184',
            ));

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $resultado = $useCase->execute('0708261234');

        $this->assertSame(
            EstadoVerificacionPago::NoConfirmado,
            $resultado->estado,
        );
        $this->assertSame('0184', $resultado->consulta?->codigoRespuesta);
    }

    public function testDevuelveErrorCuandoFallaLaConsultaARedsys(): void
    {
        $reserva = $this->makeReserva();

        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);
        $reservaRepo
            ->method('findByLocalizador')
            ->willReturn($reserva);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->once())
            ->method('consultar')
            ->willReturn(new ResultadoConsultaPago(
                estado: EstadoConsultaPago::Error,
                mensajeError: 'Error de comunicación.',
            ));

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $resultado = $useCase->execute('0708261234');

        $this->assertSame(
            EstadoVerificacionPago::Error,
            $resultado->estado,
        );
        $this->assertSame(
            'Error de comunicación.',
            $resultado->consulta?->mensajeError,
        );
    }

    public function testNoConsultaRedsysSiLaReservaNoEstaPendiente(): void
    {
        $reserva = $this->makeReserva(EstadoReserva::Pagada);

        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);
        $reservaRepo
            ->method('findByLocalizador')
            ->willReturn($reserva);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->never())
            ->method('consultar');

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $resultado = $useCase->execute('0708261234');

        $this->assertSame(
            EstadoVerificacionPago::ReservaNoPendiente,
            $resultado->estado,
        );
        $this->assertNull($resultado->consulta);
    }

    public function testLanzaExcepcionCuandoLaReservaNoExiste(): void
    {
        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);
        $reservaRepo
            ->method('findByLocalizador')
            ->willReturn(null);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->never())
            ->method('consultar');

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $this->expectException(ReservaNotFoundException::class);

        $useCase->execute('0708261234');
    }

    public function testLanzaExcepcionSiElLocalizadorEstaVacio(): void
    {
        $reservaRepo = $this->createStub(ReservaRepositoryInterface::class);

        $verificador = $this->createMock(VerificadorPagoInterface::class);
        $verificador
            ->expects($this->never())
            ->method('consultar');

        $useCase = new VerificarPagoRedsysUseCase(
            $reservaRepo,
            $verificador,
        );

        $this->expectException(\InvalidArgumentException::class);

        $useCase->execute('   ');
    }
}
