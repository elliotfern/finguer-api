<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Catalogo\Presentation\Http\Controller\Pago;

use App\Application\Pago\UseCase\PrepararPagoRedsysUseCase;
use App\Domain\Carrito\Entity\Carrito;
use App\Domain\Carrito\Repository\CarritoRepositoryInterface;
use App\Domain\Carrito\ValueObjects\SeleccionReserva;
use App\Domain\Pago\Service\PasarelaPagoInterface;
use App\Domain\Pago\ValueObjects\PagoRedsysParams;
use App\Domain\Reserva\Service\LocalizadorGeneratorInterface;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use App\Presentation\Http\Controller\Pago\PrepararPagoRedsysController;
use PHPUnit\Framework\TestCase;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Request;

final class PrepararPagoRedsysControllerTest extends TestCase
{
    private function makeCarrito(): Carrito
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
            totalConIva: 121.0,
            hash: 'test-hash',
            updatedAt: null,
        );
    }

    private function createController(
        CarritoRepositoryInterface $carritoRepository,
        LocalizadorGeneratorInterface $localizadorGenerator,
        PasarelaPagoInterface $pasarelaPago,
        LoggerInterface $logger,
    ): PrepararPagoRedsysController {
        $useCase = new PrepararPagoRedsysUseCase(
            $carritoRepository,
            $localizadorGenerator,
            $pasarelaPago,
        );

        return new PrepararPagoRedsysController(
            $useCase,
            new ApiResponseFactory(),
            $logger,
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function responseData(
        \Symfony\Component\HttpFoundation\JsonResponse $response,
    ): array {
        $content = $response->getContent();

        self::assertIsString($content);

        $data = json_decode($content, true, flags: JSON_THROW_ON_ERROR);

        self::assertIsArray($data);

        return $data;
    }

    public function testPreparaPagoYDevuelveLaRespuestaEsperada(): void
    {
        $carritoRepository = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepository->expects(self::once())
            ->method('findBySession')
            ->with('sess-123')
            ->willReturn($this->makeCarrito());

        $localizadorGenerator = $this->createMock(LocalizadorGeneratorInterface::class);
        $localizadorGenerator->expects(self::once())
            ->method('generar')
            ->willReturn('0708261234');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago->expects(self::once())
            ->method('prepararPago')
            ->with('0708261234', 121.0)
            ->willReturn(new PagoRedsysParams('encoded-params', 'signature'));

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('error');

        $controller = $this->createController(
            $carritoRepository,
            $localizadorGenerator,
            $pasarelaPago,
            $logger,
        );

        $response = $controller(Request::create(
            '/api/pago/post/pagament-redsys-targeta',
            'POST',
            ['session' => 'sess-123'],
        ));

        self::assertSame(200, $response->getStatusCode());

        $body = $this->responseData($response);

        self::assertTrue($body['success']);
        self::assertSame('Pago preparado correctamente.', $body['message']);
        self::assertSame([], $body['errors']);
        self::assertSame([], $body['meta']);
        self::assertSame([
            'params' => 'encoded-params',
            'signature' => 'signature',
            'idReserva' => '0708261234',
        ], $body['data']);
    }

    public function testDevuelveError400CuandoFaltaLaSession(): void
    {
        $carritoRepository = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepository->expects(self::never())->method('findBySession');

        $localizadorGenerator = $this->createMock(LocalizadorGeneratorInterface::class);
        $localizadorGenerator->expects(self::never())->method('generar');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago->expects(self::never())->method('prepararPago');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('error');

        $controller = $this->createController(
            $carritoRepository,
            $localizadorGenerator,
            $pasarelaPago,
            $logger,
        );

        $response = $controller(Request::create(
            '/api/pago/post/pagament-redsys-targeta',
            'POST',
        ));

        self::assertSame(400, $response->getStatusCode());

        $body = $this->responseData($response);

        self::assertFalse($body['success']);
        self::assertSame('Falta session.', $body['message']);
        self::assertSame(['MISSING_SESSION'], $body['errors']);
        self::assertNull($body['data']);
    }

    public function testDevuelveError400CuandoNoExisteElCarrito(): void
    {
        $carritoRepository = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepository->expects(self::once())
            ->method('findBySession')
            ->with('sess-123')
            ->willReturn(null);

        $localizadorGenerator = $this->createMock(LocalizadorGeneratorInterface::class);
        $localizadorGenerator->expects(self::never())->method('generar');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago->expects(self::never())->method('prepararPago');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::never())->method('error');

        $controller = $this->createController(
            $carritoRepository,
            $localizadorGenerator,
            $pasarelaPago,
            $logger,
        );

        $response = $controller(Request::create(
            '/api/pago/post/pagament-redsys-targeta',
            'POST',
            ['session' => 'sess-123'],
        ));

        self::assertSame(400, $response->getStatusCode());

        $body = $this->responseData($response);

        self::assertFalse($body['success']);
        self::assertSame(
            'Carrito no encontrado para esta session.',
            $body['message'],
        );
        self::assertSame(['CARRITO_NOT_FOUND'], $body['errors']);
        self::assertNull($body['data']);
    }

    public function testDevuelveError500YRegistraLaExcepcion(): void
    {
        $carritoRepository = $this->createMock(CarritoRepositoryInterface::class);
        $carritoRepository->expects(self::once())
            ->method('findBySession')
            ->willThrowException(new \RuntimeException('Database error'));

        $localizadorGenerator = $this->createMock(LocalizadorGeneratorInterface::class);
        $localizadorGenerator->expects(self::never())->method('generar');

        $pasarelaPago = $this->createMock(PasarelaPagoInterface::class);
        $pasarelaPago->expects(self::never())->method('prepararPago');

        $logger = $this->createMock(LoggerInterface::class);
        $logger->expects(self::once())
            ->method('error')
            ->with(
                'Error al preparar el pago con Redsys.',
                self::callback(
                    static fn (array $context): bool => ($context['exception'] ?? null) instanceof \RuntimeException,
                ),
            );

        $controller = $this->createController(
            $carritoRepository,
            $localizadorGenerator,
            $pasarelaPago,
            $logger,
        );

        $response = $controller(Request::create(
            '/api/pago/post/pagament-redsys-targeta',
            'POST',
            ['session' => 'sess-123'],
        ));

        self::assertSame(500, $response->getStatusCode());

        $body = $this->responseData($response);

        self::assertFalse($body['success']);
        self::assertSame('Error interno.', $body['message']);
        self::assertSame([], $body['errors']);
        self::assertNull($body['data']);
    }
}
