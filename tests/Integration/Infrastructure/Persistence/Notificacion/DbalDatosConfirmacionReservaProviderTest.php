<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Notificacion;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Notificacion\DbalDatosConfirmacionReservaProvider;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use Tests\Integration\IntegrationTestCase;

final class DbalDatosConfirmacionReservaProviderTest extends IntegrationTestCase
{
    private DbalDatosConfirmacionReservaProvider $provider;

    private DbalReservaRepository $reservaRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->provider = new DbalDatosConfirmacionReservaProvider(
            $this->connection,
        );

        $this->reservaRepository = new DbalReservaRepository(
            $this->connection,
        );
    }

    public function testDevuelveNullCuandoLaReservaNoExiste(): void
    {
        self::assertNull($this->provider->obtener(999999999));
    }

    public function testObtieneLosDatosDeLaReservaYDelCliente(): void
    {
        $reserva = $this->crearReserva();

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame($reserva->id(), $datos->reservaId);
        self::assertSame($reserva->localizador(), $datos->localizador);
        self::assertSame('Cliente de pruebas', $datos->nombre);

        self::assertStringStartsWith(
            'cliente_',
            $datos->email->value(),
        );

        self::assertStringEndsWith(
            '@finguer-test.com',
            $datos->email->value(),
        );

        self::assertSame('2026-08-07 10:00:00', $datos->entrada->format('Y-m-d H:i:s'));
        self::assertSame('2026-08-11 10:00:00', $datos->salida->format('Y-m-d H:i:s'));
        self::assertSame('Finguer Class', $datos->tipo);
        self::assertSame('Sin servicio de limpieza', $datos->limpieza);
        self::assertSame(121.0, $datos->importe);
    }

    public function testIdentificaGoldFinguerClass(): void
    {
        $reserva = $this->crearReserva(tipo: 2);

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame('Gold Finguer Class', $datos->tipo);
    }

    public function testIdentificaReservaAnual(): void
    {
        $reserva = $this->crearReserva(tipo: 3);

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame('Reserva Anual', $datos->tipo);
    }

    public function testIdentificaServicioDeLimpiezaExterior(): void
    {
        $reserva = $this->crearReserva();
        $this->asociarServicio($reserva->id(), 'LIMPIEZA_EXT', 'Limpieza exterior');

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame(
            'Servicio de limpieza exterior',
            $datos->limpieza,
        );
    }

    public function testIdentificaServicioDeLimpiezaExteriorEInterior(): void
    {
        $reserva = $this->crearReserva();
        $this->asociarServicio($reserva->id(), 'LIMPIEZA_EXT_INT', 'Limpieza completa');

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame(
            'Servicio de lavado exterior + aspirado tapicería interior',
            $datos->limpieza,
        );
    }

    public function testIdentificaServicioDeLimpiezaPro(): void
    {
        $reserva = $this->crearReserva();
        $this->asociarServicio($reserva->id(), 'LIMPIEZA_PRO', 'Limpieza profesional');

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame('Limpieza PRO', $datos->limpieza);
    }

    public function testObtieneVariosServiciosDeLimpieza(): void
    {
        $reserva = $this->crearReserva();

        $this->asociarServicio($reserva->id(), 'LIMPIEZA_EXT', 'Limpieza exterior');
        $this->asociarServicio($reserva->id(), 'LIMPIEZA_PRO', 'Limpieza profesional');

        $datos = $this->provider->obtener($reserva->id());

        self::assertNotNull($datos);
        self::assertSame(
            'Servicio de limpieza exterior, Limpieza PRO',
            $datos->limpieza,
        );
    }

    private function crearReserva(int $tipo = 1): Reserva
    {
        $uuid = UsuarioUuid::generate();
        $email = sprintf(
            'cliente_%s@finguer-test.com',
            bin2hex(random_bytes(6)),
        );

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $email,
        ]);

        $this->connection->insert('usuarios_perfil', [
            'usuario_uuid' => $uuid->toBytes(),
            'nombre' => 'Cliente de pruebas',
        ]);

        $reserva = Reserva::crear(
            usuarioUuid: $uuid,
            localizador: sprintf('TEST%s', bin2hex(random_bytes(5))),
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

        $reserva = $this->reservaRepository->save($reserva);

        $this->connection->update(
            'parking_reservas',
            ['tipo' => (string) $tipo],
            ['id' => $reserva->id()],
        );

        return $reserva;
    }

    private function asociarServicio(
        int $reservaId,
        string $codigo,
        string $nombre,
    ): void {
        $this->connection->insert('parking_servicios_catalogo', [
            'codigo' => $codigo,
            'nombre' => $nombre,
        ]);

        $servicioId = (int) $this->connection->lastInsertId();

        $this->connection->insert('parking_reservas_servicios', [
            'reserva_id' => $reservaId,
            'servicio_id' => $servicioId,
            'precio_unitario' => 10.0,
            'impuesto_percent' => 21.0,
            'total_base' => 10.0,
            'total_impuesto' => 2.1,
            'total_linea' => 12.1,
        ]);
    }
}
