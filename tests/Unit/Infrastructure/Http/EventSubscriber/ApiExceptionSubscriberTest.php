<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http\EventSubscriber;

use App\Application\Carrito\Exception\ReglaNegocioException;
use App\Application\Shared\Exception\AuthException;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Domain\Reserva\Exception\EstadoConflictException;
use App\Domain\Reserva\Exception\InvalidTransitionException;
use App\Domain\Reserva\Exception\ReservaConFacturaException;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\EventSubscriber\ApiExceptionSubscriber;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use Psr\Log\NullLogger;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\AccessDeniedHttpException;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;
use Symfony\Component\HttpKernel\HttpKernelInterface;

final class ApiExceptionSubscriberTest extends TestCase
{
    private ApiExceptionSubscriber $subscriber;

    protected function setUp(): void
    {
        $this->subscriber = new ApiExceptionSubscriber(
            new ApiResponseFactory(),
            new NullLogger()
        );
    }

    #[DataProvider('exceptionProvider')]
    public function testHandlesKnownExceptions(
        \Throwable $exception,
        int $expectedStatus,
        string $expectedMessage,
    ): void {
        $event = $this->createExceptionEvent($exception, '/api/test');

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame($expectedStatus, $response->getStatusCode());

        $content = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertFalse($content['success']);
        self::assertSame($expectedMessage, $content['message']);
    }

    public static function exceptionProvider(): iterable
    {
        yield 'authentication' => [
            new AuthException(),
            401,
            ApiMessages::error('no_autenticado'),
        ];

        yield 'validation' => [
            new SchemaValidationException(['email' => 'Correo no válido.']),
            422,
            ApiMessages::error('validacion'),
        ];

        yield 'business rule' => [
            new ReglaNegocioException('regla', 'No se puede guardar.'),
            422,
            ApiMessages::error('regla_negocio'),
        ];

        yield 'reservation not found' => [
            ReservaNotFoundException::porId(123),
            404,
            ApiMessages::error('not_found'),
        ];

        yield 'state conflict' => [
            new EstadoConflictException(123, 'pendiente', 'confirmada', 'cancelada'),
            409,
            ApiMessages::error('conflicto_estado'),
        ];

        yield 'invalid transition' => [
            new InvalidTransitionException(123, 'pendiente', 'finalizada', []),
            409,
            ApiMessages::error('transicion_no_permitida'),
        ];

        yield 'reservation with invoice' => [
            new ReservaConFacturaException(123),
            409,
            ApiMessages::error('reserva_con_factura'),
        ];
    }

    public function testDoesNotHandleNonApiRoutes(): void
    {
        $event = $this->createExceptionEvent(
            new AuthException(),
            '/pagina'
        );

        $this->subscriber->onKernelException($event);

        self::assertNull($event->getResponse());
    }

    public function testHandlesUnexpectedException(): void
    {
        $event = $this->createExceptionEvent(
            new \RuntimeException('Internal details'),
            '/api/test'
        );

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame(500, $response->getStatusCode());

        $content = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertFalse($content['success']);
        self::assertSame(
            ApiMessages::error('internal'),
            $content['message']
        );

        self::assertStringNotContainsString(
            'Internal details',
            $response->getContent() ?: ''
        );
    }

    private function createExceptionEvent(
        \Throwable $exception,
        string $path,
    ): ExceptionEvent {
        $request = Request::create($path);

        return new ExceptionEvent(
            $this->createStub(HttpKernelInterface::class),
            $request,
            HttpKernelInterface::MAIN_REQUEST,
            $exception
        );
    }

    public function testHandlesAccessDeniedException(): void
    {
        $event = $this->createExceptionEvent(
            new AccessDeniedHttpException(),
            '/api/test'
        );

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame(403, $response->getStatusCode());

        $content = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            ApiMessages::error('sin_permisos'),
            $content['message']
        );
    }

    public function testHandlesInvalidArgumentException(): void
    {
        $event = $this->createExceptionEvent(
            new \InvalidArgumentException('Dato incorrecto.'),
            '/api/test'
        );

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame(400, $response->getStatusCode());

        $content = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            ApiMessages::error('validacion'),
            $content['message']
        );
    }

    public function testHandlesNotFoundHttpException(): void
    {
        $this->assertHttpExceptionResponse(
            new NotFoundHttpException(),
            404,
            'not_found'
        );
    }

    public function testHandlesMethodNotAllowedHttpException(): void
    {
        $this->assertHttpExceptionResponse(
            new MethodNotAllowedHttpException(['GET']),
            405,
            'metodo_no_permitido'
        );
    }

    public function testHandlesBadRequestHttpException(): void
    {
        $this->assertHttpExceptionResponse(
            new BadRequestHttpException(),
            400,
            'peticion_no_valida'
        );
    }

    private function assertHttpExceptionResponse(
        \Throwable $exception,
        int $expectedStatus,
        string $expectedMessageKey,
    ): void {
        $event = $this->createExceptionEvent($exception, '/api/test');

        $this->subscriber->onKernelException($event);

        $response = $event->getResponse();

        self::assertNotNull($response);
        self::assertSame($expectedStatus, $response->getStatusCode());

        $content = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR
        );

        self::assertSame(
            ApiMessages::error($expectedMessageKey),
            $content['message']
        );
    }
}
