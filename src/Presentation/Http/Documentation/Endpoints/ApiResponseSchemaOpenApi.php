<?php

declare(strict_types=1);

namespace App\Presentation\Http\Documentation\Endpoints;

use OpenApi\Spec as OAS;

#[OAS\Schema(
    component: 'ApiSuccessReserva',
    type: 'object',
    required: [
        'success',
        'message',
        'errors',
        'meta',
        'data',
    ],
    properties: [
        new OAS\Property(
            property: 'success',
            schema: new OAS\Schema(type: 'boolean', const: true),
        ),
        new OAS\Property(
            property: 'message',
            schema: new OAS\Schema(type: 'string'),
        ),
        new OAS\Property(
            property: 'errors',
            schema: new OAS\Schema(
                type: 'array',
                items: new OAS\Schema(type: 'object'),
            ),
        ),
        new OAS\Property(
            property: 'meta',
            schema: new OAS\Schema(
                type: 'object',
                additionalProperties: true,
            ),
        ),
        new OAS\Property(
            property: 'data',
            schema: new OAS\Schema(
                ref: '#/components/schemas/Reserva',
            ),
        ),
    ],
)]
#[OAS\Schema(
    component: 'ApiError',
    type: 'object',
    required: [
        'success',
        'message',
        'errors',
        'meta',
        'data',
    ],
    properties: [
        new OAS\Property(
            property: 'success',
            schema: new OAS\Schema(type: 'boolean', const: false),
        ),
        new OAS\Property(
            property: 'message',
            schema: new OAS\Schema(type: 'string'),
        ),
        new OAS\Property(
            property: 'errors',
            schema: new OAS\Schema(
                type: 'array',
                items: new OAS\Schema(),
            ),
        ),
        new OAS\Property(
            property: 'meta',
            schema: new OAS\Schema(type: 'object'),
        ),
        new OAS\Property(
            property: 'data',
            schema: new OAS\Schema(type: 'null'),
        ),
    ],
)]
final class ApiResponseSchemaOpenApi {}
