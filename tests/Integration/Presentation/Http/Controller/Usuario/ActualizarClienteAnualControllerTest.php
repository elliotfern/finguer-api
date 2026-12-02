<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ActualizarClienteAnualControllerTest extends HttpIntegrationTestCase
{
    public function testActualizaPerfilYAbonoDelClienteAnual(): void
    {
        $this->autenticarUsuario();

        $uuid = $this->crearClienteAnual();

        $datos = $this->datosValidos();

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            array_merge($datos, [
                'uuid' => $uuid->toString(),
            ]),
        );

        self::assertResponseIsSuccessful();

        $respuesta = $this->obtenerRespuesta();

        self::assertTrue($respuesta['success']);
        self::assertSame(
            'Cliente anual actualizado correctamente',
            $respuesta['message'],
        );

        self::assertSame(
            str_replace('-', '', $uuid->toString()),
            $respuesta['data']['usuario_uuid_hex'],
        );

        $perfil = $this->connection->fetchAssociative(
            'SELECT nombre, telefono FROM usuarios_perfil WHERE usuario_uuid = ?',
            [$uuid->toBytes()],
        );

        self::assertIsArray($perfil);
        self::assertSame($datos['nombre'], $perfil['nombre']);
        self::assertSame($datos['telefono'], $perfil['telefono']);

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
            [$uuid->toBytes()],
        );

        self::assertIsArray($abono);
        self::assertSame('activo', $abono['estado']);
        self::assertSame($datos['fecha_inicio'], $abono['fecha_inicio']);
        self::assertSame($datos['fecha_fin'], $abono['fecha_fin']);
        self::assertSame($datos['matricula'], $abono['matricula']);
        self::assertSame($datos['vehiculo'], $abono['vehiculo']);
        self::assertSame(
            $datos['observaciones'],
            $abono['observaciones'],
        );
        self::assertSame(15, (int) $abono['limite_reservas']);
    }

    public function testDevuelve401CuandoNoHayAutenticacion(): void
    {
        $uuid = $this->crearClienteAnual();

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            array_merge($this->datosValidos(), [
                'uuid' => $uuid->toString(),
            ]),
        );

        self::assertResponseStatusCodeSame(401);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve400CuandoElJsonEsInvalido(): void
    {
        $this->autenticarUsuario();

        $this->client->request(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            [],
            [],
            ['CONTENT_TYPE' => 'application/json'],
            '{"uuid":',
        );

        self::assertResponseStatusCodeSame(400);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve400CuandoFaltaElUuid(): void
    {
        $this->autenticarUsuario();

        $datos = $this->datosValidos();
        unset($datos['uuid']);

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            $datos,
        );

        self::assertResponseStatusCodeSame(400);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve404CuandoElUsuarioNoExiste(): void
    {
        $this->autenticarUsuario();

        $uuid = UsuarioUuid::generate();

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            array_merge($this->datosValidos(), [
                'uuid' => $uuid->toString(),
            ]),
        );

        self::assertResponseStatusCodeSame(404);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve422CuandoFaltanDatosDelPerfil(): void
    {
        $this->autenticarUsuario();

        $uuid = $this->crearClienteAnual();

        $datos = $this->datosValidos();
        unset($datos['nombre']);

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            array_merge($datos, [
                'uuid' => $uuid->toString(),
            ]),
        );

        self::assertResponseStatusCodeSame(422);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);

    }

    public function testDevuelve422CuandoFaltanDatosDelAbono(): void
    {
        $this->autenticarUsuario();

        $uuid = $this->crearClienteAnual();

        $datos = $this->datosValidos();
        unset($datos['matricula']);

        $this->client->jsonRequest(
            'PUT',
            '/api/usuaris/cliente-anual/put',
            array_merge($datos, [
                'uuid' => $uuid->toString(),
            ]),
        );

        self::assertResponseStatusCodeSame(422);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertNull($respuesta['data']);
    }

    private function crearClienteAnual(): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $this->emailAleatorio(),
            'estado' => 'activo',
            'password' => null,
            'tipo_rol' => 'cliente_anual',
            'locale' => 'es',
        ]);

        $this->connection->insert('usuarios_perfil', [
            'usuario_uuid' => $uuid->toBytes(),
            'nombre' => 'Cliente Original',
            'telefono' => '600000000',
        ]);

        $this->connection->insert('usuarios_abonos', [
            'id' => UsuarioUuid::generate()->toBytes(),
            'usuario_uuid' => $uuid->toBytes(),
            'estado' => 'activo',
            'fecha_inicio' => '2025-01-01',
            'fecha_fin' => '2025-12-31',
            'limite_reservas' => 10,
            'matricula' => '1111AAA',
            'vehiculo' => 'Vehiculo original',
            'observaciones' => 'Abono original',
        ]);

        return $uuid;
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
            'nombre' => 'Maria Garcia Actualizada',
            'telefono' => '600123456',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2027-12-31',
            'matricula' => '5678DEF',
            'vehiculo' => 'Seat Leon',
            'limite_reservas' => '15',
            'observaciones' => 'Abono actualizado',
        ];
    }

    private function emailAleatorio(string $prefijo = 'actualizar-anual'): string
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
