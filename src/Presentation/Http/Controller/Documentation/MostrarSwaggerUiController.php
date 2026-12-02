<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Documentation;

use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Attribute\Route;

final class MostrarSwaggerUiController extends AbstractController
{
    #[Route(
        '/api/doc',
        name: 'app.swagger_ui',
        methods: ['GET'],
    )]
    public function __invoke(): Response
    {
        return $this->render('documentation/swagger.html.twig');
    }
}
