<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Carrito;

use App\Domain\Catalogo\Rules\ReglasReserva;
use Tests\Integration\HttpIntegrationTestCase;

final class ObtenerCarritoControllerTest extends HttpIntegrationTestCase
{
    public function testObtieneCarritoCorrectamente(): void
    {
        $session = 'integration-'.bin2hex(random_bytes(8));

        $timezone = new \DateTimeZone(ReglasReserva::TIMEZONE);

        $entrada = (new \DateTimeImmutable('+5 days', $timezone))
            ->setTime(10, 0);

        $salida = $entrada->modify('+2 days');

        while (
            ReglasReserva::esFechaNoDisponible($entrada)
            || ReglasReserva::esFechaNoDisponible($salida)
        ) {
            $entrada = $entrada->modify('+1 day');
            $salida = $entrada->modify('+2 days');
        }

        $payload = [
            'session' => $session,
            'tipoReserva' => 'RESERVA_FINGUER',
            'limpieza' => '0',
            'seguroCancelacion' => 0,
            'fechaEntrada' => $entrada->format('Y-m-d H:i:s'),
            'fechaSalida' => $salida->format('Y-m-d H:i:s'),
        ];

        // Primero guardamos el carrito mediante el endpoint real.
        $this->client->jsonRequest(
            'POST',
            '/api/carrito/post',
            $payload,
        );

        self::assertSame(
            200,
            $this->client->getResponse()->getStatusCode(),
            'No se pudo preparar el carrito para la prueba.',
        );

        // Después lo recuperamos desde MariaDB mediante el endpoint GET.
        $this->client->request(
            'GET',
            '/api/carrito/get',
            ['session' => $session],
        );

        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());

        $data = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertTrue($data['success']);
        self::assertSame($session, $data['data']['session']);

        self::assertIsNumeric($data['data']['subtotal']);
        self::assertIsNumeric($data['data']['iva_total']);
        self::assertIsNumeric($data['data']['total']);

        self::assertEqualsWithDelta(
            (float) $data['data']['subtotal']
                + (float) $data['data']['iva_total'],
            (float) $data['data']['total'],
            0.01,
        );

        self::assertNotEmpty($data['data']['hash']);
        self::assertSame(2, $data['data']['snapshot']['diasReserva']);
        self::assertNotEmpty($data['data']['snapshot']['lineas']);
    }
}
