<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Reserva;

use App\Application\Reserva\UseCase\MarcarVehiculoDentroUseCase;
use App\Application\Reserva\UseCase\MarcarVehiculoSalidoUseCase;
use App\Domain\Reserva\Enums\EstadoVehiculo;
use App\Domain\Reserva\Exception\EstadoConflictException;
use App\Domain\Reserva\Exception\InvalidTransitionException;
use App\Domain\Reserva\Exception\ReservaNotFoundException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\Exception\JsonException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ActualizarEstadoVehiculoController
{
    public function __construct(
        private readonly MarcarVehiculoDentroUseCase $marcarVehiculoDentro,
        private readonly MarcarVehiculoSalidoUseCase $marcarVehiculoSalido,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/reserva/post/actualizar-estado-vehiculo',
        name: 'api_reserva_actualizar_estado_vehiculo',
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
            $input['id'] ?? null,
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

        $estadoRaw = $input['estado_vehiculo'] ?? null;

        if (!is_string($estadoRaw)) {
            return $this->responseFactory->error(
                'Parámetro estado_vehiculo inválido',
                ['allowed' => array_column(
                    EstadoVehiculo::cases(),
                    'value',
                )],
                400,
            );
        }

        $nuevoEstado = EstadoVehiculo::tryFrom($estadoRaw);

        if (null === $nuevoEstado) {
            return $this->responseFactory->error(
                'Parámetro estado_vehiculo inválido',
                ['allowed' => array_column(
                    EstadoVehiculo::cases(),
                    'value',
                )],
                400,
            );
        }

        try {
            match ($nuevoEstado) {
                EstadoVehiculo::Dentro => $this->marcarVehiculoDentro->execute($id),
                EstadoVehiculo::Salido => $this->marcarVehiculoSalido->execute($id),
                EstadoVehiculo::PendienteEntrada => throw new \InvalidArgumentException('No se puede volver manualmente a pendiente_entrada.'),
            };

            return $this->responseFactory->success(
                'Estado actualizado correctamente',
                [
                    'id' => $id,
                    'estado_vehiculo' => $nuevoEstado->value,
                ],
            );
        } catch (ReservaNotFoundException) {
            return $this->responseFactory->error(
                'Reserva no encontrada',
                [],
                404,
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
        } catch (\InvalidArgumentException $exception) {
            return $this->responseFactory->error(
                $exception->getMessage(),
                [],
                400,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] ActualizarEstadoVehiculoController: '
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
