<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Reserva;

use App\Application\Reserva\Schema\ReservaSchema;
use App\Application\Reserva\UseCase\ActualizarDatosReservaUseCase;
use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Domain\Reserva\Exception\ReservaConFacturaException;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ActualizarDatosReservaController
{
    public function __construct(
        private readonly ActualizarDatosReservaUseCase $actualizarDatosReserva,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/reserva/put/actualizar-reserva',
        name: 'api_reserva_actualizar_datos',
        methods: ['PUT'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        if (null === $this->security->getUser()) {
            return $this->responseFactory->error(
                ApiMessages::error('no_autenticado'),
                [],
                401,
            );
        }

        if (!$this->security->isGranted('ROLE_ADMIN')) {
            return $this->responseFactory->error(
                'No autorizado',
                [],
                403,
            );
        }

        try {
            $input = $request->toArray();

            $validado = SchemaProcessor::process(
                $input,
                ReservaSchema::actualizarDatos(),
            );

            $reserva = $this->actualizarDatosReserva->execute($validado);

            return $this->responseFactory->success(
                'Reserva actualizada correctamente',
                [
                    'localizador' => $reserva->localizador(),
                ],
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
        } catch (ReservaNotFoundException) {
            return $this->responseFactory->error(
                'Reserva no encontrada',
                [],
                404,
            );
        } catch (ReservaConFacturaException $exception) {
            return $this->responseFactory->error(
                'No se puede cambiar el estado de una reserva con factura emitida',
                [
                    'id' => $exception->id,
                ],
                409,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] ActualizarDatosReservaController: '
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
