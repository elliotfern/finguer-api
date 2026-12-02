<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ListarUsuariosControllerTest extends HttpIntegrationTestCase
{
    public function testAdministradorPuedeListarUsuarios(): void
    {
        $adminUuid = UsuarioUuid::generate();
        $this->crearUsuario($adminUuid, 'admin', 'admin');

        $usuarioUuid = UsuarioUuid::generate();
        $email = $this->crearUsuario(
            $usuarioUuid,
            'cliente',
            'cliente_listado',
        );

        $this->autenticar($adminUuid);

        $this->client->request(
            'GET',
            '/api/usuaris/get',
            [
                'role' => 'cliente',
                'q' => $email,
            ],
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
        self::assertSame(1, $result['data']['total']);
        self::assertTrue($result['data']['hasRows']);
        self::assertCount(1, $result['data']['rows']);

        $row = $result['data']['rows'][0];

        self::assertSame($usuarioUuid->toString(), $row['uuid']);
        self::assertSame($email, $row['email']);
        self::assertSame('cliente', $row['tipo_rol']);
        self::assertSame('', $row['nombre']);
        self::assertSame('', $row['telefono']);
        self::assertArrayHasKey('createdAt', $row);
    }

    public function testTrabajadorNoPuedeListarUsuarios(): void
    {
        $trabajadorUuid = UsuarioUuid::generate();

        $this->crearUsuario(
            $trabajadorUuid,
            'trabajador',
            'trabajador_listado',
        );

        $this->autenticar($trabajadorUuid);

        $this->client->request('GET', '/api/usuaris/get');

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

    public function testUsuarioNoAutenticadoNoPuedeListarUsuarios(): void
    {
        $this->client->request('GET', '/api/usuaris/get');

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

    private function crearUsuario(
        UsuarioUuid $uuid,
        string $rol,
        string $identificador,
    ): string {
        $email = $identificador.'_'.bin2hex(random_bytes(6)).'@finguer-test.com';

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

        return $email;
    }

    private function autenticar(UsuarioUuid $uuid): void
    {
        $jwtService = static::getContainer()->get(JwtTokenService::class);

        self::assertInstanceOf(JwtTokenService::class, $jwtService);

        $now = time();

        $token = $jwtService->generate([
            'sub' => $uuid->toString(),
            'iat' => $now,
            'exp' => $now + 3600,
        ]);

        $this->client->getCookieJar()->set(
            new Cookie(
                'token',
                $token,
                $now + 3600,
                '/',
                '',
                false,
                true,
            ),
        );

    }
}
