<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ObtenerClienteAnualControllerTest extends HttpIntegrationTestCase
{
    public function testAdministradorObtieneClienteAnualCorrectamente(): void
    {
        $this->autenticarUsuario('admin');

        $uuid = $this->crearClienteAnual();

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get?uuid='.$uuid->toString(),
        );

        self::assertResponseIsSuccessful();

        $respuesta = $this->obtenerRespuesta();

        self::assertTrue($respuesta['success']);
        self::assertSame(
            'Datos obtenidos correctamente.',
            $respuesta['message'],
        );

        $data = $respuesta['data'];

        self::assertSame($uuid->toString(), $data['uuid']);
        self::assertSame('Maria Garcia', $data['nombre']);
        self::assertSame('cliente_anual', $data['tipo_rol']);
        self::assertSame('es', $data['locale']);
        self::assertSame('Empresa de prueba', $data['empresa']);
        self::assertSame('1234ABC', $data['matricula']);
        self::assertSame('Seat Leon', $data['vehiculo']);
        self::assertSame('2027-01-01', $data['fecha_inicio']);
        self::assertSame('2027-12-31', $data['fecha_fin']);
        self::assertSame(10, $data['limite_reservas']);
        self::assertSame('activo', $data['estado']);

        self::assertArrayHasKey('email', $data);
        self::assertArrayHasKey('nif', $data);
        self::assertArrayHasKey('direccion', $data);
        self::assertArrayHasKey('ciudad', $data);
        self::assertArrayHasKey('codigo_postal', $data);
        self::assertArrayHasKey('pais', $data);
        self::assertArrayHasKey('telefono', $data);
        self::assertArrayHasKey('createdAt', $data);
        self::assertArrayHasKey('updatedAt', $data);
        self::assertArrayHasKey('observaciones', $data);
    }

    public function testDevuelveCamposOpcionalesNulosCuandoNoHayPerfilNiAbonoActivo(): void
    {
        $this->autenticarUsuario('admin');

        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $this->emailAleatorio(),
            'estado' => 'activo',
            'password' => null,
            'tipo_rol' => 'cliente_anual',
            'locale' => 'es',
        ]);

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get?uuid='.$uuid->toString(),
        );

        self::assertResponseIsSuccessful();

        $respuesta = $this->obtenerRespuesta();

        self::assertTrue($respuesta['success']);
        self::assertSame('', $respuesta['data']['nombre']);
        self::assertNull($respuesta['data']['fecha_inicio']);
        self::assertNull($respuesta['data']['fecha_fin']);
        self::assertNull($respuesta['data']['matricula']);
        self::assertNull($respuesta['data']['estado']);
        self::assertNull($respuesta['data']['empresa']);
    }

    public function testDevuelve400CuandoFaltaElUuid(): void
    {
        $this->autenticarUsuario('admin');

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get',
        );

        self::assertResponseStatusCodeSame(400);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertSame('Falta parámetro uuid', $respuesta['message']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve400CuandoElUuidEsInvalido(): void
    {
        $this->autenticarUsuario('admin');

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get?uuid=uuid-invalido',
        );

        self::assertResponseStatusCodeSame(400);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertSame('UUID inválido', $respuesta['message']);
        self::assertNull($respuesta['data']);
    }

    public function testDevuelve404CuandoElUsuarioNoExiste(): void
    {
        $this->autenticarUsuario('admin');

        $uuid = UsuarioUuid::generate();

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get?uuid='.$uuid->toString(),
        );

        self::assertResponseStatusCodeSame(404);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertSame('Usuario no encontrado', $respuesta['message']);
        self::assertNull($respuesta['data']);
    }

    public function testTrabajadorSinPermisosDevuelve403(): void
    {
        $this->autenticarUsuario('trabajador');

        $uuid = UsuarioUuid::generate();

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get?uuid='.$uuid->toString(),
        );

        self::assertResponseStatusCodeSame(403);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertSame(
            'No tienes permisos para realizar esta operación.',
            $respuesta['message'],
        );
    }

    public function testSinAutenticacionDevuelve401(): void
    {
        $uuid = UsuarioUuid::generate();

        $this->client->request(
            'GET',
            '/api/usuaris/cliente-anual/get?uuid='.$uuid->toString(),
        );

        self::assertResponseStatusCodeSame(401);

        $respuesta = $this->obtenerRespuesta();

        self::assertFalse($respuesta['success']);
        self::assertSame(
            'Es necesario iniciar sesión para realizar esta operación.',
            $respuesta['message'],
        );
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
            'nombre' => 'Maria Garcia',
            'empresa' => 'Empresa de prueba',
            'telefono' => '600123456',
        ]);

        $this->connection->insert('usuarios_abonos', [
            'id' => UsuarioUuid::generate()->toBytes(),
            'usuario_uuid' => $uuid->toBytes(),
            'estado' => 'activo',
            'fecha_inicio' => '2027-01-01',
            'fecha_fin' => '2027-12-31',
            'limite_reservas' => 10,
            'matricula' => '1234ABC',
            'vehiculo' => 'Seat Leon',
            'observaciones' => 'Abono anual de prueba',
        ]);

        return $uuid;
    }

    private function autenticarUsuario(string $rol): void
    {
        $uuid = UsuarioUuid::generate();

        $this->connection->insert('usuarios', [
            'uuid' => $uuid->toBytes(),
            'email' => $this->emailAleatorio('auth'),
            'estado' => 'activo',
            'password' => null,
            'tipo_rol' => $rol,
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

    private function emailAleatorio(string $prefijo = 'obtener-anual'): string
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
