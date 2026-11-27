<?php

declare(strict_types=1);

use App\Application\Catalogo\UseCase\ObtenerServiciosActivos;
use App\Domain\Catalogo\Entity\Servicio;
use App\Domain\Catalogo\Repository\ServicioRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class ObtenerServiciosActivosTest extends TestCase
{
    public function testDevuelveTodosLosServiciosActivos(): void
    {
        $servicioParking = $this->crearServicio(
            1,
            'PARKING',
            'Parking',
        );

        $servicioExtra = $this->crearServicio(
            2,
            'LAVADO',
            'Lavado',
            'extra',
        );

        /** @var list<Servicio> $servicios */
        $servicios = [
            $servicioParking,
            $servicioExtra,
        ];

        $repository = $this->createMock(ServicioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findAllActivos')
            ->willReturn($servicios);

        $useCase = new ObtenerServiciosActivos($repository);

        $resultado = $useCase->execute();

        self::assertSame($servicios, $resultado);
        self::assertCount(2, $resultado);
    }

    public function testDevuelveListaVaciaCuandoNoHayServiciosActivos(): void
    {
        $repository = $this->createMock(ServicioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findAllActivos')
            ->willReturn([]);

        $useCase = new ObtenerServiciosActivos($repository);

        $resultado = $useCase->execute();

        self::assertSame([], $resultado);
    }

    private function crearServicio(
        int $id,
        string $codigo,
        string $nombre,
        string $tipo = 'parking',
    ): Servicio {
        return Servicio::fromDatabase([
            'id' => $id,
            'codigo' => $codigo,
            'nombre' => $nombre,
            'tipo' => $tipo,
            'modo_precio' => 'FIJO',
            'iva_percent' => 21,
            'activo' => true,
            'precio_base' => 10.0,
            'dias_incluidos' => 10,
            'min_con_iva' => 10.0,
            'extra_dia_con_iva' => 2.0,
            'seg_umbral_con_iva' => null,
            'seg_min_con_iva' => null,
            'seg_factor' => null,
        ]);
    }
}
