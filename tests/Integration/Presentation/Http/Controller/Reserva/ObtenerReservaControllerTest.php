<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Reserva;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\ValueObjects\DireccionPostal;
use App\Domain\Usuario\ValueObjects\NombreCompleto;
use App\Domain\Usuario\ValueObjects\Telefono;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ObtenerReservaControllerTest extends HttpIntegrationTestCase
{
    public function testUsuarioAutenticadoObtieneReservaConDatosDelPerfil(): void
    {
        [$uuid, $reservaId] = $this->crearReservaConUsuario();

        $this->autenticarUsuario($uuid);

        $this->client->request(
            'GET',
            '/api/reserva/get/reservaId?id='.$reservaId,
        );

        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertTrue($result['success']);
        self::assertSame(
            'Datos obtenidos correctamente.',
            $result['message'],
        );

        $data = $result['data'];

        self::assertSame($reservaId, $data['id']);
        self::assertSame('0708261234', $data['localizador']);
        self::assertSame($uuid->toString(), $data['usuario_uuid']);
        self::assertSame('Maria Garcia', $data['nombre']);
        self::assertSame('+34600111222', $data['telefono']);
        self::assertSame('Seat Ibiza', $data['vehiculo']);
        self::assertSame('1234ABC', $data['matricula']);
        self::assertSame('IB1234', $data['vuelo']);

        self::assertEquals(121.0, $data['total_calculado']);

    }

    public function testDevuelve400CuandoFaltaElId(): void
    {
        $uuid = $this->crearUsuario();
        $this->autenticarUsuario($uuid);

        $this->client->request(
            'GET',
            '/api/reserva/get/reservaId',
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertSame('Parámetro id inválido', $result['message']);
    }

    public function testDevuelve400CuandoElIdEsInvalido(): void
    {
        $uuid = $this->crearUsuario();
        $this->autenticarUsuario($uuid);

        $this->client->request(
            'GET',
            '/api/reserva/get/reservaId?id=abc',
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertSame('Parámetro id inválido', $result['message']);
    }

    public function testDevuelve404CuandoLaReservaNoExiste(): void
    {
        $uuid = $this->crearUsuario();
        $this->autenticarUsuario($uuid);

        $this->client->request(
            'GET',
            '/api/reserva/get/reservaId?id=999999999',
        );

        $response = $this->client->getResponse();

        self::assertSame(404, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertSame('Reserva no encontrada', $result['message']);
    }

    public function testSinAutenticacionDevuelve401(): void
    {
        $this->client->request(
            'GET',
            '/api/reserva/get/reservaId?id=1',
        );

        $response = $this->client->getResponse();

        self::assertSame(401, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertSame(
            'Es necesario iniciar sesión para realizar esta operación.',
            $result['message'],
        );
    }

    private function crearUsuario(): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => 'reserva_'.bin2hex(random_bytes(8)).'@finguer-test.com',
            'estado' => 'activo',
            'password' => null,
            'tipo_rol' => 'cliente',
            'locale' => 'es',
        ]);

        return $uuid;
    }

    /**
     * @return array{UsuarioUuid, int}
     */
    private function crearReservaConUsuario(): array
    {
        $uuid = $this->crearUsuario();

        $usuarioRepository = static::getContainer()->get(
            DbalUsuarioRepository::class,
        );

        self::assertInstanceOf(
            DbalUsuarioRepository::class,
            $usuarioRepository,
        );

        $usuarioRepository->savePerfil(
            Perfil::create(
                $uuid,
                NombreCompleto::fromString('Maria Garcia'),
                Telefono::fromString('+34600111222'),
                null,
                null,
                DireccionPostal::create(null, null, null),
            ),
        );

        $reservaRepository = static::getContainer()->get(
            DbalReservaRepository::class,
        );

        self::assertInstanceOf(
            DbalReservaRepository::class,
            $reservaRepository,
        );

        $reserva = Reserva::crear(
            usuarioUuid: $uuid,
            localizador: '0708261234',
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

        $guardada = $reservaRepository->save($reserva);

        self::assertNotNull($guardada->id());

        return [$uuid, $guardada->id()];
    }

    private function autenticarUsuario(UsuarioUuid $uuid): void
    {
        $jwtService = static::getContainer()->get(
            JwtTokenService::class,
        );

        self::assertInstanceOf(JwtTokenService::class, $jwtService);

        $issuedAt = time();
        $expiration = $issuedAt + 3600;

        $token = $jwtService->generate([
            'sub' => $uuid->toString(),
            'iat' => $issuedAt,
            'exp' => $expiration,
        ]);

        $this->client->getCookieJar()->set(
            new Cookie(
                'token',
                $token,
                $expiration,
                '/',
                '',
                false,
                true,
            ),
        );
    }
}
