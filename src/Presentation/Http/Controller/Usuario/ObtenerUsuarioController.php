<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Usuario\UseCase\ObtenerUsuarioUseCase;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ObtenerUsuarioController
{
    public function __construct(
        private readonly ObtenerUsuarioUseCase $obtenerUsuario,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/usuaris/get/{uuid}',
        name: 'api_usuario_obtener',
        methods: ['GET'],
    )]
    public function __invoke(string $uuid): JsonResponse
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
            $usuario = $this->obtenerUsuario->execute($uuid);

            return $this->responseFactory->success(
                ApiMessages::success('get'),
                $usuario->toArray(),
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
                '[FINGUER] ObtenerUsuarioController: '.$exception->getMessage(),
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        }
    }
}
