<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Reserva;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\CanalReserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\EstadoVehiculo;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Reserva\Exception\EstadoConflictException;
use App\Domain\Reserva\ValueObjects\ReservaServicioLinea;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\DriverException;
use Tests\Integration\IntegrationTestCase;

final class DbalReservaRepositoryTest extends IntegrationTestCase
{
    private DbalReservaRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new DbalReservaRepository($this->connection);
    }

    private function crearUsuario(): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => 'test_'.bin2hex(random_bytes(8)).'@finguer-test.com',
        ]);

        return $uuid;
    }

    /**
     * @param list<ReservaServicioLinea> $lineas
     */
    private function crearReserva(
        string $localizador,
        array $lineas = [],
        TipoReserva $tipo = TipoReserva::FinguerClass,
    ): Reserva {
        return Reserva::crear(
            usuarioUuid: $this->crearUsuario(),
            localizador: $localizador,
            entradaPrevista: new \DateTimeImmutable('2026-08-07 10:00:00'),
            salidaPrevista: new \DateTimeImmutable('2026-08-11 10:00:00'),
            subtotalCalculado: 100.0,
            ivaCalculado: 21.0,
            totalCalculado: 121.0,
            vehiculo: 'Seat Ibiza',
            matricula: '1234ABC',
            personas: 2,
            tipo: $tipo,
            vuelo: 'IB1234',
            lineas: $lineas,
        );
    }

    public function testGuardarReservaAsignaIdYPersisteDatos(): void
    {
        $reserva = $this->crearReserva('0708261234');

        $guardada = $this->repository->save($reserva);

        self::assertNotNull($guardada->id());

        $row = $this->connection->fetchAssociative(
            'SELECT * FROM parking_reservas WHERE id = :id',
            ['id' => $guardada->id()],
        );

        self::assertIsArray($row);
        self::assertSame('0708261234', $row['localizador']);
        self::assertSame('pendiente', $row['estado']);
        self::assertSame('1', (string) $row['tipo']);
        self::assertSame('1', (string) $row['canal']);
    }

    public function testGuardarReservaPersisteLineasDeServicio(): void
    {
        $reserva = $this->crearReserva(
            '0708269999',
            [
                new ReservaServicioLinea(
                    servicioId: 1,
                    descripcion: 'Reserva Finguer',
                    cantidad: 1.0,
                    precioUnitario: 100.0,
                    impuestoPercent: 21.0,
                    totalBase: 100.0,
                    totalImpuesto: 21.0,
                    totalLinea: 121.0,
                ),
                new ReservaServicioLinea(
                    servicioId: 3,
                    descripcion: 'Limpieza exterior',
                    cantidad: 1.0,
                    precioUnitario: 12.4,
                    impuestoPercent: 21.0,
                    totalBase: 12.4,
                    totalImpuesto: 2.6,
                    totalLinea: 15.0,
                ),
            ],
        );

        $guardada = $this->repository->save($reserva);

        $rows = $this->connection->fetchAllAssociative(
            'SELECT * FROM parking_reservas_servicios
             WHERE reserva_id = :id ORDER BY id ASC',
            ['id' => $guardada->id()],
        );

        self::assertCount(2, $rows);
        self::assertSame('Reserva Finguer', $rows[0]['descripcion']);
        self::assertSame('Limpieza exterior', $rows[1]['descripcion']);
        self::assertEquals(15.0, $rows[1]['total_linea']);
    }

    public function testGuardarReservaRevierteSuTransaccionSiFallaUnaLinea(): void
    {
        $connection = DriverManager::getConnection($this->connection->getParams());

        try {
            $repository = new DbalReservaRepository($connection);

            $reserva = Reserva::crear(
                usuarioUuid: UsuarioUuid::generate(),
                localizador: '0708268888',
                entradaPrevista: new \DateTimeImmutable('2026-08-07 10:00:00'),
                salidaPrevista: new \DateTimeImmutable('2026-08-11 10:00:00'),
                subtotalCalculado: 100.0,
                ivaCalculado: 21.0,
                totalCalculado: 121.0,
                vehiculo: null,
                matricula: null,
                personas: null,
                tipo: TipoReserva::FinguerClass,
                vuelo: null,
                lineas: [
                    new ReservaServicioLinea(
                        servicioId: 99999,
                        descripcion: 'Servicio inválido',
                        cantidad: 1.0,
                        precioUnitario: 100.0,
                        impuestoPercent: 21.0,
                        totalBase: 100.0,
                        totalImpuesto: 21.0,
                        totalLinea: 121.0,
                    ),
                ],
            );

            try {
                $repository->save($reserva);
                self::fail('Se esperaba una excepción por servicio_id fuera de rango.');
            } catch (DriverException) {
                self::assertFalse($connection->isTransactionActive());
            }

            $count = $connection->fetchOne(
                'SELECT COUNT(*) FROM parking_reservas WHERE localizador = :localizador',
                ['localizador' => '0708268888'],
            );

            self::assertSame(0, (int) $count);
        } finally {
            $connection->close();
        }
    }

    public function testFindByIdRecuperaReservaYLineas(): void
    {
        $reserva = $this->crearReserva(
            '0708262222',
            [
                new ReservaServicioLinea(
                    servicioId: 1,
                    descripcion: 'Reserva Finguer',
                    cantidad: 1.0,
                    precioUnitario: 100.0,
                    impuestoPercent: 21.0,
                    totalBase: 100.0,
                    totalImpuesto: 21.0,
                    totalLinea: 121.0,
                ),
            ],
        );

        $guardada = $this->repository->save($reserva);

        $recuperada = $this->repository->findById($guardada->id());

        self::assertNotNull($recuperada);
        self::assertSame($guardada->id(), $recuperada->id());
        self::assertSame('0708262222', $recuperada->localizador());
        self::assertSame(100.0, $recuperada->subtotalCalculado());
        self::assertSame(121.0, $recuperada->totalCalculado());
        self::assertCount(1, $recuperada->lineas());
        self::assertSame('Reserva Finguer', $recuperada->lineas()[0]->descripcion);
    }

    public function testFindByIdInexistenteDevuelveNull(): void
    {
        self::assertNull($this->repository->findById(999999999));
    }

    public function testActualizarEstadoCambiaCorrectamente(): void
    {
        $guardada = $this->repository->save(
            $this->crearReserva('0708269876'),
        );

        $this->repository->actualizarEstado(
            $guardada->id(),
            EstadoReserva::Pendiente,
            EstadoReserva::Cancelada,
        );

        $recuperada = $this->repository->findById($guardada->id());

        self::assertNotNull($recuperada);
        self::assertSame(EstadoReserva::Cancelada, $recuperada->estado());
    }

    public function testActualizarEstadoLanzaConflictoSiElEstadoNoCoincide(): void
    {
        $guardada = $this->repository->save(
            $this->crearReserva('0708269877'),
        );

        $this->expectException(EstadoConflictException::class);

        $this->repository->actualizarEstado(
            $guardada->id(),
            EstadoReserva::Pagada,
            EstadoReserva::Cancelada,
        );
    }

    public function testActualizarEstadoVehiculoCambiaCorrectamente(): void
    {
        $guardada = $this->repository->save(
            $this->crearReserva('0708269878'),
        );

        $this->repository->actualizarEstadoVehiculo(
            $guardada->id(),
            EstadoVehiculo::PendienteEntrada,
            EstadoVehiculo::Dentro,
        );

        $this->repository->actualizarEstadoVehiculo(
            $guardada->id(),
            EstadoVehiculo::Dentro,
            EstadoVehiculo::Salido,
        );

        $recuperada = $this->repository->findById($guardada->id());

        self::assertNotNull($recuperada);
        self::assertSame(EstadoVehiculo::Salido, $recuperada->estadoVehiculo());
    }

    public function testActualizarEstadoVehiculoLanzaConflicto(): void
    {
        $guardada = $this->repository->save(
            $this->crearReserva('0708269879'),
        );

        $this->expectException(EstadoConflictException::class);

        $this->repository->actualizarEstadoVehiculo(
            $guardada->id(),
            EstadoVehiculo::Dentro,
            EstadoVehiculo::Salido,
        );
    }

    public function testFindByLocalizadorEncuentraLaReserva(): void
    {
        $guardada = $this->repository->save(
            $this->crearReserva('0708267777'),
        );

        $encontrada = $this->repository->findByLocalizador('0708267777');

        self::assertNotNull($encontrada);
        self::assertSame($guardada->id(), $encontrada->id());
    }

    public function testFindByLocalizadorInexistenteDevuelveNull(): void
    {
        self::assertNull(
            $this->repository->findByLocalizador('9999999999'),
        );
    }

    public function testActualizarDatosAnualPersisteCambios(): void
    {
        $reserva = Reserva::crearAnual(
            usuarioUuid: $this->crearUsuario(),
            localizador: '0708266666',
            entradaPrevista: new \DateTimeImmutable('2026-08-07 10:00:00'),
            salidaPrevista: null,
            vehiculo: 'Seat Ibiza',
            matricula: '1234ABC',
            vuelo: null,
            notas: null,
        );

        $guardada = $this->repository->save($reserva);

        $actualizada = $guardada->actualizarDatosAnual(
            entradaPrevista: new \DateTimeImmutable('2026-09-01 12:00:00'),
            salidaPrevista: null,
            vehiculo: 'BMW Serie 3',
            matricula: '9999XYZ',
            vuelo: 'IB5678',
            notas: 'Nota actualizada',
        );

        $this->repository->actualizarDatosAnual($actualizada);

        $recuperada = $this->repository->findById($guardada->id());

        self::assertNotNull($recuperada);
        self::assertSame('BMW Serie 3', $recuperada->vehiculo());
        self::assertSame('9999XYZ', $recuperada->matricula());
        self::assertSame('IB5678', $recuperada->vuelo());
        self::assertSame('Nota actualizada', $recuperada->notas());
        self::assertSame(
            '2026-09-01 12:00:00',
            $recuperada->entradaPrevista()->format('Y-m-d H:i:s'),
        );
    }

    public function testActualizarDatosGeneralesPersisteCambios(): void
    {
        $guardada = $this->repository->save(
            $this->crearReserva('0708265555'),
        );

        $actualizada = $guardada->actualizarDatosGenerales(
            tipo: TipoReserva::GoldClass,
            canal: CanalReserva::Web,
            entradaPrevista: new \DateTimeImmutable('2026-10-01 09:00:00'),
            salidaPrevista: new \DateTimeImmutable('2026-10-05 09:00:00'),
            vehiculo: 'BMW Serie 3',
            matricula: '9999XYZ',
            personas: 3,
            vuelo: 'IB9876',
            notas: 'Datos generales actualizados',
        );

        $this->repository->actualizarDatosGenerales($actualizada);

        $recuperada = $this->repository->findById($guardada->id());

        self::assertNotNull($recuperada);
        self::assertSame(TipoReserva::GoldClass, $recuperada->tipo());
        self::assertSame(CanalReserva::Web, $recuperada->canal());
        self::assertSame('BMW Serie 3', $recuperada->vehiculo());
        self::assertSame('9999XYZ', $recuperada->matricula());
        self::assertSame(3, $recuperada->personas());
        self::assertSame('IB9876', $recuperada->vuelo());
        self::assertSame(
            'Datos generales actualizados',
            $recuperada->notas(),
        );
    }
}
