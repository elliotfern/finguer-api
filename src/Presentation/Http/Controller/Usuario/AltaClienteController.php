<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\Schema\UsuarioSchema;
use App\Application\Usuario\UseCase\AltaClienteUseCase;
use App\Domain\Usuario\Enums\Locale;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class AltaClienteController
{
    public function __construct(
        private readonly AltaClienteUseCase $altaCliente,
        private readonly ApiResponseFactory $responseFactory,
        private readonly LoggerInterface $logger,
    ) {}

    #[Route(
        '/api/usuaris/alta-client',
        name: 'api_usuario_alta_cliente',
        methods: ['POST'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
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
                UsuarioSchema::altaCliente(),
            );

            $perfilDTO = ActualizarPerfilDTO::fromArray($validated);

            $locale = Locale::tryFrom(
                $validated['locale'] ?? '',
            ) ?? Locale::Es;

            $usuarioUuid = $this->altaCliente->execute(
                $validated['email'],
                $locale,
                $perfilDTO,
            );

            return $this->responseFactory->success(
                ApiMessages::success('create'),
                [
                    'usuario_uuid_hex' => str_replace(
                        '-',
                        '',
                        $usuarioUuid->toString(),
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
                'Error al dar de alta un cliente.',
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
