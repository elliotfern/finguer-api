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

final class CrearClienteAnualControllerTest extends HttpIntegrationTestCase
{
    public function testCreaClienteAnualConUsuarioPerfilYAbono(): void
    {
        $this->autenticarUsuario();

        $datos = $this->datosValidos();

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/cliente-anual/post',
            $datos,
        );

        self::assertResponseIsSuccessful();

        $respuesta = $this->obtenerRespuesta();

        self::assertTrue($respuesta['success']);
        self::assertSame(
            'Cliente anual creado correctamente',
            $respuesta['message'],
        );

        $uuidHex = $respuesta['data']['usuario_uuid_hex'];

        self::assertIsString($uuidHex);
        self::assertSame(32, strlen($uuidHex));

        $repository = static::getContainer()->get(
            UsuarioRepositoryInterface::class,
        );

        self::assertInstanceOf(
            UsuarioRepositoryInterface::class,
            $repository,
        );

        $usuario = $repository->findByEmail(
            Email::fromString($datos['email']),
        );

        self::assertInstanceOf(Usuario::class, $usuario);
        self::assertSame('cliente_anual', $usuario->rol()->value);

        self::assertSame(
            strtolower($uuidHex),
            bin2hex($usuario->uuid()->toBytes()),
        );

        $perfil = $repository->findPerfilByUuid($usuario->uuid());

        self::assertInstanceOf(Perfil::class, $perfil);
        self::assertSame($datos['nombre'], $perfil->nombre()->value());
        self::assertSame(
            $datos['telefono'],
            $perfil->telefono()?->value(),
        );

        $abono = $this->connection->fetchAssociative(
            'SELECT
                estado,
                fecha_inicio,
                fecha_fin,
                limite_reservas,
                matricula,
                vehiculo,
                observaciones
             FROM usuarios_abonos
             WHERE usuario_uuid = ?',
            [$usuario->uuid()->toBytes()],
        );

        self::assertIsArray($abono);
        self::assertSame($datos['matricula'], $abono['matricula']);
        self::assertSame($datos['vehiculo'], $abono['vehiculo']);
        self::assertSame(
            $datos['fecha_inicio'],
            $abono['fecha_inicio'],
        );
        self::assertSame(
            $datos['fecha_fin'],
            $abono['fecha_fin'],
        );
    }

    public function testDevuelve401CuandoNoHayAutenticacion(): void
    {
        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/cliente-anual/post',
            $this->datosValidos(),
        );

        self::assertResponseStatusCodeSame(401);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    public function testReutilizaUsuarioExistenteSinCambiarSuRol(): void
    {
        $this->autenticarUsuario();

        $uuid = UsuarioUuid::generate();
        $email = $this->emailAleatorio();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $email,
            'estado' => 'activo',
            'password' => null,
            'tipo_rol' => 'cliente',
            'locale' => 'es',
        ]);

        $datos = $this->datosValidos();
        $datos['email'] = $email;

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/cliente-anual/post',
            $datos,
        );

        self::assertResponseIsSuccessful();

        $respuesta = $this->obtenerRespuesta();

        self::assertTrue($respuesta['success']);
        self::assertSame(
            str_replace('-', '', $uuid->toString()),
            $respuesta['data']['usuario_uuid_hex'],
        );

        $usuario = $this->connection->fetchAssociative(
            'SELECT tipo_rol FROM usuarios WHERE uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($usuario);
        self::assertSame('cliente', $usuario['tipo_rol']);

        $perfil = $this->connection->fetchAssociative(
            'SELECT nombre FROM usuarios_perfil WHERE usuario_uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($perfil);
        self::assertSame($datos['nombre'], $perfil['nombre']);

        $abonos = $this->connection->fetchOne(
            'SELECT COUNT(*) FROM usuarios_abonos WHERE usuario_uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertSame(1, (int) $abonos);
    }

    public function testDevuelve400CuandoElJsonEsInvalido(): void
    {
        $this->autenticarUsuario();

        $this->client->request(
            'POST',
            '/api/usuaris/cliente-anual/post',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{"email":',
        );

        self::assertResponseStatusCodeSame(400);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve422CuandoLosDatosNoSuperanLaValidacion(): void
    {
        $this->autenticarUsuario();

        $datos = $this->datosValidos();
        unset($datos['matricula']);

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/cliente-anual/post',
            $datos,
        );

        self::assertResponseStatusCodeSame(422);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNotEmpty($respuesta['errors']);
        self::assertNull($respuesta['data']);
    }

    private function autenticarUsuario(): void
    {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $this->emailAleatorio('auth'),
            'estado' => 'activo',
            'password' => null,
            'tipo_rol' => 'admin',
            'locale' => 'es',
        ]);

        /** @var JwtTokenService $jwtService */
        $jwtService = static::getContainer()->get(
            JwtTokenService::class,
        );

        $expiration = time() + 3600;

        $token = $jwtService->generate([
            'sub' => $uuid->toString(),
            'iat' => time(),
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
            'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2027-12-31',
            'matricula' => '1234ABC',
            'vehiculo' => 'Seat Leon',
            'limite_reservas' => '10',
            'observaciones' => 'Cliente anual de prueba',
        ];
    }

    private function emailAleatorio(string $prefijo = 'anual'): string
    {
        return sprintf(
            '%s-%s@example.com',
            $prefijo,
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
