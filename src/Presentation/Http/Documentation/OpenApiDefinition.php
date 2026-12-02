<?php

declare(strict_types=1);

namespace App\Presentation\Http\Documentation;

use OpenApi\Spec as OAS;

#[OAS\OpenApi(version: '3.1.0')]
#[OAS\Info(
    title: 'Finguer API',
    description: 'API REST de la plataforma Finguer.',
    version: '1.0.0',
)]
#[OAS\Security\Scheme(
    component: 'CookieAuth',
    type: 'apiKey',
    name: 'token',
    in: 'cookie',
    description: 'Autenticación mediante cookie JWT HttpOnly.',
)]
final class OpenApiDefinition {}
