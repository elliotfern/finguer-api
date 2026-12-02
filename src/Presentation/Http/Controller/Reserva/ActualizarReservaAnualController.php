<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Reserva;

use App\Application\Reserva\Schema\ReservaSchema;
use App\Application\Reserva\UseCase\ActualizarReservaAnualUseCase;
use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpKernel\Exception\BadRequestHttpException;
use Symfony\Component\Routing\Attribute\Route;

final class ActualizarReservaAnualController
{
    public function __construct(
        private readonly ActualizarReservaAnualUseCase $actualizarReservaAnual,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/reserva/put/actualizar-reserva-anual',
        name: 'api_reserva_actualizar_anual',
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
                ReservaSchema::actualizarAnual(),
            );

            $reserva = $this->actualizarReservaAnual->execute($validado);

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
        } catch (\InvalidArgumentException $exception) {
            $message = match ($exception->getMessage()) {
                'ENTRADA_INVALIDA' => 'Formato de entrada inválido',
                'SALIDA_INVALIDA' => 'Formato de salida inválido',
                'SALIDA_ANTERIOR_A_ENTRADA' => 'La salida debe ser posterior a la entrada',
                default => 'Datos inválidos',
            };

            return $this->responseFactory->error(
                $message,
                [],
                400,
            );
        } catch (\DomainException $exception) {
            return $this->responseFactory->error(
                'La reserva no es de tipo anual y no puede modificarse',
                [],
                409,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] ActualizarReservaAnualController: '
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
