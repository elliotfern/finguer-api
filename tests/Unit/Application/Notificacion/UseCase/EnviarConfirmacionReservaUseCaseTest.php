<?php

declare(strict_types=1);

namespace App\Tests\Unit\Application\Notificacion\UseCase;

use App\Application\Notificacion\DTO\DatosConfirmacionReserva;
use App\Application\Notificacion\Provider\DatosConfirmacionReservaProviderInterface;
use App\Application\Notificacion\UseCase\EnviarConfirmacionReservaUseCase;
use App\Application\Shared\Email\EmailSenderInterface;
use App\Domain\Notificacion\Entity\Notificacion;
use App\Domain\Notificacion\Enums\EstadoNotificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;
use App\Domain\Notificacion\Repository\NotificacionRepositoryInterface;
use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Reserva\Repository\ReservaRepositoryInterface;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use DateTimeImmutable;
use PHPUnit\Framework\TestCase;
use RuntimeException;

final class EnviarConfirmacionReservaUseCaseTest extends TestCase
{
    private const int RESERVA_ID = 123;

    public function testRechazaUnIdentificadorNoPositivo(): void
    {
        $useCase = $this->crearUseCase(
            $this->createStub(ReservaRepositoryInterface::class),
            $this->createStub(DatosConfirmacionReservaProviderInterface::class),
            $this->createStub(NotificacionRepositoryInterface::class),
            $this->createStub(EmailSenderInterface::class),
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'El identificador de la reserva debe ser positivo.',
        );

        $useCase->execute(0);
    }

    public function testRechazaUnaReservaInexistente(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn(null);

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $this->createStub(DatosConfirmacionReservaProviderInterface::class),
            $this->createStub(NotificacionRepositoryInterface::class),
            $this->createStub(EmailSenderInterface::class),
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            sprintf('No existe la reserva con ID %d.', self::RESERVA_ID),
        );

        $useCase->execute(self::RESERVA_ID);
    }

    public function testRechazaUnaReservaQueNoEstaPagada(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn($this->crearReserva(EstadoReserva::Pendiente));

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $this->createStub(DatosConfirmacionReservaProviderInterface::class),
            $this->createStub(NotificacionRepositoryInterface::class),
            $this->createStub(EmailSenderInterface::class),
        );

        $this->expectException(\LogicException::class);
        $this->expectExceptionMessage(
            'Solo se pueden enviar confirmaciones de reservas pagadas.',
        );

        $useCase->execute(self::RESERVA_ID);
    }

    public function testOmiteElEnvioSiYaExisteUnaConfirmacionEnviada(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);
        $notificacionRepository = $this->createMock(NotificacionRepositoryInterface::class);

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn($this->crearReserva(EstadoReserva::Pagada));

        $notificacionRepository
            ->expects(self::once())
            ->method('existeEnviada')
            ->with(
                self::RESERVA_ID,
                TipoNotificacion::ConfirmacionReserva,
            )
            ->willReturn(true);

        $notificacionRepository
            ->expects(self::never())
            ->method('registrar');

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $this->createStub(DatosConfirmacionReservaProviderInterface::class),
            $notificacionRepository,
            $this->createStub(EmailSenderInterface::class),
        );

        $resultado = $useCase->execute(self::RESERVA_ID);

        self::assertFalse($resultado->enviado);
        self::assertTrue($resultado->omitido);
        self::assertNull($resultado->error);
    }

    public function testRegistraErrorSiNoPuedeObtenerLosDatosDeLaReserva(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);
        $datosProvider = $this->createMock(DatosConfirmacionReservaProviderInterface::class);
        $notificacionRepository = $this->createMock(NotificacionRepositoryInterface::class);

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn($this->crearReserva(EstadoReserva::Pagada));

        $notificacionRepository
            ->expects(self::once())
            ->method('existeEnviada')
            ->with(
                self::RESERVA_ID,
                TipoNotificacion::ConfirmacionReserva,
            )
            ->willReturn(false);

        $datosProvider
            ->expects(self::once())
            ->method('obtener')
            ->with(self::RESERVA_ID)
            ->willReturn(null);

        $notificacionRepository
            ->expects(self::once())
            ->method('registrar')
            ->with(self::callback(
                static fn (Notificacion $notificacion): bool =>
                    $notificacion->reservaId === self::RESERVA_ID
                    && $notificacion->estado === EstadoNotificacion::Error,
            ));

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $datosProvider,
            $notificacionRepository,
            $this->createStub(EmailSenderInterface::class),
        );

        $resultado = $useCase->execute(self::RESERVA_ID);

        self::assertFalse($resultado->enviado);
        self::assertFalse($resultado->omitido);
        self::assertNotNull($resultado->error);
        self::assertSame(
            'No se han podido obtener los datos necesarios para confirmar la reserva.',
            $resultado->error,
        );
    }

    public function testEnviaLaConfirmacionYRegistraLaNotificacion(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);
        $datosProvider = $this->createMock(DatosConfirmacionReservaProviderInterface::class);
        $notificacionRepository = $this->createMock(NotificacionRepositoryInterface::class);
        $emailSender = $this->createMock(EmailSenderInterface::class);

        $datos = $this->crearDatosConfirmacion();

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn($this->crearReserva(EstadoReserva::Pagada));

        $notificacionRepository
            ->expects(self::once())
            ->method('existeEnviada')
            ->with(
                self::RESERVA_ID,
                TipoNotificacion::ConfirmacionReserva,
            )
            ->willReturn(false);

        $datosProvider
            ->expects(self::once())
            ->method('obtener')
            ->with(self::RESERVA_ID)
            ->willReturn($datos);

        $emailSender
            ->expects(self::once())
            ->method('send');

        $notificacionRepository
            ->expects(self::once())
            ->method('registrar')
            ->with(self::callback(
                static fn (Notificacion $notificacion): bool =>
                    $notificacion->reservaId === self::RESERVA_ID
                    && $notificacion->tipo === TipoNotificacion::ConfirmacionReserva
                    && $notificacion->estado === EstadoNotificacion::Enviada
                    && $notificacion->email?->equals($datos->email) === true,
            ));

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $datosProvider,
            $notificacionRepository,
            $emailSender,
        );

        $resultado = $useCase->execute(self::RESERVA_ID);

        self::assertTrue($resultado->enviado);
        self::assertFalse($resultado->omitido);
        self::assertNull($resultado->error);
    }

    public function testRegistraErrorSiFallaElEnvioDelCorreo(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);
        $datosProvider = $this->createMock(DatosConfirmacionReservaProviderInterface::class);
        $notificacionRepository = $this->createMock(NotificacionRepositoryInterface::class);
        $emailSender = $this->createMock(EmailSenderInterface::class);

        $datos = $this->crearDatosConfirmacion();

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn($this->crearReserva(EstadoReserva::Pagada));

        $notificacionRepository
            ->expects(self::once())
            ->method('existeEnviada')
            ->with(
                self::RESERVA_ID,
                TipoNotificacion::ConfirmacionReserva,
            )
            ->willReturn(false);

        $datosProvider
            ->expects(self::once())
            ->method('obtener')
            ->with(self::RESERVA_ID)
            ->willReturn($datos);

        $emailSender
            ->expects(self::once())
            ->method('send')
            ->willThrowException(new RuntimeException('Error SMTP de prueba.'));

        $notificacionRepository
            ->expects(self::once())
            ->method('registrar')
            ->with(self::callback(
                static fn (Notificacion $notificacion): bool =>
                    $notificacion->reservaId === self::RESERVA_ID
                    && $notificacion->estado === EstadoNotificacion::Error
                    && $notificacion->errorText === 'Error SMTP de prueba.',
            ));

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $datosProvider,
            $notificacionRepository,
            $emailSender,
        );

        $resultado = $useCase->execute(self::RESERVA_ID);

        self::assertFalse($resultado->enviado);
        self::assertFalse($resultado->omitido);
        self::assertSame('Error SMTP de prueba.', $resultado->error);
    }

    public function testPermiteForzarElReenvioDeLaConfirmacion(): void
    {
        $reservaRepository = $this->createMock(ReservaRepositoryInterface::class);
        $datosProvider = $this->createMock(DatosConfirmacionReservaProviderInterface::class);
        $notificacionRepository = $this->createMock(NotificacionRepositoryInterface::class);
        $emailSender = $this->createMock(EmailSenderInterface::class);

        $datos = $this->crearDatosConfirmacion();

        $reservaRepository
            ->expects(self::once())
            ->method('findById')
            ->with(self::RESERVA_ID)
            ->willReturn($this->crearReserva(EstadoReserva::Pagada));

        $notificacionRepository
            ->expects(self::never())
            ->method('existeEnviada');

        $datosProvider
            ->expects(self::once())
            ->method('obtener')
            ->with(self::RESERVA_ID)
            ->willReturn($datos);

        $emailSender
            ->expects(self::once())
            ->method('send');

        $notificacionRepository
            ->expects(self::once())
            ->method('registrar')
            ->with(self::callback(
                static fn (Notificacion $notificacion): bool =>
                    $notificacion->reservaId === self::RESERVA_ID
                    && $notificacion->estado === EstadoNotificacion::Enviada,
            ));

        $useCase = $this->crearUseCase(
            $reservaRepository,
            $datosProvider,
            $notificacionRepository,
            $emailSender,
        );

        $resultado = $useCase->execute(self::RESERVA_ID, true);

        self::assertTrue($resultado->enviado);
        self::assertFalse($resultado->omitido);
        self::assertNull($resultado->error);
    }

    private function crearUseCase(
        ReservaRepositoryInterface $reservaRepository,
        DatosConfirmacionReservaProviderInterface $datosProvider,
        NotificacionRepositoryInterface $notificacionRepository,
        EmailSenderInterface $emailSender,
    ): EnviarConfirmacionReservaUseCase {
        return new EnviarConfirmacionReservaUseCase(
            $reservaRepository,
            $datosProvider,
            $notificacionRepository,
            $emailSender,
        );
    }

    private function crearReserva(EstadoReserva $estado): Reserva
    {
        $reserva = Reserva::crear(
            usuarioUuid: UsuarioUuid::generate(),
            localizador: 'LOC-TEST-123',
            entradaPrevista: new DateTimeImmutable('2026-12-10 10:00:00'),
            salidaPrevista: new DateTimeImmutable('2026-12-12 10:00:00'),
            subtotalCalculado: 100.0,
            ivaCalculado: 21.0,
            totalCalculado: 121.0,
            vehiculo: 'Seat Ibiza',
            matricula: '1234ABC',
            personas: 2,
            tipo: TipoReserva::FinguerClass,
            vuelo: 'IB1234',
            lineas: [],
        );

        return $reserva
            ->forzarEstado($estado)
            ->conId(self::RESERVA_ID);
    }

    private function crearDatosConfirmacion(): DatosConfirmacionReserva
    {
        return new DatosConfirmacionReserva(
            reservaId: self::RESERVA_ID,
            estado: EstadoReserva::Pagada,
            localizador: 'LOC-TEST-123',
            email: Email::fromString('cliente@finguer-test.com'),
            nombre: 'Cliente de pruebas',
            entrada: new DateTimeImmutable('2026-12-10 10:00:00'),
            salida: new DateTimeImmutable('2026-12-12 10:00:00'),
            tipo: 'Finguer Class',
            limpieza: 'Sin servicio de limpieza',
            importe: 121.0,
        );
    }
}
