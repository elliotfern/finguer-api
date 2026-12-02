<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Pago;

use App\Application\Pago\UseCase\PrepararPagoRedsysUseCase;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Psr\Log\LoggerInterface;
use Symfony\Component\HttpFoundation\Exception\BadRequestException;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final readonly class PrepararPagoRedsysController
{
    public function __construct(
        private PrepararPagoRedsysUseCase $prepararPagoRedsys,
        private ApiResponseFactory $responseFactory,
        private LoggerInterface $logger,
    ) {}

    #[Route(
        '/api/pago/post/pagament-redsys-targeta',
        name: 'api_pago_preparar_redsys_targeta',
        methods: ['POST'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        try {
            $payload = $request->getPayload()->all();
            $session = $payload['session'] ?? null;

            if (!is_string($session)) {
                $session = '';
            }

            $result = $this->prepararPagoRedsys->execute($session);

            return $this->responseFactory->success(
                'Pago preparado correctamente.',
                [
                    'params' => $result->params->params,
                    'signature' => $result->params->signature,
                    'idReserva' => $result->localizador,
                ],
            );
        } catch (BadRequestException $exception) {
            return $this->responseFactory->error(
                'El contenido de la petición no es válido.',
                ['INVALID_REQUEST'],
                400,
            );
        } catch (\InvalidArgumentException $exception) {
            $message = match ($exception->getMessage()) {
                'MISSING_SESSION' => 'Falta session.',
                'CARRITO_NOT_FOUND' => 'Carrito no encontrado para esta session.',
                'IMPORTE_INVALIDO' => 'Importe inválido.',
                default => 'Los datos de la petición no son válidos.',
            };

            return $this->responseFactory->error(
                $message,
                [$exception->getMessage()],
                400,
            );
        } catch (\Throwable $exception) {
            $this->logger->error(
                'Error al preparar el pago con Redsys.',
                ['exception' => $exception],
            );

            return $this->responseFactory->error(
                'Error interno.',
                [],
                500,
            );
        }
    }
}
