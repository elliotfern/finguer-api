<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Catalogo;

use Tests\Integration\HttpIntegrationTestCase;

final class ConfiguracionReservaControllerTest extends HttpIntegrationTestCase
{
    public function testObtieneConfiguracionReservaCorrectamente(): void
    {
        $this->client->request(
            'GET',
            '/api/catalogo/get/configuracion-reserva',
        );

        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());

        $content = $response->getContent();

        self::assertNotFalse($content);

        $result = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($result);
        self::assertTrue($result['success']);
        self::assertIsArray($result['data']);

        self::assertArrayHasKey('fechaMinima', $result['data']);
        self::assertArrayHasKey('fechaMaxima', $result['data']);
        self::assertArrayHasKey('fechasNoDisponibles', $result['data']);

        self::assertIsString($result['data']['fechaMinima']);
        self::assertIsString($result['data']['fechaMaxima']);
        self::assertIsArray($result['data']['fechasNoDisponibles']);
    }
}
