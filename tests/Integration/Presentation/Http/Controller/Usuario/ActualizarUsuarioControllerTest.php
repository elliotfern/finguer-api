<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ActualizarUsuarioControllerTest extends HttpIntegrationTestCase
{
    public function testActualizaEmailYPerfil(): void
    {
        $this->autenticarComoAdmin();

        $uuid = $this->crearUsuario('usuario-original');
        $this->crearPerfil($uuid);

        $nuevoEmail = $this->emailAleatorio('actualizado');

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => $uuid->toString(),
                'email' => $nuevoEmail,
                'nombre' => 'Nombre actualizado',
                'telefono' => '600123456',
            ],
        );

        self::assertResponseIsSuccessful();

        $response = $this->obtenerRespuesta();

        self::assertTrue($response['success']);
        self::assertSame(
            str_replace('-', '', $uuid->toString()),
            $response['data']['usuario_uuid_hex'],
        );

        $usuario = $this->connection->fetchAssociative(
            'SELECT email FROM usuarios WHERE uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($usuario);
        self::assertSame($nuevoEmail, $usuario['email']);

        $perfil = $this->connection->fetchAssociative(
            'SELECT nombre, telefono FROM usuarios_perfil WHERE usuario_uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($perfil);
        self::assertSame('Nombre actualizado', $perfil['nombre']);
        self::assertSame('600123456', $perfil['telefono']);
    }

    public function testDevuelve401CuandoNoHayAutenticacion(): void
    {
        $uuid = $this->crearUsuario('sin-autenticacion');

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => $uuid->toString(),
                'email' => $this->emailAleatorio('sin-auth'),
            ],
        );

        self::assertResponseStatusCodeSame(401);

        $response = $this->obtenerRespuesta();

        self::assertFalse($response['success']);
        self::assertNull($response['data']);
    }

    public function testDevuelve404CuandoElUsuarioNoExiste(): void
    {
        $this->autenticarComoAdmin();

        $uuid = UsuarioUuid::generate();

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => $uuid->toString(),
                'email' => $this->emailAleatorio('inexistente'),
            ],
        );

        self::assertResponseStatusCodeSame(404);

        $response = $this->obtenerRespuesta();

        self::assertFalse($response['success']);
        self::assertNull($response['data']);
    }

    public function testDevuelve409CuandoElEmailYaPerteneceAOtroUsuario(): void
    {
        $this->autenticarComoAdmin();

        $uuid = $this->crearUsuario('usuario-duplicado');
        $otroUuid = $this->crearUsuario('otro-usuario');

        $usuarioOriginal = $this->connection->fetchAssociative(
            'SELECT HEX(uuid) AS uuid_hex, email FROM usuarios WHERE uuid = ?',
            [$uuid->toBytes()],
        );

        $otroUsuario = $this->connection->fetchAssociative(
            'SELECT HEX(uuid) AS uuid_hex, email FROM usuarios WHERE uuid = ?',
            [$otroUuid->toBytes()],
        );

        self::assertIsArray($usuarioOriginal);
        self::assertIsArray($otroUsuario);

        self::assertNotSame(
            $usuarioOriginal['uuid_hex'],
            $otroUsuario['uuid_hex'],
        );

        self::assertNotSame(
            $usuarioOriginal['email'],
            $otroUsuario['email'],
        );

        $emailExistente = $otroUsuario['email'];

        self::assertIsString($emailExistente);

        $usuarioEncontrado = self::getContainer()
            ->get(\App\Domain\Usuario\Repository\UsuarioRepositoryInterface::class)
            ->findByEmail(
                \App\Domain\Shared\ValueObjects\Email::fromString($emailExistente),
            );

        self::assertNotNull($usuarioEncontrado);

        self::assertSame(
            strtolower($otroUsuario['uuid_hex']),
            bin2hex($usuarioEncontrado->uuid()->toBytes()),
        );

        $usuarioRepository = self::getContainer()->get(
            \App\Domain\Usuario\Repository\UsuarioRepositoryInterface::class,
        );

        $usuarioEncontrado = $usuarioRepository->findByEmail(
            \App\Domain\Shared\ValueObjects\Email::fromString($emailExistente),
        );

        self::assertNotNull($usuarioEncontrado);
        self::assertFalse(
            $usuarioEncontrado->uuid()->equals($uuid),
        );
        self::assertTrue(
            $usuarioEncontrado->uuid()->equals($otroUuid),
        );

        self::assertIsString($emailExistente);

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => $uuid->toString(),
                'email' => $emailExistente,
            ],
        );

        self::assertResponseStatusCodeSame(409);

        $response = $this->obtenerRespuesta();

        self::assertFalse($response['success']);
        self::assertNull($response['data']);
    }

    public function testDevuelve400CuandoElUuidEsInvalido(): void
    {
        $this->autenticarComoAdmin();

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => 'uuid-invalido',
                'email' => $this->emailAleatorio('uuid-invalido'),
            ],
        );

        self::assertResponseStatusCodeSame(400);

        $response = $this->obtenerRespuesta();

        self::assertFalse($response['success']);
    }

    public function testDevuelve400CuandoElJsonEsInvalido(): void
    {
        $this->autenticarComoAdmin();

        $this->client->request(
            'PUT',
            '/api/usuaris/put',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{"uuid":',
        );

        self::assertResponseStatusCodeSame(400);

        $response = $this->obtenerRespuesta();

        self::assertFalse($response['success']);
    }

    public function testDevuelve422CuandoLosDatosNoSuperanLaValidacion(): void
    {
        $this->autenticarComoAdmin();

        $uuid = $this->crearUsuario('validacion');

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => $uuid->toString(),
                'email' => 'email-invalido',
            ],
        );

        self::assertResponseStatusCodeSame(422);

        $response = $this->obtenerRespuesta();

        self::assertFalse($response['success']);
    }

    public function testConservaLaPasswordCuandoNoSeEnviaUnaNueva(): void
    {
        $this->autenticarComoAdmin();

        $passwordHash = password_hash(
            'password-original',
            PASSWORD_DEFAULT,
        );

        $uuid = $this->crearUsuario(
            'conservar-password',
            passwordHash: $passwordHash,
        );

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/put',
            [
                'uuid' => $uuid->toString(),
                'email' => $this->emailAleatorio('password-conservada'),
            ],
        );

        self::assertResponseIsSuccessful();

        $passwordGuardada = $this->connection->fetchOne(
            'SELECT password FROM usuarios WHERE uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertSame($passwordHash, $passwordGuardada);
    }

    private function autenticarComoAdmin(): void
    {
        $uuid = $this->crearUsuario('administrador', rol: 'admin');

        /** @var JwtTokenService $jwtService */
        $jwtService = self::getContainer()->get(JwtTokenService::class);

        $token = $jwtService->generate([
            'sub' => $uuid->toString(),
            'iat' => time(),
            'exp' => time() + 3600,
        ]);

        $this->client->getCookieJar()->set(
            new Cookie(
                'token',
                $token,
                time() + 3600,
                '/',
                '',
                false,
                true,
            ),
        );
    }

    private function crearUsuario(
        string $identificador,
        string $rol = 'admin',
        ?string $passwordHash = null,
    ): UsuarioUuid {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $this->emailAleatorio($identificador),
            'estado' => 'activo',
            'password' => $passwordHash,
            'tipo_rol' => $rol,
            'locale' => 'es',
        ]);

        return $uuid;
    }

    private function crearPerfil(UsuarioUuid $uuid): void
    {
        $this->connection->insert('usuarios_perfil', [
            'usuario_uuid' => $uuid->toBytes(),
            'nombre' => 'Nombre original',
            'telefono' => '600000000',
        ]);
    }

    private function emailAleatorio(string $identificador): string
    {
        return sprintf(
            '%s-%s@example.com',
            $identificador,
            bin2hex(random_bytes(5)),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function obtenerRespuesta(): array
    {
        $contenido = $this->client->getResponse()->getContent();

        self::assertIsString($contenido);

        $respuesta = json_decode(
            $contenido,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($respuesta);

        return $respuesta;
    }
}
