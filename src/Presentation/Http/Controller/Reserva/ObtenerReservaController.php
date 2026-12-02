<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Reserva;

use App\Application\Reserva\UseCase\ObtenerReservaUseCase;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ObtenerReservaController
{
    public function __construct(
        private readonly ObtenerReservaUseCase $obtenerReserva,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/reserva/get/reservaId',
        name: 'api_reserva_obtener',
        methods: ['GET'],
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

        $id = filter_var(
            $request->query->all()['id'] ?? null,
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
            $reserva = $this->obtenerReserva->execute($id);

            return $this->responseFactory->success(
                ApiMessages::success('get'),
                $reserva->toArray(),
            );
        } catch (ReservaNotFoundException) {
            return $this->responseFactory->error(
                'Reserva no encontrada',
                [],
                404,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] ObtenerReservaController: '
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
