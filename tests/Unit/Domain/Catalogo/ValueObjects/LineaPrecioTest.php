<?php

declare(strict_types=1);

namespace Tests\Unit\Domain\Catalogo\ValueObjects;

use App\Domain\Catalogo\ValueObjects\LineaPrecio;
use PHPUnit\Framework\TestCase;

final class LineaPrecioTest extends TestCase
{
    public function testCreaLineaConValoresDados(): void
    {
        $linea = new LineaPrecio(
            codigo: 'RESERVA_FINGUER',
            descripcion: 'Parking Finguer Class',
            cantidad: 1.0,
            ivaPercent: 21.0,
            base: 100.0,
            iva: 21.0,
            total: 121.0,
        );

        $this->assertSame('RESERVA_FINGUER', $linea->codigo);
        $this->assertSame('Parking Finguer Class', $linea->descripcion);
        $this->assertSame(100.0, $linea->base);
        $this->assertSame(21.0, $linea->iva);
        $this->assertSame(121.0, $linea->total);
    }

    public function testConBaseRecalculaIvaYTotal(): void
    {
        $linea = new LineaPrecio(
            codigo: 'RESERVA_FINGUER',
            descripcion: 'Parking Finguer Class',
            cantidad: 1.0,
            ivaPercent: 21.0,
            base: 100.0,
            iva: 21.0,
            total: 121.0,
        );

        $ajustada = $linea->conBase(99.99);

        $this->assertSame(99.99, $ajustada->base);
        $this->assertSame(21.0, $ajustada->iva);
        $this->assertSame(120.99, $ajustada->total);
    }

    public function testConBaseNoMutaLaLineaOriginal(): void
    {
        $linea = new LineaPrecio(
            codigo: 'RESERVA_FINGUER',
            descripcion: 'Parking Finguer Class',
            cantidad: 1.0,
            ivaPercent: 21.0,
            base: 100.0,
            iva: 21.0,
            total: 121.0,
        );

        $linea->conBase(50.0);

        // El objeto original no cambia (inmutabilidad)
        $this->assertSame(100.0, $linea->base);
        $this->assertSame(121.0, $linea->total);
    }

    public function testConBaseRedondeaADosDecimales(): void
    {
        $linea = new LineaPrecio(
            codigo: 'SEGURO_CANCELACION',
            descripcion: 'Seguro de cancelación',
            cantidad: 1.0,
            ivaPercent: 21.0,
            base: 30.0,
            iva: 6.3,
            total: 36.3,
        );

        $ajustada = $linea->conBase(33.333333);

        $this->assertSame(33.33, $ajustada->base);
    }

    public function testDesdeTotalConIvaCalculaBaseYIvaCorrectamente(): void
    {
        $linea = LineaPrecio::desdeTotalConIva(
            codigo: 'RESERVA_FINGUER',
            descripcion: 'Parking Finguer Class',
            cantidad: 1.0,
            totalConIva: 121.0,
            ivaPercent: 21.0,
        );

        $this->assertSame(100.0, $linea->base);
        $this->assertSame(21.0, $linea->iva);
        $this->assertSame(121.0, $linea->total);
    }

    public function testDesdeTotalConIvaConSeguroCancelacion(): void
    {
        // Caso real del legacy: seguro de 30€ "con IVA" ya fijado
        $linea = LineaPrecio::desdeTotalConIva(
            codigo: 'SEGURO_CANCELACION',
            descripcion: 'Seguro de cancelación',
            cantidad: 1.0,
            totalConIva: 30.0,
            ivaPercent: 21.0,
        );

        $this->assertEqualsWithDelta(24.79, $linea->base, 0.01);
        $this->assertSame(30.0, $linea->total);
    }

    public function testDesdeBaseSinIvaCalculaIvaYTotalCorrectamente(): void
    {
        $linea = LineaPrecio::desdeBaseSinIva(
            codigo: 'LIMPIEZA_BASICA',
            descripcion: 'Limpieza básica',
            cantidad: 1.0,
            baseSinIva: 20.0,
            ivaPercent: 21.0,
        );

        $this->assertSame(20.0, $linea->base);
        $this->assertSame(4.2, $linea->iva);
        $this->assertSame(24.2, $linea->total);
    }

    public function testDesdeBaseSinIvaRedondeaBaseADosDecimales(): void
    {
        $linea = LineaPrecio::desdeBaseSinIva(
            codigo: 'LIMPIEZA_BASICA',
            descripcion: 'Limpieza básica',
            cantidad: 1.0,
            baseSinIva: 20.005,
            ivaPercent: 21.0,
        );

        $this->assertSame(20.01, $linea->base);
    }
}
