<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Usuario\UseCase\ObtenerClienteAnualUseCase;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ObtenerClienteAnualController
{
    public function __construct(
        private readonly ObtenerClienteAnualUseCase $obtenerClienteAnual,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/usuaris/cliente-anual/get',
        name: 'api_usuario_obtener_cliente_anual',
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

        if (!$this->security->isGranted('ROLE_ADMIN')) {
            return $this->responseFactory->error(
                ApiMessages::error('sin_permisos'),
                [],
                403,
            );
        }

        try {
            $uuid = trim((string) $request->query->get('uuid', ''));

            $clienteAnual = $this->obtenerClienteAnual->execute($uuid);

            return $this->responseFactory->success(
                ApiMessages::success('get'),
                $clienteAnual->toArray(),
            );
        } catch (\InvalidArgumentException $exception) {
            return match ($exception->getMessage()) {
                'MISSING_UUID' => $this->responseFactory->error(
                    'Falta parámetro uuid',
                    [],
                    400,
                ),
                'BAD_UUID' => $this->responseFactory->error(
                    'UUID inválido',
                    [],
                    400,
                ),
                'NOT_FOUND' => $this->responseFactory->error(
                    'Usuario no encontrado',
                    [],
                    404,
                ),
                default => $this->responseFactory->error(
                    'Datos inválidos',
                    [],
                    400,
                ),
            };
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] ObtenerClienteAnualController: '.$exception->getMessage(),
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        }
    }
}
