<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Pago;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Pago\DbalPagoRepository;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use Doctrine\DBAL\DriverManager;
use Tests\Integration\IntegrationTestCase;

final class DbalPagoRepositoryTest extends IntegrationTestCase
{
    private DbalPagoRepository $repository;

    private DbalReservaRepository $reservaRepository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new DbalPagoRepository($this->connection);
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

    public function testRegistrarCobroConfirmadoInsertaPago(): void
    {
        $reserva = $this->crearReserva('0708261234');

        $this->repository->registrarCobroConfirmado(
            $reserva->id(),
            $reserva->localizador(),
            121.0,
        );

        $pago = $this->connection->fetchAssociative(
            'SELECT * FROM pagos WHERE reserva_id = :reserva_id',
            ['reserva_id' => $reserva->id()],
        );

        self::assertIsArray($pago);
        self::assertSame('121.00', $pago['importe']);
        self::assertSame('confirmado', $pago['estado']);
        self::assertSame('tarjeta', $pago['metodo']);
        self::assertSame('REDSYS', $pago['pasarela']);
        self::assertSame('0708261234', $pago['pedido_pasarela']);
        self::assertNull($pago['factura_id']);
    }

    public function testRegistrarCobroConfirmadoActualizaPagoExistente(): void
    {
        $reserva = $this->crearReserva('0708261235');

        $this->connection->insert('pagos', [
            'reserva_id' => $reserva->id(),
            'factura_id' => null,
            'fecha' => '2026-08-07 10:00:00',
            'metodo' => 'tarjeta',
            'importe' => '100.00',
            'estado' => 'pendiente',
            'pasarela' => 'REDSYS',
            'pedido_pasarela' => '0708261235',
        ]);

        $idOriginal = (int) $this->connection->fetchOne(
            'SELECT id FROM pagos WHERE reserva_id = :reserva_id',
            ['reserva_id' => $reserva->id()],
        );

        $this->repository->registrarCobroConfirmado(
            $reserva->id(),
            $reserva->localizador(),
            121.0,
        );

        $pago = $this->connection->fetchAssociative(
            'SELECT * FROM pagos WHERE reserva_id = :reserva_id',
            ['reserva_id' => $reserva->id()],
        );

        self::assertIsArray($pago);
        self::assertSame($idOriginal, (int) $pago['id']);
        self::assertSame('121.00', $pago['importe']);
        self::assertSame('confirmado', $pago['estado']);
    }

    public function testRegistrarCobroConfirmadoConservaFacturaExistente(): void
    {
        $reserva = $this->crearReserva('0708261236');

        $this->connection->insert('pagos', [
            'reserva_id' => $reserva->id(),
            'factura_id' => 987654,
            'fecha' => '2026-08-07 10:00:00',
            'metodo' => 'tarjeta',
            'importe' => '100.00',
            'estado' => 'pendiente',
            'pasarela' => 'REDSYS',
            'pedido_pasarela' => '0708261236',
        ]);

        $this->repository->registrarCobroConfirmado(
            $reserva->id(),
            $reserva->localizador(),
            121.0,
        );

        $pago = $this->connection->fetchAssociative(
            'SELECT * FROM pagos WHERE reserva_id = :reserva_id',
            ['reserva_id' => $reserva->id()],
        );

        self::assertIsArray($pago);
        self::assertSame('987654', (string) $pago['factura_id']);
        self::assertSame('121.00', $pago['importe']);
        self::assertSame('confirmado', $pago['estado']);
    }

    public function testRegistrarCobroConfirmadoRequiereTransaccion(): void
    {
        $connection = DriverManager::getConnection(
            $this->connection->getParams(),
        );

        try {
            $repository = new DbalPagoRepository($connection);

            $this->expectException(\LogicException::class);

            $repository->registrarCobroConfirmado(
                1,
                '0708261237',
                121.0,
            );
        } finally {
            $connection->close();
        }
    }

    public function testFindByLocalizadorForUpdateEncuentraReserva(): void
    {
        $guardada = $this->crearReserva('0708261238');

        $encontrada = $this->reservaRepository->findByLocalizadorForUpdate(
            '0708261238',
        );

        self::assertNotNull($encontrada);
        self::assertSame($guardada->id(), $encontrada->id());
        self::assertSame(EstadoReserva::Pendiente, $encontrada->estado());
    }

    public function testFindByLocalizadorForUpdateDevuelveNullSiNoExiste(): void
    {
        self::assertNull(
            $this->reservaRepository->findByLocalizadorForUpdate('9999999998'),
        );
    }

    public function testFindByLocalizadorForUpdateRequiereTransaccion(): void
    {
        $connection = DriverManager::getConnection(
            $this->connection->getParams(),
        );

        try {
            $repository = new DbalReservaRepository($connection);

            $this->expectException(\LogicException::class);

            $repository->findByLocalizadorForUpdate('0708261239');
        } finally {
            $connection->close();
        }
    }
}
