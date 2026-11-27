<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\EventSubscriber;

use App\Application\Carrito\Exception\ReglaNegocioException;
use App\Application\Shared\Exception\AuthException;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Domain\Reserva\Exception\EstadoConflictException;
use App\Domain\Reserva\Exception\InvalidTransitionException;
use App\Domain\Reserva\Exception\ReservaConFacturaException;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\EventSubscriberInterface;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\KernelEvents;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;

final class ApiExceptionSubscriber implements EventSubscriberInterface
{
    public function __construct(
        private readonly ApiResponseFactory $responseFactory,
        private readonly LoggerInterface $logger,
    ) {
    }

    public static function getSubscribedEvents(): array
    {
        return [
            KernelEvents::EXCEPTION => ['onKernelException', 10],
        ];
    }

    public function onKernelException(ExceptionEvent $event): void
    {
        $request = $event->getRequest();
        $path = $request->getPathInfo();

        if ('/api' !== $path && !str_starts_with($path, '/api/')) {
            return;
        }

        if ($event->hasResponse()) {
            return;
        }

        $exception = $event->getThrowable();

        if ($exception instanceof AuthException
            || $exception instanceof AuthenticationException
        ) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('no_autenticado'),
                    [],
                    Response::HTTP_UNAUTHORIZED,
                ),
            );

            return;
        }

        if ($exception instanceof AccessDeniedException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('sin_permisos'),
                    [],
                    Response::HTTP_FORBIDDEN,
                ),
            );

            return;
        }

        if ($exception instanceof SchemaValidationException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('validacion'),
                    $exception->getErrors(),
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                ),
            );

            return;
        }

        if ($exception instanceof ReglaNegocioException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('regla_negocio'),
                    [$exception->getMessage()],
                    Response::HTTP_UNPROCESSABLE_ENTITY,
                ),
            );

            return;
        }

        if ($exception instanceof ReservaNotFoundException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('not_found'),
                    [],
                    Response::HTTP_NOT_FOUND,
                ),
            );

            return;
        }

        if ($exception instanceof EstadoConflictException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('conflicto_estado'),
                    [],
                    Response::HTTP_CONFLICT,
                ),
            );

            return;
        }

        if ($exception instanceof InvalidTransitionException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('transicion_no_permitida'),
                    [],
                    Response::HTTP_CONFLICT,
                ),
            );

            return;
        }

        if ($exception instanceof ReservaConFacturaException) {
            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('reserva_con_factura'),
                    [],
                    Response::HTTP_CONFLICT,
                ),
            );

            return;
        }


        if ($exception instanceof \InvalidArgumentException) {
            if ('NOT_FOUND' === $exception->getMessage()) {
                $event->setResponse(
                    $this->responseFactory->error(
                        ApiMessages::error('not_found'),
                        [],
                        Response::HTTP_NOT_FOUND,
                    ),
                );

                return;
            }

            $event->setResponse(
                $this->responseFactory->error(
                    ApiMessages::error('validacion'),
                    [$exception->getMessage()],
                    Response::HTTP_BAD_REQUEST,
                ),
            );

            return;
        }


        if ($exception instanceof HttpExceptionInterface) {
            $statusCode = $exception->getStatusCode();

            $message = match ($statusCode) {
                Response::HTTP_NOT_FOUND => ApiMessages::error('not_found'),
                Response::HTTP_METHOD_NOT_ALLOWED => ApiMessages::error('metodo_no_permitido'),
                Response::HTTP_UNAUTHORIZED => ApiMessages::error('no_autenticado'),
                Response::HTTP_FORBIDDEN => ApiMessages::error('sin_permisos'),
                default => ApiMessages::error('peticion_no_valida'),
            };

            $event->setResponse(
                $this->responseFactory->error(
                    $message,
                    [],
                    $statusCode,
                ),
            );

            return;
        }

        $this->logger->error(
            'Error inesperado durante una petición de la API.',
            [
                'exception' => $exception,
                'path' => $path,
            ],
        );

        $event->setResponse(
            $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                Response::HTTP_INTERNAL_SERVER_ERROR,
            ),
        );
    }
}
