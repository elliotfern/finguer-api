<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Reserva;

use App\Application\Reserva\Schema\ReservaSchema;
use App\Application\Reserva\UseCase\CrearReservaUseCase;
use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class CrearReservaController
{
    public function __construct(
        private readonly CrearReservaUseCase $crearReserva,
        private readonly ApiResponseFactory $responseFactory,
    ) {}

    #[Route(
        '/api/reserva/post/alta-reserva',
        name: 'api_reserva_crear',
        methods: ['POST'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $input = $request->getPayload()->all();

            $validado = SchemaProcessor::process(
                $input,
                ReservaSchema::crear(),
            );

            $reserva = $this->crearReserva->execute($validado);

            return $this->responseFactory->success(
                'Reserva creada correctamente.',
                [
                    'reserva_id' => $reserva->id(),
                    'localizador' => $reserva->localizador(),
                    'subtotal' => $reserva->subtotalCalculado(),
                    'iva' => $reserva->ivaCalculado(),
                    'total' => $reserva->totalCalculado(),
                ],
                [],
                201,
            );
        } catch (BadRequestHttpException|JsonException) {
            return $this->responseFactory->error(
                ApiMessages::error('peticion_no_valida'),
                [],
                400,
            );
        } catch (SchemaValidationException $exception) {
            return $this->responseFactory->error(
                ApiMessages::error('validacion'),
                $exception->toApiArray(),
                422,
            );
        } catch (\InvalidArgumentException $exception) {
            $message = match (true) {
                'CARRITO_NOT_FOUND' === $exception->getMessage() => 'Carrito no encontrado para esta sesión',

                'USUARIO_NO_VALIDO' === $exception->getMessage() => 'Usuario no encontrado o no activo',

                str_starts_with(
                    $exception->getMessage(),
                    'SERVICIO_NO_ENCONTRADO',
                ) => 'Servicio no encontrado en catálogo',

                default => 'Datos inválidos',
            };

            return $this->responseFactory->error(
                $message,
                [],
                400,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] CrearReservaController: '
                .$exception->getMessage(),
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        }
    }
}
