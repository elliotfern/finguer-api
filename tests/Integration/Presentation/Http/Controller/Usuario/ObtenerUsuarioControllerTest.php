<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ObtenerUsuarioControllerTest extends HttpIntegrationTestCase
{
    public function testAdministradorObtieneUsuarioCorrectamente(): void
    {
        $uuid = $this->crearUsuarioAutenticado('admin');

        $this->client->request(
            'GET',
            '/api/usuaris/get/'.$uuid->toString(),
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

        self::assertSame($uuid->toString(), $data['uuid']);
        self::assertSame('activo', $data['estado']);
        self::assertSame('admin', $data['tipo_rol']);
        self::assertSame('es', $data['locale']);

        self::assertArrayHasKey('nombre', $data);
        self::assertArrayHasKey('email', $data);
        self::assertArrayHasKey('empresa', $data);
        self::assertArrayHasKey('nif', $data);
        self::assertArrayHasKey('direccion', $data);
        self::assertArrayHasKey('ciudad', $data);
        self::assertArrayHasKey('codigo_postal', $data);
        self::assertArrayHasKey('pais', $data);
        self::assertArrayHasKey('telefono', $data);
        self::assertArrayHasKey('createdAt', $data);
        self::assertArrayHasKey('updatedAt', $data);

        self::assertSame('', $data['nombre']);
        self::assertNull($data['empresa']);
        self::assertNull($data['nif']);
        self::assertNull($data['direccion']);
        self::assertNull($data['ciudad']);
        self::assertNull($data['codigo_postal']);
        self::assertNull($data['pais']);
        self::assertNull($data['telefono']);
    }

    public function testUuidInexistenteDevuelve404(): void
    {
        $this->crearUsuarioAutenticado('admin');

        $uuidInexistente = UsuarioUuid::generate();

        $this->client->request(
            'GET',
            '/api/usuaris/get/'.$uuidInexistente->toString(),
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
        self::assertSame(
            'Usuario no encontrado',
            $result['message'],
        );
        self::assertNull($result['data']);
    }

    public function testUuidInvalidoDevuelve400(): void
    {
        $this->crearUsuarioAutenticado('admin');

        $this->client->request(
            'GET',
            '/api/usuaris/get/uuid-invalido',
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
        self::assertSame('UUID inválido', $result['message']);
        self::assertNull($result['data']);
    }

    public function testTrabajadorSinPermisosDevuelve403(): void
    {
        $uuid = $this->crearUsuarioAutenticado('trabajador');

        $this->client->request(
            'GET',
            '/api/usuaris/get/'.$uuid->toString(),
        );

        $response = $this->client->getResponse();

        self::assertSame(403, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertSame(
            'No tienes permisos para realizar esta operación.',
            $result['message'],
        );
    }

    public function testSinAutenticacionDevuelve401(): void
    {
        $uuid = UsuarioUuid::generate();

        $this->client->request(
            'GET',
            '/api/usuaris/get/'.$uuid->toString(),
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

    private function crearUsuarioAutenticado(
        string $rol,
    ): UsuarioUuid {
        $uuid = UsuarioUuid::generate();

        $email = 'obtener_'
            .bin2hex(random_bytes(8))
            .'@finguer-test.com';

        $this->connection->insert(
            'usuarios',
            [
                'uuid' => $uuid->toBytes(),
                'email' => $email,
                'estado' => 'activo',
                'password' => null,
                'tipo_rol' => $rol,
                'locale' => 'es',
            ],
        );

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

        return $uuid;
    }
}
