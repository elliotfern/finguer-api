<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use Tests\Integration\HttpIntegrationTestCase;

final class AltaClienteControllerTest extends HttpIntegrationTestCase
{
    public function testAltaPublicaCreaClienteYPerfilCorrectamente(): void
    {
        $email = $this->emailAleatorio();

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/alta-client',
            $this->datosValidos($email),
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
        self::assertSame('cliente', $usuario->rol()->value);
        self::assertSame('es', $usuario->locale()->value);

        $perfil = $repository->findPerfilByUuid($usuario->uuid());

        self::assertInstanceOf(Perfil::class, $perfil);
        self::assertSame('Maria Garcia', $perfil->nombre()->value());
        self::assertSame('600123456', $perfil->telefono()?->value());

        self::assertSame(
            str_replace('-', '', $usuario->uuid()->toString()),
            $result['data']['usuario_uuid_hex'],
        );
    }

    public function testEmailExistenteReutilizaUuidSinModificarUsuarioNiPerfil(): void
    {
        $uuid = UsuarioUuid::generate();
        $email = $this->emailAleatorio();

        $this->connection->insert(
            'usuarios',
            [
                'uuid' => $uuid->toBytes(),
                'email' => $email,
                'estado' => 'activo',
                'password' => null,
                'tipo_rol' => 'admin',
                'locale' => 'ca',
            ],
        );

        $this->connection->insert(
            'usuarios_perfil',
            [
                'usuario_uuid' => $uuid->toBytes(),
                'nombre' => 'Nombre original',
                'telefono' => '611111111',
            ],
        );

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/alta-client',
            $this->datosValidos(
                $email,
                [
                    'nombre' => 'Nombre modificado',
                    'telefono' => '622222222',
                    'locale' => 'es',
                ],
            ),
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
            str_replace('-', '', $uuid->toString()),
            $result['data']['usuario_uuid_hex'],
        );

        $usuario = $this->connection->fetchAssociative(
            'SELECT * FROM usuarios WHERE uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($usuario);
        self::assertSame('admin', $usuario['tipo_rol']);
        self::assertSame('ca', $usuario['locale']);

        $perfil = $this->connection->fetchAssociative(
            'SELECT * FROM usuarios_perfil WHERE usuario_uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($perfil);
        self::assertSame('Nombre original', $perfil['nombre']);
        self::assertSame('611111111', $perfil['telefono']);
    }

    public function testRolEnviadoPorClienteNoAlteraRolForzado(): void
    {
        $email = $this->emailAleatorio();

        $datos = $this->datosValidos($email);
        $datos['tipo_rol'] = 'admin';

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/alta-client',
            $datos,
        );

        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());

        $usuario = static::getContainer()
            ->get(UsuarioRepositoryInterface::class)
            ->findByEmail(Email::fromString($email));

        self::assertInstanceOf(Usuario::class, $usuario);
        self::assertSame('cliente', $usuario->rol()->value);
    }

    public function testDatosInvalidosDevuelven422(): void
    {
        $datos = $this->datosValidos();
        unset($datos['telefono']);

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/alta-client',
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
        $this->client->request(
            'POST',
            '/api/usuaris/alta-client',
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
     * @param array<string, string> $overrides
     *
     * @return array<string, string>
     */
    private function datosValidos(
        ?string $email = null,
        array $overrides = [],
    ): array {
        return array_merge(
            [
                'email' => $email ?? $this->emailAleatorio(),
                'nombre' => 'Maria Garcia',
                'telefono' => '600123456',
                'locale' => 'es',
            ],
            $overrides,
        );
    }

    private function emailAleatorio(): string
    {
        return 'alta_'.bin2hex(random_bytes(8)).'@finguer-test.com';
    }
}
