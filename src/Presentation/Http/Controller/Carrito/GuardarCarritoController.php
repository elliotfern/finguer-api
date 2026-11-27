<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Carrito;

use App\Application\Carrito\DTO\GuardarCarritoDTO;
use App\Application\Carrito\UseCase\GuardarCarritoUseCase;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use App\Domain\Catalogo\ValueObjects\LineaPrecio;

final class GuardarCarritoController
{
    public function __construct(
        private readonly GuardarCarritoUseCase $guardarCarrito,
        private readonly ApiResponseFactory $responseFactory,
    ) {
    }

    #[Route(
        '/api/carrito/post',
        name: 'api_carrito_guardar',
        methods: ['POST'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $input = $request->getPayload()->all();

        $dto = GuardarCarritoDTO::fromArray($input);
        $carrito = $this->guardarCarrito->execute($dto);

        return $this->responseFactory->success(
            'Carrito guardado correctamente.',
            [
                'diasReserva' => $carrito->diasReserva(),
                'lineas' => array_map(
                    static fn (LineaPrecio $linea): array => [
                        'codigo' => $linea->codigo,
                        'descripcion' => $linea->descripcion,
                        'cantidad' => $linea->cantidad,
                        'iva_percent' => $linea->ivaPercent,
                        'base' => $linea->base,
                        'iva' => $linea->iva,
                        'total' => $linea->total,
                    ],
                    $carrito->lineas(),
                ),
                'subtotal' => $carrito->subtotalSinIva(),
                'iva_total' => $carrito->ivaTotal(),
                'total' => $carrito->totalConIva(),
                'hash' => $carrito->hash(),
            ],
        );
    }
}
