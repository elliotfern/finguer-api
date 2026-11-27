<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Catalogo;

use Tests\Integration\HttpIntegrationTestCase;

final class HorasDisponiblesControllerTest extends HttpIntegrationTestCase
{
    public function testObtieneHorasDisponiblesCorrectamente(): void
    {
        $tipoReserva = 'RESERVA_FINGUER';
        $fecha = '2026-12-01';

        $this->client->request(
            'GET',
            '/api/catalogo/get/horas-disponibles',
            [
                'tipoReserva' => $tipoReserva,
                'fecha' => $fecha,
            ],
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

        self::assertSame(
            $tipoReserva,
            $result['data']['tipoReserva'],
        );

        self::assertSame(
            $fecha,
            $result['data']['fecha'],
        );

        self::assertIsArray($result['data']['horas']);
        self::assertNotEmpty($result['data']['horas']);

        self::assertArrayHasKey(
            'avisoHorarioEspecial',
            $result['data'],
        );

        self::assertFalse(
            $result['data']['avisoHorarioEspecial'],
        );
    }

    public function testRechazaTipoDeReservaNoValido(): void
    {
        $this->client->request(
            'GET',
            '/api/catalogo/get/horas-disponibles',
            [
                'tipoReserva' => 'TIPO_INEXISTENTE',
                'fecha' => '2026-12-01',
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $content = $response->getContent();

        self::assertNotFalse($content);

        $result = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($result);
        self::assertFalse($result['success']);
    }

    public function testRechazaLaPeticionSinTipoDeReserva(): void
    {
        $this->client->request(
            'GET',
            '/api/catalogo/get/horas-disponibles',
            [
                'fecha' => '2026-12-01',
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $content = $response->getContent();

        self::assertNotFalse($content);

        $result = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($result);
        self::assertFalse($result['success']);
    }

    public function testRechazaFormatoDeFechaNoValido(): void
    {
        $this->client->request(
            'GET',
            '/api/catalogo/get/horas-disponibles',
            [
                'tipoReserva' => 'RESERVA_FINGUER',
                'fecha' => 'fecha-invalida',
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $content = $response->getContent();

        self::assertNotFalse($content);

        $result = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($result);
        self::assertFalse($result['success']);
    }
}
