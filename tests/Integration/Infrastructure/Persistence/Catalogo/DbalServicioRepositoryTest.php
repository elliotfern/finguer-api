<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Catalogo;

use App\Domain\Catalogo\Entity\Servicio;
use App\Domain\Catalogo\Enums\TipoServicio;
use App\Domain\Catalogo\ValueObjects\CodigoServicio;
use App\Infrastructure\Persistence\Catalogo\DbalServicioRepository;
use Tests\Integration\IntegrationTestCase;

final class DbalServicioRepositoryTest extends IntegrationTestCase
{
    private DbalServicioRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new DbalServicioRepository($this->connection);
    }

    public function test_find_by_codigo_existente(): void
    {
        $servicio = $this->repository->findByCodigo(
            CodigoServicio::fromString('RESERVA_FINGUER'),
        );

        self::assertNotNull($servicio);
        self::assertInstanceOf(Servicio::class, $servicio);
        self::assertSame('RESERVA_FINGUER', $servicio->codigo()->value());
        self::assertSame(TipoServicio::Parking, $servicio->tipo());
    }

    public function test_find_by_codigo_inexistente(): void
    {
        $servicio = $this->repository->findByCodigo(
            CodigoServicio::fromString('CODIGO_INEXISTENTE'),
        );

        self::assertNull($servicio);
    }

    public function test_find_all_activos(): void
    {
        $servicios = $this->repository->findAllActivos();

        self::assertNotEmpty($servicios);

        foreach ($servicios as $servicio) {
            self::assertInstanceOf(Servicio::class, $servicio);
            self::assertTrue($servicio->activo());
        }
    }

    public function test_find_by_tipo_parking(): void
    {
        $servicios = $this->repository->findByTipo('parking');

        self::assertNotEmpty($servicios);

        foreach ($servicios as $servicio) {
            self::assertSame(TipoServicio::Parking, $servicio->tipo());
        }
    }

    public function test_precio_parking_calculado_correctamente(): void
    {
        $servicio = $this->repository->findByCodigo(
            CodigoServicio::fromString('RESERVA_FINGUER'),
        );

        self::assertNotNull($servicio);
        self::assertSame(100.0, $servicio->calcularPrecioParking(10));
        self::assertSame(125.0, $servicio->calcularPrecioParking(15));
    }
}
