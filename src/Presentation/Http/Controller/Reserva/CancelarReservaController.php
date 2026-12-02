<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Reserva;

use App\Application\Reserva\UseCase\CancelarReservaUseCase;
use App\Domain\Reserva\Exception\EstadoConflictException;
use App\Domain\Reserva\Exception\InvalidTransitionException;
use App\Domain\Reserva\Exception\ReservaConFacturaException;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CancelarReservaController
{
    public function __construct(
        private readonly CancelarReservaUseCase $cancelarReserva,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/reserva/post/cancelar-reserva',
        name: 'api_reserva_cancelar',
        methods: ['POST'],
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
        } catch (JsonException) {
            return $this->responseFactory->error(
                'No se ha podido interpretar el cuerpo JSON',
                [],
                400,
            );
        }

        $id = filter_var(
            $input['id'] ?? $input['reserva_id'] ?? null,
            FILTER_VALIDATE_INT,
            ['options' => ['min_range' => 1]],
        );

        if (false === $id) {
            return $this->responseFactory->error(
                'Parámetro id inválido',
                [],
                400,
            );
        }

        try {
            $this->cancelarReserva->execute($id);

            return $this->responseFactory->success(
                'Reserva cancelada correctamente',
                ['id' => $id],
            );
        } catch (ReservaNotFoundException) {
            return $this->responseFactory->error(
                'Reserva no encontrada',
                [],
                404,
            );
        } catch (ReservaConFacturaException $exception) {
            return $this->responseFactory->error(
                $exception->getMessage(),
                ['id' => $exception->id],
                409,
            );
        } catch (InvalidTransitionException $exception) {
            return $this->responseFactory->error(
                'Transición de estado no permitida',
                [
                    'id' => $exception->id,
                    'from' => $exception->from,
                    'to' => $exception->to,
                    'allowed_to' => $exception->allowedTo,
                ],
                409,
            );
        } catch (EstadoConflictException $exception) {
            return $this->responseFactory->error(
                'Conflicto: el estado ha cambiado, recarga la tabla',
                [
                    'id' => $exception->id,
                    'expected' => $exception->expected,
                    'current' => $exception->current,
                    'requested' => $exception->requested,
                ],
                409,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] CancelarReservaController: '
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
