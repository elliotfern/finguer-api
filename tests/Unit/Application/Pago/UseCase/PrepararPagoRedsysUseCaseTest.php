<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Pago\UseCase;

use App\Application\Pago\UseCase\PrepararPagoRedsysUseCase;
use App\Domain\Carrito\Entity\Carrito;
use App\Domain\Carrito\Repository\CarritoRepositoryInterface;
use App\Domain\Carrito\ValueObjects\SeleccionReserva;
use App\Domain\Pago\Service\PasarelaPagoInterface;
use App\Domain\Pago\ValueObjects\PagoRedsysParams;
use App\Domain\Reserva\Service\LocalizadorGeneratorInterface;
use PHPUnit\Framework\TestCase;

final class PrepararPagoRedsysUseCaseTest extends TestCase
{
    private function makeCarrito(float $totalConIva = 121.0): Carrito
    {
        $seleccion = new SeleccionReserva(
            tipoReserva: 'RESERVA_FINGUER',
            limpiezaCodigo: '0',
            seguroCancelacion: false,
            fechaEntrada: new \DateTimeImmutable('2026-12-10 10:00:00'),
            fechaSalida: new \DateTimeImmutable('2026-12-13 10:00:00'),
        );

        return Carrito::fromDatabase(
            session: 'sess-123',
            seleccion: $seleccion,
            diasReserva: 3,
            lineas: [],
            subtotalSinIva: 0.0,
            ivaTotal: 0.0,
            totalConIva: $totalConIva,
            hash: 'test-hash',
            updatedAt: null,
        );
    }

    public function testPreparaPagoCorrectamenteConDatosValidos(): void
    {
        $carrito = $this->makeCarrito();

        $carritoRepo = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepo
            ->expects($this->once())
            ->method('findBySession')
            ->with('sess-123')
            ->willReturn($carrito);

        $localizadorGenerator = $this->createMock(
            LocalizadorGeneratorInterface::class,
        );
        $localizadorGenerator
            ->expects($this->once())
            ->method('generar')
            ->willReturn('0708261234');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago
            ->expects($this->once())
            ->method('prepararPago')
            ->with('0708261234', 121.0)
            ->willReturn(
                new PagoRedsysParams('encoded-params', 'signature'),
            );

        $useCase = new PrepararPagoRedsysUseCase(
            $carritoRepo,
            $localizadorGenerator,
            $pasarelaPago,
        );

        $result = $useCase->execute('sess-123');

        $this->assertSame('0708261234', $result->localizador);
        $this->assertSame('encoded-params', $result->params->params);
        $this->assertSame('signature', $result->params->signature);
    }

    public function testNormalizaSessionAntesDeConsultarElCarrito(): void
    {
        $carritoRepo = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepo
            ->expects($this->once())
            ->method('findBySession')
            ->with('sess-123')
            ->willReturn($this->makeCarrito());

        $localizadorGenerator = $this->createMock(
            LocalizadorGeneratorInterface::class,
        );
        $localizadorGenerator
            ->expects($this->once())
            ->method('generar')
            ->willReturn('0708261234');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago
            ->expects($this->once())
            ->method('prepararPago')
            ->willReturn(
                new PagoRedsysParams('encoded-params', 'signature'),
            );

        $useCase = new PrepararPagoRedsysUseCase(
            $carritoRepo,
            $localizadorGenerator,
            $pasarelaPago,
        );

        $useCase->execute('  sess-123  ');
    }

    public function testLanzaExcepcionSiFaltaSession(): void
    {
        $carritoRepo = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepo
            ->expects($this->never())
            ->method('findBySession');

        $localizadorGenerator = $this->createMock(
            LocalizadorGeneratorInterface::class,
        );
        $localizadorGenerator
            ->expects($this->never())
            ->method('generar');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago
            ->expects($this->never())
            ->method('prepararPago');

        $useCase = new PrepararPagoRedsysUseCase(
            $carritoRepo,
            $localizadorGenerator,
            $pasarelaPago,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MISSING_SESSION');

        $useCase->execute('   ');
    }

    public function testLanzaExcepcionSiCarritoNoExiste(): void
    {
        $carritoRepo = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepo
            ->expects($this->once())
            ->method('findBySession')
            ->with('sess-123')
            ->willReturn(null);

        $localizadorGenerator = $this->createMock(
            LocalizadorGeneratorInterface::class,
        );
        $localizadorGenerator
            ->expects($this->never())
            ->method('generar');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago
            ->expects($this->never())
            ->method('prepararPago');

        $useCase = new PrepararPagoRedsysUseCase(
            $carritoRepo,
            $localizadorGenerator,
            $pasarelaPago,
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('CARRITO_NOT_FOUND');

        $useCase->execute('sess-123');
    }

    public function testLanzaExcepcionSiImporteEsCero(): void
    {
        $this->assertImporteInvalido(0.0);
    }

    public function testLanzaExcepcionSiImporteEsNegativo(): void
    {
        $this->assertImporteInvalido(-10.0);
    }

    public function testLanzaExcepcionSiImporteNoEsFinito(): void
    {
        $this->assertImporteInvalido(INF);
        $this->assertImporteInvalido(NAN);
    }

    private function assertImporteInvalido(float $importe): void
    {
        $carritoRepo = $this->createStub(CarritoRepositoryInterface::class);
        $carritoRepo
            ->method('findBySession')
            ->willReturn($this->makeCarrito($importe));

        $localizadorGenerator = $this->createMock(
            LocalizadorGeneratorInterface::class,
        );
        $localizadorGenerator
            ->expects($this->never())
            ->method('generar');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago
            ->expects($this->never())
            ->method('prepararPago');

        $useCase = new PrepararPagoRedsysUseCase(
            $carritoRepo,
            $localizadorGenerator,
            $pasarelaPago,
        );

        try {
            $useCase->execute('sess-123');
            $this->fail('Se esperaba una excepción por importe inválido.');
        } catch (\InvalidArgumentException $exception) {
            $this->assertSame(
                'IMPORTE_INVALIDO',
                $exception->getMessage(),
            );
        }
    }
}
