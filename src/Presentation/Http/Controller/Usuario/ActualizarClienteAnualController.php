<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Shared\Schema\SchemaValidationException;
use App\Application\Usuario\UseCase\ActualizarClienteAnualUseCase;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ActualizarClienteAnualController extends AbstractController
{
    public function __construct(
        private readonly ActualizarClienteAnualUseCase $useCase,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(
        '/api/usuaris/cliente-anual/put',
        name: 'api_usuario_actualizar_cliente_anual',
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

        try {
            $data = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );

            if (!is_array($data) || array_is_list($data)) {
                return $this->responseFactory->error(
                    ApiMessages::error('peticion_no_valida'),
                    [],
                    400,
                );
            }

            $usuario = $this->useCase->execute($data);

            return $this->responseFactory->success(
                'Cliente anual actualizado correctamente',
                [
                    'usuario_uuid_hex' => str_replace(
                        '-',
                        '',
                        $usuario->uuid()->toString(),
                    ),
                ],
            );
        } catch (\JsonException) {
            return $this->responseFactory->error(
                ApiMessages::error('peticion_no_valida'),
                [],
                400,
            );
        } catch (SchemaValidationException) {
            return $this->responseFactory->error(
                ApiMessages::error('validacion'),
                [],
                422,
            );
        } catch (\InvalidArgumentException $exception) {
            if ('NOT_FOUND' === $exception->getMessage()) {
                return $this->responseFactory->error(
                    ApiMessages::error('not_found'),
                    [],
                    404,
                );
            }

            return $this->responseFactory->error(
                ApiMessages::error('peticion_no_valida'),
                [],
                400,
            );
        } catch (\Throwable $exception) {
            $this->logger->error(
                '[FINGUER] Error inesperado al actualizar cliente anual.',
                ['exception' => $exception],
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        }
    }
}
