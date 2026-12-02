<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Reserva;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Rol;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class CrearReservaAnualControllerTest extends HttpIntegrationTestCase
{
    private const ENDPOINT = '/api/reserva/post/alta-reserva-anual';

    public function testAdministradorCreaReservaAnualCorrectamente(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);
        $this->enviarPeticion($this->payload($uuid));

        self::assertResponseStatusCodeSame(201);

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame(
            'Reserva creada correctamente',
            $response['message'],
        );
        self::assertArrayHasKey('localizador', $response['data']);

        $localizador = $response['data']['localizador'];

        self::assertIsString($localizador);
        self::assertNotEmpty($localizador);

        $reserva = $this->obtenerReserva($localizador);

        self::assertSame('anual', $reserva['estado']);
        self::assertSame('3', (string) $reserva['tipo']);
        self::assertSame('5', (string) $reserva['canal']);
        self::assertSame('2027-08-08 11:00:00', $reserva['entrada_prevista']);
        self::assertSame('2027-08-12 11:00:00', $reserva['salida_prevista']);
        self::assertSame('Volkswagen Golf', $reserva['vehiculo']);
        self::assertSame('5678DEF', $reserva['matricula']);
        self::assertSame('VY1234', $reserva['vuelo']);
        self::assertSame('Reserva anual de integración', $reserva['notas']);
    }

    public function testUsuarioInexistenteDevuelve400(): void
    {
        $uuid = UsuarioUuid::generate();

        $adminUuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($adminUuid);
        $this->enviarPeticion($this->payload($uuid));

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('Usuario no existe', $response['message']);
    }

    public function testDatosObligatoriosInvalidosDevuelven422(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $payload = $this->payload($uuid);
        unset($payload['diaEntrada']);

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(422);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertNotEmpty($response['errors']);
    }

    public function testFormatoDeEntradaInvalidoDevuelve400(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $payload = $this->payload($uuid);

        $payload['horaEntrada'] = 'ab:cd';

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'Formato de entrada inválido',
            $response['message'],
        );
    }

    public function testSalidaAnteriorAEntradaDevuelve400(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $payload = $this->payload($uuid);
        $payload['diaSalida'] = '2027-08-07';
        $payload['horaSalida'] = '10:00';

        $this->enviarPeticion($payload);

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'La salida debe ser posterior a la entrada',
            $response['message'],
        );
    }

    public function testJsonMalformadoDevuelve400(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $this->client->request(
            'POST',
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
        $uuid = UsuarioUuid::generate();

        $this->enviarPeticion($this->payload($uuid));

        self::assertResponseStatusCodeSame(401);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
    }

    public function testUsuarioClienteNoPuedeCrearReservaAnualDevuelve403(): void
    {
        $uuid = $this->crearUsuario(Rol::Cliente);

        $this->autenticarUsuario($uuid);
        $this->enviarPeticion($this->payload($uuid));

        self::assertResponseStatusCodeSame(403);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('No autorizado', $response['message']);
    }

    /**
     * @return array<string, mixed>
     */
    private function payload(UsuarioUuid $uuid): array
    {
        return [
            'usuario_uuid' => $uuid->toString(),
            'diaEntrada' => '2027-08-08',
            'horaEntrada' => '11:00',
            'diaSalida' => '2027-08-12',
            'horaSalida' => '11:00',
            'vehiculo' => 'Volkswagen Golf',
            'matricula' => '5678DEF',
            'vuelo' => 'VY1234',
            'notes' => 'Reserva anual de integración',
        ];
    }

    private function crearUsuario(Rol $rol): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            uuid: $uuid,
            email: Email::fromString(
                'crear_anual_'.bin2hex(random_bytes(8)).'@finguer-test.com',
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

    /**
     * @return array<string, mixed>
     */
    private function obtenerReserva(string $localizador): array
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
                vuelo,
                notas
            FROM parking_reservas
            WHERE localizador = :localizador',
            ['localizador' => $localizador],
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
            'POST',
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
