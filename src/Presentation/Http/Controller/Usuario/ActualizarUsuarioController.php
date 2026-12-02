<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\ActualizarUsuarioDTO;
use App\Application\Usuario\Schema\UsuarioSchema;
use App\Application\Usuario\UseCase\ActualizarUsuarioUseCase;
use App\Domain\Usuario\Exception\EmailUsuarioDuplicadoException;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Bundle\SecurityBundle\Security;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ActualizarUsuarioController extends AbstractController
{
    public function __construct(
        private readonly ActualizarUsuarioUseCase $useCase,
        private readonly ApiResponseFactory $responseFactory,
        private readonly Security $security,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(
        '/api/usuaris/put',
        name: 'api_usuario_actualizar',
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

            $uuid = $data['uuid'] ?? null;

            if (!is_string($uuid) || '' === trim($uuid)) {
                return $this->responseFactory->error(
                    ApiMessages::error('peticion_no_valida'),
                    [],
                    400,
                );
            }

            unset($data['uuid']);

            $usuarioData = SchemaProcessor::process(
                $data,
                UsuarioSchema::actualizarUsuario(),
            );

            $usuarioDTO = ActualizarUsuarioDTO::fromArray($usuarioData);

            $perfilDTO = null;

            if (
                isset($data['nombre'])
                && is_string($data['nombre'])
                && '' !== trim($data['nombre'])
            ) {
                $perfilData = SchemaProcessor::process(
                    $data,
                    UsuarioSchema::actualizarPerfil(),
                );

                $perfilDTO = ActualizarPerfilDTO::fromArray($perfilData);
            }

            $usuario = $this->useCase->execute(
                $uuid,
                $usuarioDTO,
                $perfilDTO,
            );

            return $this->responseFactory->success(
                ApiMessages::success('update'),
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
        } catch (EmailUsuarioDuplicadoException) {
            return $this->responseFactory->error(
                ApiMessages::error('email_duplicado'),
                [],
                409,
            );
        } catch (\RuntimeException $exception) {
            if ('NOT_FOUND' === $exception->getMessage()) {
                return $this->responseFactory->error(
                    ApiMessages::error('not_found'),
                    [],
                    404,
                );
            }

            $this->logger->error(
                '[FINGUER] Error al actualizar usuario.',
                ['exception' => $exception],
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        } catch (\InvalidArgumentException) {
            return $this->responseFactory->error(
                ApiMessages::error('peticion_no_valida'),
                [],
                400,
            );
        } catch (\Throwable $exception) {
            $this->logger->error(
                '[FINGUER] Error inesperado al actualizar usuario.',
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
