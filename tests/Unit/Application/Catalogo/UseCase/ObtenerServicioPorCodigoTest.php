<?php

declare(strict_types=1);

use App\Application\Catalogo\UseCase\ObtenerServicioPorCodigo;
use App\Domain\Catalogo\Entity\Servicio;
use App\Domain\Catalogo\Repository\ServicioRepositoryInterface;
use App\Domain\Catalogo\ValueObjects\CodigoServicio;
use PHPUnit\Framework\TestCase;

final class ObtenerServicioPorCodigoTest extends TestCase
{
    public function testDevuelveServicioCuandoExiste(): void
    {
        $servicio = $this->crearServicio();

        $repository = $this->createMock(ServicioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findByCodigo')
            ->with(self::callback(
                static fn (CodigoServicio $codigo): bool => 'PARKING' === $codigo->value(),
            ))
            ->willReturn($servicio);

        $useCase = new ObtenerServicioPorCodigo($repository);

        $resultado = $useCase->execute('parking');

        self::assertSame($servicio, $resultado);
    }

    public function testDevuelveNullCuandoNoExiste(): void
    {
        $repository = $this->createMock(ServicioRepositoryInterface::class);

        $repository
            ->expects(self::once())
            ->method('findByCodigo')
            ->with(self::callback(
                static fn (CodigoServicio $codigo): bool => 'INEXISTENTE' === $codigo->value(),
            ))
            ->willReturn(null);

        $useCase = new ObtenerServicioPorCodigo($repository);

        $resultado = $useCase->execute('INEXISTENTE');

        self::assertNull($resultado);
    }

    private function crearServicio(): Servicio
    {
        return Servicio::fromDatabase([
            'id' => 1,
            'codigo' => 'PARKING',
            'nombre' => 'Parking',
            'tipo' => 'parking',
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
