<?php

declare(strict_types=1);

namespace App\Presentation\Http\Documentation\Endpoints;

use OpenApi\Spec as OAS;

#[OAS\Operation\Get(
    path: '/api/reserva/get/reservaId',
    operationId: 'obtenerReserva',
    summary: 'Obtener una reserva',
    description: 'Obtiene los datos de una reserva a partir de su identificador.',
    tags: ['Reservas'],
    security: [
        new OAS\Security\Requirement(scheme: 'CookieAuth'),
    ],
    parameters: [
        new OAS\Parameter(
            name: 'id',
            in: 'query',
            description: 'Identificador numérico de la reserva.',
            required: true,
            schema: new OAS\Schema(
                type: 'integer',
                minimum: 1,
            ),
        ),
    ],
    responses: [
        new OAS\Response(
            response: 200,
            description: 'Reserva obtenida correctamente.',
            content: new OAS\MediaType\Json(
                schema: new OAS\Schema(
                    ref: '#/components/schemas/ApiSuccessReserva',
                ),
            ),
        ),
        new OAS\Response(
            response: 400,
            description: 'El identificador de la reserva no es válido.',
            content: new OAS\MediaType\Json(
                schema: new OAS\Schema(
                    ref: '#/components/schemas/ApiError',
                ),
            ),
        ),
        new OAS\Response(
            response: 401,
            description: 'No se ha proporcionado una autenticación válida.',
            content: new OAS\MediaType\Json(
                schema: new OAS\Schema(
                    ref: '#/components/schemas/ApiError',
                ),
            ),
        ),
        new OAS\Response(
            response: 404,
            description: 'No se ha encontrado la reserva.',
            content: new OAS\MediaType\Json(
                schema: new OAS\Schema(
                    ref: '#/components/schemas/ApiError',
                ),
            ),
        ),
        new OAS\Response(
            response: 500,
            description: 'Se ha producido un error interno.',
            content: new OAS\MediaType\Json(
                schema: new OAS\Schema(
                    ref: '#/components/schemas/ApiError',
                ),
            ),
        ),
    ],
)]
final class ReservaOpenApi {}
