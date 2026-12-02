<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Reserva;

use App\Domain\Catalogo\Rules\ReglasReserva;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Infrastructure\Persistence\Database\Tables;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use Symfony\Component\HttpFoundation\Response;
use Tests\Integration\HttpIntegrationTestCase;

final class CrearReservaControllerTest extends HttpIntegrationTestCase
{
    private const ENDPOINT = '/api/reserva/post/alta-reserva';

    public function testCrearReservaPersisteReservaYLineasSinAutenticacion(): void
    {
        $session = $this->crearSession();
        $usuarioUuid = $this->crearUsuario();

        $this->crearCarrito($session);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            $this->crearPayloadReserva(
                $session,
                $usuarioUuid->toString(),
            ),
        );

        self::assertSame(
            Response::HTTP_CREATED,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(true, $response['success'] ?? null);
        self::assertSame(
            'Reserva creada correctamente.',
            $response['message'] ?? null,
        );

        $data = $response['data'] ?? null;

        self::assertIsArray($data);
        self::assertArrayHasKey('reserva_id', $data);
        self::assertArrayHasKey('localizador', $data);

        $reservaId = (int) $data['reserva_id'];
        $localizador = (string) $data['localizador'];

        self::assertGreaterThan(0, $reservaId);
        self::assertSame(
            'INT'.strtoupper(substr($session, -10)),
            $localizador,
        );

        self::assertIsNumeric($data['subtotal'] ?? null);
        self::assertIsNumeric($data['iva'] ?? null);
        self::assertIsNumeric($data['total'] ?? null);

        $reserva = $this->connection->fetchAssociative(
            'SELECT id, localizador
             FROM parking_reservas
             WHERE id = :id',
            ['id' => $reservaId],
        );

        self::assertIsArray($reserva);
        self::assertSame($localizador, $reserva['localizador']);

        $codigosServicios = $this->connection->fetchFirstColumn(
            sprintf(
                <<<'SQL'
                    SELECT catalogo.codigo
                    FROM parking_reservas_servicios reserva_servicio
                    INNER JOIN %s catalogo
                        ON catalogo.id = reserva_servicio.servicio_id
                    WHERE reserva_servicio.reserva_id = :reserva_id
                    SQL,
                Tables::SERVICIOS_CATALOGO,
            ),
            ['reserva_id' => $reservaId],
        );

        self::assertNotEmpty($codigosServicios);
        self::assertContains('RESERVA_FINGUER', $codigosServicios);
    }

    public function testJsonMalformadoDevuelve400(): void
    {
        $this->client->request(
            'POST',
            self::ENDPOINT,
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{',
        );

        self::assertSame(
            Response::HTTP_BAD_REQUEST,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(false, $response['success'] ?? null);
    }

    public function testDatosObligatoriosAusentesDevuelven422(): void
    {
        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            [],
        );

        self::assertSame(
            Response::HTTP_UNPROCESSABLE_ENTITY,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(false, $response['success'] ?? null);
        self::assertIsArray($response['errors'] ?? null);
        self::assertArrayHasKey('session', $response['errors']);
        self::assertArrayHasKey('usuario_uuid', $response['errors']);
    }

    public function testCarritoInexistenteDevuelve400(): void
    {
        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            $this->crearPayloadReserva(
                $this->crearSession(),
                UsuarioUuid::generate()->toString(),
            ),
        );

        self::assertSame(
            Response::HTTP_BAD_REQUEST,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(false, $response['success'] ?? null);
        self::assertSame(
            'Carrito no encontrado para esta sesión',
            $response['message'] ?? null,
        );
    }

    public function testUsuarioInexistenteDevuelve400(): void
    {
        $session = $this->crearSession();

        $this->crearCarrito($session);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            $this->crearPayloadReserva(
                $session,
                UsuarioUuid::generate()->toString(),
            ),
        );

        self::assertSame(
            Response::HTTP_BAD_REQUEST,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(false, $response['success'] ?? null);
        self::assertSame(
            'Usuario no encontrado o no activo',
            $response['message'] ?? null,
        );
    }

    public function testUsuarioBloqueadoDevuelve400(): void
    {
        $session = $this->crearSession();
        $usuarioUuid = $this->crearUsuario(bloqueado: true);

        $this->crearCarrito($session);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            $this->crearPayloadReserva(
                $session,
                $usuarioUuid->toString(),
            ),
        );

        self::assertSame(
            Response::HTTP_BAD_REQUEST,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(false, $response['success'] ?? null);
        self::assertSame(
            'Usuario no encontrado o no activo',
            $response['message'] ?? null,
        );
    }

    public function testServicioInactivoDevuelve400(): void
    {
        $session = $this->crearSession();
        $usuarioUuid = $this->crearUsuario();

        $this->crearCarrito($session);

        $sql = sprintf(
            'UPDATE %s SET activo = 0 WHERE codigo = :codigo',
            Tables::SERVICIOS_CATALOGO,
        );

        $affectedRows = $this->connection->executeStatement(
            $sql,
            ['codigo' => 'RESERVA_FINGUER'],
        );

        self::assertSame(1, $affectedRows);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            $this->crearPayloadReserva(
                $session,
                $usuarioUuid->toString(),
            ),
        );

        self::assertSame(
            Response::HTTP_BAD_REQUEST,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(false, $response['success'] ?? null);
        self::assertSame(
            'Servicio no encontrado en catálogo',
            $response['message'] ?? null,
        );
    }

    private function crearUsuario(bool $bloqueado = false): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            uuid: $uuid,
            email: Email::fromString(
                'integration_'.bin2hex(random_bytes(8)).'@finguer-test.com',
            ),
        );

        if ($bloqueado) {
            $usuario = $usuario->bloquear();
        }

        $repository = static::getContainer()->get(
            DbalUsuarioRepository::class,
        );

        self::assertInstanceOf(
            DbalUsuarioRepository::class,
            $repository,
        );

        $repository->save($usuario);

        return $uuid;
    }

    private function crearCarrito(string $session): void
    {
        $this->client->jsonRequest(
            'POST',
            '/api/carrito/post',
            $this->crearPayloadCarrito($session),
        );

        self::assertSame(
            Response::HTTP_OK,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertSame(true, $response['success'] ?? null);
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
    private function crearPayloadCarrito(string $session): array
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

    /**
     * @return array{
     *     session: string,
     *     usuario_uuid: string,
     *     localizador: string,
     *     vehiculo: string,
     *     matricula: string,
     *     vuelo: string,
     *     numeroPersonas: string
     * }
     */
    private function crearPayloadReserva(
        string $session,
        string $usuarioUuid,
    ): array {
        return [
            'session' => $session,
            'usuario_uuid' => $usuarioUuid,
            'localizador' => 'INT'.strtoupper(substr($session, -10)),
            'vehiculo' => 'Seat Ibiza',
            'matricula' => '1234ABC',
            'vuelo' => 'IB1234',
            'numeroPersonas' => '2',
        ];
    }

    private function crearSession(): string
    {
        return 'integration-'.bin2hex(random_bytes(8));
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(): array
    {
        $content = $this->client->getResponse()->getContent();

        self::assertIsString($content);

        $data = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }
}
