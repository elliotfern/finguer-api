<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Carrito;

use App\Application\Carrito\UseCase\ObtenerCarritoUseCase;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class ObtenerCarritoController
{
    public function __construct(
        private readonly ObtenerCarritoUseCase $obtenerCarrito,
        private readonly ApiResponseFactory $responseFactory,
    ) {
    }

    #[Route(
        '/api/carrito/get',
        name: 'api_carrito_obtener',
        methods: ['GET'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $session = trim((string) $request->query->get('session', ''));

        $carrito = $this->obtenerCarrito->execute($session);

        return $this->responseFactory->success(
            ApiMessages::success('get'),
            [
                'session' => $carrito->session(),
                'subtotal' => $carrito->subtotalSinIva(),
                'iva_total' => $carrito->ivaTotal(),
                'total' => $carrito->totalConIva(),
                'hash' => $carrito->hash(),
                'updated_at' => $carrito->updatedAt()?->format(
                    'Y-m-d H:i:s',
                ),
                'snapshot' => $carrito->toSnapshotArray(),
            ],
        );
    }
}
