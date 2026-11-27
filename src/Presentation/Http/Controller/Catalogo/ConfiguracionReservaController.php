<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Catalogo;

use App\Application\Catalogo\UseCase\ObtenerConfiguracionReserva;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\Routing\Attribute\Route;

final class ConfiguracionReservaController
{
    public function __construct(
        private readonly ObtenerConfiguracionReserva $obtenerConfiguracion,
        private readonly ApiResponseFactory $responseFactory,
    ) {
    }

    #[Route(
        '/api/catalogo/get/configuracion-reserva',
        name: 'api_catalogo_configuracion_reserva',
        methods: ['GET'],
    )]
    public function __invoke(): JsonResponse
    {
        $config = $this->obtenerConfiguracion->execute();

        return $this->responseFactory->success(
            ApiMessages::success('get'),
            [
                'fechaMinima' => $config['fecha_minima'],
                'fechaMaxima' => $config['fecha_maxima'],
                'fechasNoDisponibles' => $config['fechas_no_disponibles'],
            ],
        );
    }
}
