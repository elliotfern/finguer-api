<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\Schema\UsuarioSchema;
use App\Application\Usuario\UseCase\CrearUsuarioUseCase;
use App\Domain\Usuario\Exception\EmailUsuarioDuplicadoException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class CrearUsuarioController
{
    public function __construct(
        private readonly CrearUsuarioUseCase $crearUsuario,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(
        '/api/usuaris/post',
        name: 'api_usuario_crear',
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
                ApiMessages::error('sin_permisos'),
                [],
                403,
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

            $validated = SchemaProcessor::process(
                $input,
                UsuarioSchema::crearUsuarioConPerfil(),
            );

            $usuarioDTO = CrearUsuarioDTO::fromArray($validated);
            $perfilDTO = ActualizarPerfilDTO::fromArray($validated);

            $usuario = $this->crearUsuario->execute(
                $usuarioDTO,
                $perfilDTO,
            );

            return $this->responseFactory->success(
                ApiMessages::success('createUser'),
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
        } catch (EmailUsuarioDuplicadoException $exception) {
            return $this->responseFactory->error(
                ApiMessages::error('email_duplicado'),
                [
                    'email' => [$exception->getMessage()],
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
            $this->logger->error(
                'Error al crear un usuario.',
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
