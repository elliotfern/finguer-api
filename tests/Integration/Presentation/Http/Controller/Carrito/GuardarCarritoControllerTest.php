<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Carrito;

use App\Domain\Catalogo\Rules\ReglasReserva;
use Tests\Integration\HttpIntegrationTestCase;

final class GuardarCarritoControllerTest extends HttpIntegrationTestCase
{
    public function testGuardaCarritoCorrectamente(): void
    {
        $session = 'integration-'.bin2hex(random_bytes(8));
        $payload = $this->crearPayload($session);

        $this->client->jsonRequest(
            'POST',
            '/api/carrito/post',
            $payload,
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
        self::assertSame(
            'Carrito guardado correctamente.',
            $data['message'],
        );

        self::assertSame(2, $data['data']['diasReserva']);
        self::assertNotEmpty($data['data']['lineas']);
        self::assertNotEmpty($data['data']['hash']);

        self::assertIsNumeric($data['data']['subtotal']);
        self::assertIsNumeric($data['data']['iva_total']);
        self::assertIsNumeric($data['data']['total']);

        self::assertEquals(
            $data['data']['subtotal'] + $data['data']['iva_total'],
            $data['data']['total'],
        );
    }

    /**
     * @return array{
     *     session: string,
     *     tipoReserva: string,
     *     limpieza: string,
     *     seguroCancelacion: int,
     *     fechaEntrada: string,
     *     fechaSalida: string
     * }
     */
    private function crearPayload(string $session): array
    {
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

        return [
            'session' => $session,
            'tipoReserva' => 'RESERVA_FINGUER',
            'limpieza' => '0',
            'seguroCancelacion' => 0,
            'fechaEntrada' => $entrada->format('Y-m-d H:i:s'),
            'fechaSalida' => $salida->format('Y-m-d H:i:s'),
        ];
    }
}
