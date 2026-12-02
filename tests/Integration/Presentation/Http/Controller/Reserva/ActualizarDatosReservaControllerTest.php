<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Reserva;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Rol;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ActualizarDatosReservaControllerTest extends HttpIntegrationTestCase
{
    private const ENDPOINT = '/api/reserva/put/actualizar-reserva';

    public function testAdministradorActualizaReservaCorrectamente(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion($this->payload($reservaId));

        self::assertResponseIsSuccessful();

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame(
            'Reserva actualizada correctamente',
            $response['message'],
        );
        self::assertArrayHasKey('localizador', $response['data']);

        $reserva = $this->obtenerReserva($reservaId);

        self::assertSame('pendiente', $reserva['estado']);
        self::assertSame('2', (string) $reserva['tipo']);
        self::assertSame('2', (string) $reserva['canal']);
        self::assertSame('2027-08-08 11:00:00', $reserva['entrada_prevista']);
        self::assertSame('2027-08-12 11:00:00', $reserva['salida_prevista']);
        self::assertSame('Volkswagen Golf', $reserva['vehiculo']);
        self::assertSame('5678DEF', $reserva['matricula']);
        self::assertSame(3, (int) $reserva['personas']);
        self::assertSame('VY1234', $reserva['vuelo']);
        self::assertSame('Actualización de integración', $reserva['notas']);
    }

    public function testReservaInexistenteDevuelve404(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion($this->payload(999999999));

        self::assertResponseStatusCodeSame(404);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('Reserva no encontrada', $response['message']);
    }

    public function testReservaFacturadaNoPuedeCambiarDeEstado(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->crearFactura($reservaId, $uuid);
        $this->autenticarUsuario($uuid);

        $payload = $this->payload($reservaId);
        $payload['estado'] = 'pagada';

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(409);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'No se puede cambiar el estado de una reserva con factura emitida',
            $response['message'],
        );
        self::assertSame($reservaId, $response['errors']['id']);

        $reserva = $this->obtenerReserva($reservaId);

        self::assertSame('pendiente', $reserva['estado']);
    }

    public function testReservaFacturadaPuedeActualizarDatosSiMantieneEstado(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->crearFactura($reservaId, $uuid);
        $this->autenticarUsuario($uuid);

        $this->enviarPeticion($this->payload($reservaId));

        self::assertResponseIsSuccessful();

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);

        $reserva = $this->obtenerReserva($reservaId);

        self::assertSame('pendiente', $reserva['estado']);
        self::assertSame('Volkswagen Golf', $reserva['vehiculo']);
        self::assertSame('5678DEF', $reserva['matricula']);
    }

    public function testTipoNoValidoDevuelve422(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $payload = $this->payload($reservaId);
        $payload['tipo'] = '4';

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(422);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertNotEmpty($response['errors']);
    }

    public function testCanalNoValidoDevuelve422(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $payload = $this->payload($reservaId);
        $payload['canal'] = '3';

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(422);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertNotEmpty($response['errors']);
    }

    public function testEstadoNoValidoDevuelve422(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $payload = $this->payload($reservaId);
        $payload['estado'] = 'desconocido';

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(422);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertNotEmpty($response['errors']);
    }

    public function testJsonMalformadoDevuelve400(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $this->client->request(
            'PUT',
            self::ENDPOINT,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: '{',
        );

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
    }

    public function testUsuarioNoAutenticadoDevuelve401(): void
    {
        $this->enviarPeticion($this->payload(1));

        self::assertResponseStatusCodeSame(401);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
    }

    public function testUsuarioClienteNoPuedeActualizarReservaDevuelve403(): void
    {
        $uuid = $this->crearUsuario(Rol::Cliente);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion($this->payload(1));

        self::assertResponseStatusCodeSame(403);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('No autorizado', $response['message']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(int $reservaId): array
    {
        return [
            'id' => $reservaId,
            'estado' => 'pendiente',
            'tipo' => '2',
            'canal' => '2',
            'entrada_prevista' => '2027-08-08 11:00:00',
            'salida_prevista' => '2027-08-12 11:00:00',
            'vehiculo' => 'Volkswagen Golf',
            'matricula' => '5678DEF',
            'personas' => 3,
            'vuelo' => 'VY1234',
            'notas' => 'Actualización de integración',
        ];
    }

    private function crearUsuario(Rol $rol): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            uuid: $uuid,
            email: Email::fromString(
                'actualizar_'.bin2hex(random_bytes(8)).'@finguer-test.com',
            ),
            rol: $rol,
        );

        $repository = static::getContainer()->get(
            DbalUsuarioRepository::class,
        );

        self::assertInstanceOf(DbalUsuarioRepository::class, $repository);

        $repository->save($usuario);

        return $uuid;
    }

    private function crearReserva(UsuarioUuid $uuid): int
    {
        $reserva = Reserva::crear(
            usuarioUuid: $uuid,
            localizador: 'INT'.strtoupper(bin2hex(random_bytes(5))),
            entradaPrevista: new \DateTimeImmutable('2027-08-07 10:00:00'),
            salidaPrevista: new \DateTimeImmutable('2027-08-11 10:00:00'),
            subtotalCalculado: 100.0,
            ivaCalculado: 21.0,
            totalCalculado: 121.0,
            vehiculo: 'Seat Ibiza',
            matricula: '1234ABC',
            personas: 2,
            tipo: TipoReserva::FinguerClass,
            vuelo: 'IB1234',
            lineas: [],
        );

        $repository = static::getContainer()->get(
            DbalReservaRepository::class,
        );

        self::assertInstanceOf(DbalReservaRepository::class, $repository);

        $guardada = $repository->save($reserva);

        $id = $guardada->id();

        self::assertNotNull($id);

        return $id;
    }

    private function crearFactura(
        int $reservaId,
        UsuarioUuid $uuid,
    ): void {
        $this->connection->insert(
            'facturas',
            [
                'reserva_id' => $reservaId,
                'usuario_uuid' => $uuid->toBytes(),
                'numero' => 'TEST-'.strtoupper(bin2hex(random_bytes(4))),
                'serie' => 'TEST',
                'emisor_id' => 1,
                'emisor_nombre_legal' => 'Empresa de pruebas',
                'emisor_nif' => 'B12345678',
                'emisor_direccion' => 'Calle de pruebas, 1',
                'emisor_cp' => '08001',
                'emisor_ciudad' => 'Barcelona',
                'emisor_pais' => 'España',
                'fecha_emision' => '2027-08-07 10:00:00',
                'subtotal' => 100,
                'impuesto_total' => 21,
                'total' => 121,
                'facturar_a_nombre' => 'Cliente de pruebas',
                'facturar_a_email' => 'factura@finguer-test.com',
            ],
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerReserva(int $reservaId): array
    {
        $reserva = $this->connection->fetchAssociative(
            'SELECT
                estado,
                tipo,
                canal,
                entrada_prevista,
                salida_prevista,
                vehiculo,
                matricula,
                personas,
                vuelo,
                notas
            FROM parking_reservas
            WHERE id = :id',
            ['id' => $reservaId],
        );

        self::assertIsArray($reserva);

        /* @var array<string, mixed> $reserva */
        return $reserva;
    }

    private function autenticarUsuario(UsuarioUuid $uuid): void
    {
        $jwtService = static::getContainer()->get(JwtTokenService::class);

        self::assertInstanceOf(JwtTokenService::class, $jwtService);

        $issuedAt = time();
        $expiration = $issuedAt + 3600;

        $token = $jwtService->generate([
            'sub' => $uuid->toString(),
            'iat' => $issuedAt,
            'exp' => $expiration,
        ]);

        $this->client->getCookieJar()->set(new Cookie(
            'token',
            $token,
            $expiration,
            '/',
            '',
            false,
            true,
        ));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function enviarPeticion(array $payload): void
    {
        $this->client->request(
            'PUT',
            self::ENDPOINT,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(): array
    {
        $content = $this->client->getResponse()->getContent();

        self::assertIsString($content);

        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }
}
