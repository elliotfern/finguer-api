<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class CrearUsuarioControllerTest extends HttpIntegrationTestCase
{
    public function testAdministradorCreaUsuarioYPerfilCorrectamente(): void
    {
        $this->crearUsuarioAutenticado('admin');

        $email = $this->emailAleatorio();

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/post',
            [
                'email' => $email,
                'nombre' => 'Maria Garcia',
                'telefono' => '600123456',
                'locale' => 'es',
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
        self::assertNotEmpty($result['data']['usuario_uuid_hex']);
        self::assertSame(32, strlen($result['data']['usuario_uuid_hex']));

        $repository = static::getContainer()->get(
            UsuarioRepositoryInterface::class,
        );

        self::assertInstanceOf(
            UsuarioRepositoryInterface::class,
            $repository,
        );

        $usuario = $repository->findByEmail(
            Email::fromString($email),
        );

        self::assertInstanceOf(Usuario::class, $usuario);

        $perfil = $repository->findPerfilByUuid($usuario->uuid());

        self::assertInstanceOf(Perfil::class, $perfil);
        self::assertSame('Maria Garcia', $perfil->nombre()->value());
        self::assertSame('600123456', $perfil->telefono()?->value());
    }

    public function testSinAutenticacionDevuelve401(): void
    {
        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/post',
            $this->datosValidos(),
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
        self::assertNull($result['data']);
    }

    public function testTrabajadorSinPermisosDevuelve403(): void
    {
        $this->crearUsuarioAutenticado('trabajador');

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/post',
            $this->datosValidos(),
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
        self::assertNull($result['data']);
    }

    public function testEmailDuplicadoDevuelve409(): void
    {
        $this->crearUsuarioAutenticado('admin');

        $email = $this->emailAleatorio();

        $uuid = UsuarioUuid::generate();

        $this->connection->insert(
            'usuarios',
            [
                'uuid' => $uuid->toBytes(),
                'email' => $email,
                'estado' => 'activo',
                'password' => null,
                'tipo_rol' => 'cliente',
                'locale' => 'es',
            ],
        );

        $datos = $this->datosValidos();
        $datos['email'] = $email;

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/post',
            $datos,
        );

        $response = $this->client->getResponse();

        self::assertSame(409, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertArrayHasKey('email', $result['errors']);
        self::assertNull($result['data']);
    }

    public function testDatosInvalidosDevuelven422(): void
    {
        $this->crearUsuarioAutenticado('admin');

        $datos = $this->datosValidos();
        unset($datos['telefono']);

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/post',
            $datos,
        );

        $response = $this->client->getResponse();

        self::assertSame(422, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertNotEmpty($result['errors']);
    }

    public function testJsonInvalidoDevuelve400(): void
    {
        $this->crearUsuarioAutenticado('admin');

        $this->client->request(
            'POST',
            '/api/usuaris/post',
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            content: '{"email":',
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
        self::assertNull($result['data']);
    }

    /**
     * @return array<string, string>
     */
    private function datosValidos(): array
    {
        return [
            'email' => $this->emailAleatorio(),
            'nombre' => 'Maria Garcia',
            'telefono' => '600123456',
            'locale' => 'es',
        ];
    }

    private function emailAleatorio(): string
    {
        return 'crear_'.bin2hex(random_bytes(8)).'@finguer-test.com';
    }

    private function crearUsuarioAutenticado(string $rol): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $email = 'crear_auth_'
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
