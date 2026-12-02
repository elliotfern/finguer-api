<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Shared\Schema\SchemaValidationException;
use App\Application\Usuario\UseCase\CrearClienteAnualUseCase;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CrearClienteAnualController
{
    public function __construct(
        private readonly CrearClienteAnualUseCase $crearClienteAnual,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(
        '/api/usuaris/cliente-anual/post',
        name: 'api_usuario_crear_cliente_anual',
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

        try {
            $input = json_decode(
                $request->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            );

            if (!is_array($input)) {
                return $this->responseFactory->error(
                    ApiMessages::error('peticion_no_valida'),
                    [],
                    400,
                );
            }

            $usuario = $this->crearClienteAnual->execute($input);

            return $this->responseFactory->success(
                'Cliente anual creado correctamente',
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
        } catch (SchemaValidationException $exception) {
            return $this->responseFactory->error(
                ApiMessages::error('validacion'),
                $exception->toApiArray(),
                422,
            );
        } catch (\InvalidArgumentException $exception) {
            return $this->responseFactory->error(
                $exception->getMessage(),
                [],
                400,
            );
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Error al crear un cliente anual.',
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
