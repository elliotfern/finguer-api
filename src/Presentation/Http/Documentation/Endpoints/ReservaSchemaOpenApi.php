<?php

declare(strict_types=1);

namespace App\Presentation\Http\Documentation\Endpoints;

use OpenApi\Spec as OAS;

#[OAS\Schema(
    component: 'Reserva',
    type: 'object',
    required: [
        'id',
        'usuario_uuid',
        'localizador',
        'salida_prevista',
        'entrada_prevista',
        'matricula',
        'vehiculo',
        'vuelo',
        'tipo',
        'notas',
        'canal',
        'personas',
        'fecha_reserva',
        'estado',
        'estado_vehiculo',
        'subtotal_calculado',
        'iva_calculado',
        'total_calculado',
        'nombre',
        'telefono',
    ],
    properties: [
        new OAS\Property(
            property: 'id',
            schema: new OAS\Schema(type: 'integer', minimum: 1),
        ),
        new OAS\Property(
            property: 'usuario_uuid',
            schema: new OAS\Schema(type: 'string', format: 'uuid'),
        ),
        new OAS\Property(
            property: 'localizador',
            schema: new OAS\Schema(type: 'string'),
        ),
        new OAS\Property(
            property: 'salida_prevista',
            schema: new OAS\Schema(
                type: 'string',
                description: 'Fecha y hora en formato Y-m-d H:i:s.',
            ),
        ),
        new OAS\Property(
            property: 'entrada_prevista',
            schema: new OAS\Schema(
                type: 'string',
                description: 'Fecha y hora en formato Y-m-d H:i:s.',
            ),
        ),
        new OAS\Property(
            property: 'matricula',
            schema: new OAS\Schema(type: ['string', 'null']),
        ),
        new OAS\Property(
            property: 'vehiculo',
            schema: new OAS\Schema(type: ['string', 'null']),
        ),
        new OAS\Property(
            property: 'vuelo',
            schema: new OAS\Schema(type: ['string', 'null']),
        ),
        new OAS\Property(
            property: 'tipo',
            schema: new OAS\Schema(type: 'integer'),
        ),
        new OAS\Property(
            property: 'notas',
            schema: new OAS\Schema(type: ['string', 'null']),
        ),
        new OAS\Property(
            property: 'canal',
            schema: new OAS\Schema(type: 'string'),
        ),
        new OAS\Property(
            property: 'personas',
            schema: new OAS\Schema(type: ['integer', 'null']),
        ),
        new OAS\Property(
            property: 'fecha_reserva',
            schema: new OAS\Schema(
                type: 'string',
                description: 'Fecha y hora en formato Y-m-d H:i:s.',
            ),
        ),
        new OAS\Property(
            property: 'estado',
            schema: new OAS\Schema(type: 'string'),
        ),
        new OAS\Property(
            property: 'estado_vehiculo',
            schema: new OAS\Schema(type: 'string'),
        ),
        new OAS\Property(
            property: 'subtotal_calculado',
            schema: new OAS\Schema(type: ['number', 'null'], format: 'float'),
        ),
        new OAS\Property(
            property: 'iva_calculado',
            schema: new OAS\Schema(type: ['number', 'null'], format: 'float'),
        ),
        new OAS\Property(
            property: 'total_calculado',
            schema: new OAS\Schema(type: ['number', 'null'], format: 'float'),
        ),
        new OAS\Property(
            property: 'nombre',
            schema: new OAS\Schema(type: ['string', 'null']),
        ),
        new OAS\Property(
            property: 'telefono',
            schema: new OAS\Schema(type: ['string', 'null']),
        ),
    ],
)]
final class ReservaSchemaOpenApi {}
