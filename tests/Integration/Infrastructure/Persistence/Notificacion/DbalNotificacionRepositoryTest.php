<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Notificacion;

use App\Domain\Notificacion\Entity\Notificacion;
use App\Domain\Notificacion\Enums\EstadoNotificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;
use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Notificacion\DbalNotificacionRepository;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use Tests\Integration\IntegrationTestCase;

final class DbalNotificacionRepositoryTest extends IntegrationTestCase
{
    private DbalNotificacionRepository $repository;

    private DbalReservaRepository $reservaRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new DbalNotificacionRepository($this->connection);
        $this->reservaRepository = new DbalReservaRepository($this->connection);
    }

    private function crearReserva(string $localizador): Reserva
    {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => 'test_'.bin2hex(random_bytes(8)).'@finguer-test.com',
        ]);

        $reserva = Reserva::crear(
            usuarioUuid: $uuid,
            localizador: $localizador,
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
            lineas: [],
        );

        return $this->reservaRepository->save($reserva);
    }

    public function testRegistrarNotificacionEnviada(): void
    {
        $reserva = $this->crearReserva('0708261240');
        $fecha = new \DateTimeImmutable('2026-08-07 11:00:00');

        $notificacion = new Notificacion(
            id: null,
            reservaId: $reserva->id(),
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Enviada,
            email: Email::fromString('cliente@example.com'),
            payload: [
                'localizador' => $reserva->localizador(),
                'nombre' => 'Cliente de prueba',
            ],
            errorText: null,
            createdAt: $fecha,
        );

        $this->repository->registrar($notificacion);

        $registro = $this->connection->fetchAssociative(
            <<<'SQL'
                SELECT *
                FROM reservas_notificaciones
                WHERE reserva_id = :reserva_id
                LIMIT 1
                SQL,
            ['reserva_id' => $reserva->id()],
        );

        self::assertIsArray($registro);
        self::assertSame(
            'confirmacion_reserva',
            $registro['tipo'],
        );
        self::assertSame('enviada', $registro['estado']);
        self::assertSame('cliente@example.com', $registro['email']);
        self::assertNull($registro['error_text']);
        self::assertSame(
            $fecha->format('Y-m-d H:i:s'),
            $registro['created_at'],
        );
    }

    public function testRegistrarNotificacionConError(): void
    {
        $reserva = $this->crearReserva('0708261241');

        $notificacion = new Notificacion(
            id: null,
            reservaId: $reserva->id(),
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Error,
            email: Email::fromString('cliente@example.com'),
            payload: ['localizador' => $reserva->localizador()],
            errorText: 'Error al conectar con el servidor SMTP.',
            createdAt: new \DateTimeImmutable('2026-08-07 11:00:00'),
        );

        $this->repository->registrar($notificacion);

        $registro = $this->connection->fetchAssociative(
            <<<'SQL'
                SELECT estado, error_text
                FROM reservas_notificaciones
                WHERE reserva_id = :reserva_id
                LIMIT 1
                SQL,
            ['reserva_id' => $reserva->id()],
        );

        self::assertIsArray($registro);
        self::assertSame('error', $registro['estado']);
        self::assertSame(
            'Error al conectar con el servidor SMTP.',
            $registro['error_text'],
        );
    }

    public function testExisteEnviadaDevuelveTrueCuandoHayUnaNotificacionEnviada(): void
    {
        $reserva = $this->crearReserva('0708261242');

        $this->repository->registrar(new Notificacion(
            id: null,
            reservaId: $reserva->id(),
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Enviada,
            email: Email::fromString('cliente@example.com'),
            payload: [],
            errorText: null,
            createdAt: new \DateTimeImmutable(),
        ));

        self::assertTrue(
            $this->repository->existeEnviada(
                $reserva->id(),
                TipoNotificacion::ConfirmacionReserva,
            ),
        );
    }

    public function testExisteEnviadaDevuelveFalseCuandoNoHayNotificaciones(): void
    {
        $reserva = $this->crearReserva('0708261243');

        self::assertFalse(
            $this->repository->existeEnviada(
                $reserva->id(),
                TipoNotificacion::ConfirmacionReserva,
            ),
        );
    }

    public function testNotificacionConErrorNoSeConsideraEnviada(): void
    {
        $reserva = $this->crearReserva('0708261244');

        $this->repository->registrar(new Notificacion(
            id: null,
            reservaId: $reserva->id(),
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Error,
            email: Email::fromString('cliente@example.com'),
            payload: [],
            errorText: 'Error SMTP.',
            createdAt: new \DateTimeImmutable(),
        ));

        self::assertFalse(
            $this->repository->existeEnviada(
                $reserva->id(),
                TipoNotificacion::ConfirmacionReserva,
            ),
        );
    }

    public function testConservaElJsonYElDestinatario(): void
    {
        $reserva = $this->crearReserva('0708261245');

        $payload = [
            'localizador' => $reserva->localizador(),
            'nombre' => 'Cliente de prueba',
            'servicios' => [
                'LIMPIEZA_EXT',
                'LIMPIEZA_PRO',
            ],
        ];

        $this->repository->registrar(new Notificacion(
            id: null,
            reservaId: $reserva->id(),
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Enviada,
            email: Email::fromString('cliente@example.com'),
            payload: $payload,
            errorText: null,
            createdAt: new \DateTimeImmutable(),
        ));

        $registro = $this->connection->fetchAssociative(
            <<<'SQL'
                SELECT email, payload_json
                FROM reservas_notificaciones
                WHERE reserva_id = :reserva_id
                LIMIT 1
                SQL,
            ['reserva_id' => $reserva->id()],
        );

        self::assertIsArray($registro);
        self::assertSame('cliente@example.com', $registro['email']);

        $payloadGuardado = json_decode(
            $registro['payload_json'],
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertSame($payload, $payloadGuardado);
    }
}
