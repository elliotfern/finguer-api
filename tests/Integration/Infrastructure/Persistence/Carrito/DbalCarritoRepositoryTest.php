<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Carrito;

use App\Domain\Carrito\Entity\Carrito;
use App\Domain\Carrito\ValueObjects\SeleccionReserva;
use App\Domain\Catalogo\Rules\ReglasReserva;
use App\Domain\Catalogo\ValueObjects\LineaPrecio;
use App\Infrastructure\Persistence\Carrito\DbalCarritoRepository;
use Tests\Integration\IntegrationTestCase;

final class DbalCarritoRepositoryTest extends IntegrationTestCase
{
    private DbalCarritoRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new DbalCarritoRepository($this->connection);
    }

    protected function tearDown(): void
    {
        if (isset($this->connection)) {
            $this->connection->executeStatement(
                "DELETE FROM carro_compra WHERE session LIKE 'test_session_%'",
            );
        }

        parent::tearDown();
    }

    private function makeSeleccion(): SeleccionReserva
    {
        $timezone = new \DateTimeZone(ReglasReserva::TIMEZONE);

        return new SeleccionReserva(
            tipoReserva: 'RESERVA_FINGUER',
            limpiezaCodigo: '0',
            seguroCancelacion: false,
            fechaEntrada: new \DateTimeImmutable('2026-08-01 10:00:00', $timezone),
            fechaSalida: new \DateTimeImmutable('2026-08-05 10:00:00', $timezone),
        );
    }

    /**
     * @return list<LineaPrecio>
     */
    private function makeLineas(): array
    {
        return [
            new LineaPrecio(
                'RESERVA_FINGUER',
                'Reserva Finguer',
                1.0,
                21.0,
                100.0,
                21.0,
                121.0,
            ),
        ];
    }

    public function test_guardar_y_recuperar_carrito_por_session(): void
    {
        $session = 'test_session_' . uniqid();

        $carrito = Carrito::crear(
            $session,
            $this->makeSeleccion(),
            4,
            $this->makeLineas(),
        );

        $this->repository->save($carrito);

        $recuperado = $this->repository->findBySession($session);

        self::assertNotNull($recuperado);
        self::assertSame($session, $recuperado->session());
        self::assertSame(4, $recuperado->diasReserva());
        self::assertSame(100.0, $recuperado->subtotalSinIva());
        self::assertSame(21.0, $recuperado->ivaTotal());
        self::assertSame(121.0, $recuperado->totalConIva());
        self::assertSame($carrito->hash(), $recuperado->hash());
    }

    public function test_recupera_seleccion_correctamente(): void
    {
        $session = 'test_session_' . uniqid();

        $carrito = Carrito::crear(
            $session,
            $this->makeSeleccion(),
            4,
            $this->makeLineas(),
        );

        $this->repository->save($carrito);

        $recuperado = $this->repository->findBySession($session);

        self::assertNotNull($recuperado);
        self::assertSame(
            'RESERVA_FINGUER',
            $recuperado->seleccion()->tipoReserva,
        );
        self::assertFalse($recuperado->seleccion()->tieneLimpieza());
        self::assertSame(
            '2026-08-01 10:00:00',
            $recuperado->seleccion()->fechaEntrada->format('Y-m-d H:i:s'),
        );
    }

    public function test_recupera_lineas_correctamente(): void
    {
        $session = 'test_session_' . uniqid();

        $carrito = Carrito::crear(
            $session,
            $this->makeSeleccion(),
            4,
            $this->makeLineas(),
        );

        $this->repository->save($carrito);

        $recuperado = $this->repository->findBySession($session);

        self::assertNotNull($recuperado);
        self::assertCount(1, $recuperado->lineas());
        self::assertSame('RESERVA_FINGUER', $recuperado->lineas()[0]->codigo);
        self::assertSame(121.0, $recuperado->lineas()[0]->total);
    }

    public function test_guardar_dos_veces_actualiza_la_misma_session(): void
    {
        $session = 'test_session_' . uniqid();

        $carritoInicial = Carrito::crear(
            $session,
            $this->makeSeleccion(),
            4,
            $this->makeLineas(),
        );

        $this->repository->save($carritoInicial);

        $lineasNuevas = [
            new LineaPrecio(
                'RESERVA_FINGUER_GOLD',
                'Reserva Gold',
                1.0,
                21.0,
                140.0,
                29.4,
                169.4,
            ),
        ];

        $carritoActualizado = Carrito::crear(
            $session,
            $this->makeSeleccion(),
            4,
            $lineasNuevas,
        );

        $this->repository->save($carritoActualizado);

        $recuperado = $this->repository->findBySession($session);

        self::assertNotNull($recuperado);
        self::assertSame(169.4, $recuperado->totalConIva());
        self::assertCount(1, $recuperado->lineas());
        self::assertSame(
            'RESERVA_FINGUER_GOLD',
            $recuperado->lineas()[0]->codigo,
        );
    }

    public function test_buscar_session_inexistente_devuelve_null(): void
    {
        $resultado = $this->repository->findBySession(
            'sesion-que-no-existe-' . uniqid(),
        );

        self::assertNull($resultado);
    }
}
