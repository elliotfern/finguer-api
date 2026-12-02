<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Documentation;

use App\Infrastructure\Documentation\OpenApiSpecGenerator;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final readonly class ObtenerOpenApiJsonController
{
    public function __construct(
        private OpenApiSpecGenerator $generator,
    ) {}

    #[Route(
        '/api/doc.json',
        name: 'app.swagger',
        methods: ['GET'],
    )]
    public function __invoke(): Response
    {
        $result = $this->generator->generate();

        if (!$result->isValid()) {
            throw new \RuntimeException('No se ha podido generar la documentación OpenAPI.');
        }

        return new Response(
            $result->toJson(),
            Response::HTTP_OK,
            [
                'Content-Type' => 'application/json; charset=utf-8',
            ],
        );
    }
}
