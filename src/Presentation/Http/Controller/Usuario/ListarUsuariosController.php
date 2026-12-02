<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Usuario\UseCase\ListarUsuariosUseCase;
use App\Domain\Usuario\ValueObjects\UsuarioListCriteria;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ListarUsuariosController
{
    public function __construct(
        private readonly ListarUsuariosUseCase $listarUsuarios,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
    ) {}

    #[Route(
        '/api/usuaris/get',
        name: 'api_usuario_listar',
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
            $criteria = UsuarioListCriteria::fromRequest(
                $request->query->all(),
            );

            $result = $this->listarUsuarios->execute($criteria);

            return $this->responseFactory->success(
                ApiMessages::success('get'),
                $result->toArray(),
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] ListarUsuariosController: '.$exception->getMessage(),
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        }
    }
}
