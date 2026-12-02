<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Reserva;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\EstadoReserva;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Rol;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Symfony\Component\HttpFoundation\Response;
use Tests\Integration\HttpIntegrationTestCase;

final class CancelarReservaControllerTest extends HttpIntegrationTestCase
{
    private const ENDPOINT = '/api/reserva/post/cancelar-reserva';

    public function testAdministradorCancelaReservaCorrectamente(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => $reservaId],
        );

        self::assertSame(
            Response::HTTP_OK,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame(
            'Reserva cancelada correctamente',
            $response['message'],
        );
        self::assertSame($reservaId, $response['data']['id']);

        self::assertSame(
            EstadoReserva::Cancelada->value,
            $this->obtenerEstadoReserva($reservaId),
        );
    }

    public function testDevuelve404CuandoLaReservaNoExiste(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);

        $this->autenticarUsuario($uuid);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => 999999999],
        );

        self::assertSame(
            Response::HTTP_NOT_FOUND,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'Reserva no encontrada',
            $response['message'],
        );
    }

    public function testDevuelve409CuandoLaReservaTieneFactura(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->crearFactura($uuid, $reservaId);

        $this->autenticarUsuario($uuid);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => $reservaId],
        );

        self::assertSame(
            Response::HTTP_CONFLICT,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'No se puede cancelar: la reserva ya tiene una factura emitida',
            $response['message'],
        );

        self::assertSame($reservaId, $response['errors']['id']);

        self::assertSame(
            EstadoReserva::Pendiente->value,
            $this->obtenerEstadoReserva($reservaId),
        );
    }

    public function testDevuelve409CuandoLaReservaEstaPagada(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva(
            $uuid,
            EstadoReserva::Pagada,
        );

        $this->autenticarUsuario($uuid);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => $reservaId],
        );

        self::assertSame(
            Response::HTTP_CONFLICT,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'Transición de estado no permitida',
            $response['message'],
        );

        self::assertSame(
            EstadoReserva::Pagada->value,
            $this->obtenerEstadoReserva($reservaId),
        );
    }

    public function testCancelarReservaYaCanceladaEsOperacionIdempotente(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva(
            $uuid,
            EstadoReserva::Cancelada,
        );

        $this->autenticarUsuario($uuid);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => $reservaId],
        );

        self::assertSame(
            Response::HTTP_OK,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame(
            'Reserva cancelada correctamente',
            $response['message'],
        );

        self::assertSame(
            EstadoReserva::Cancelada->value,
            $this->obtenerEstadoReserva($reservaId),
        );
    }

    public function testSinAutenticacionDevuelve401(): void
    {
        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => 1],
        );

        self::assertSame(
            Response::HTTP_UNAUTHORIZED,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            'Es necesario iniciar sesión para realizar esta operación.',
            $response['message'],
        );
    }

    public function testUsuarioSinPermisosDevuelve403(): void
    {
        $uuid = $this->crearUsuario(Rol::Cliente);

        $this->autenticarUsuario($uuid);

        $this->client->jsonRequest(
            'POST',
            self::ENDPOINT,
            ['reserva_id' => 1],
        );

        self::assertSame(
            Response::HTTP_FORBIDDEN,
            $this->client->getResponse()->getStatusCode(),
        );

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('No autorizado', $response['message']);
    }

    private function crearUsuario(Rol $rol): UsuarioUuid
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            uuid: $uuid,
            email: Email::fromString(
                'cancelar_'.bin2hex(random_bytes(8)).'@finguer-test.com',
            ),
            rol: $rol,
        );

        $repository = static::getContainer()->get(
            DbalUsuarioRepository::class,
        );

        self::assertInstanceOf(
            DbalUsuarioRepository::class,
            $repository,
        );

        $repository->save($usuario);

        return $uuid;
    }

    private function crearReserva(
        UsuarioUuid $uuid,
        EstadoReserva $estado = EstadoReserva::Pendiente,
    ): int {
        $repository = static::getContainer()->get(
            DbalReservaRepository::class,
        );

        self::assertInstanceOf(
            DbalReservaRepository::class,
            $repository,
        );

        $reserva = Reserva::crear(
            usuarioUuid: $uuid,
            localizador: 'INT'.strtoupper(bin2hex(random_bytes(5))),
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

        if (EstadoReserva::Pendiente !== $estado) {
            $reserva = $reserva->forzarEstado($estado);
        }

        $guardada = $repository->save($reserva);

        self::assertNotNull($guardada->id());

        return $guardada->id();
    }

    private function crearFactura(
        UsuarioUuid $uuid,
        int $reservaId,
    ): void {
        $this->connection->insert('facturas', [
            'reserva_id' => $reservaId,
            'usuario_uuid' => $uuid->toBytes(),
            'numero' => 'TEST-'.bin2hex(random_bytes(5)),
            'serie' => 'T',
            'emisor_id' => 1,
            'emisor_nombre_legal' => 'Empresa de pruebas',
            'emisor_nif' => 'B12345678',
            'emisor_direccion' => 'Calle de pruebas, 1',
            'emisor_cp' => '08221',
            'emisor_ciudad' => 'Terrassa',
            'emisor_pais' => 'ES',
            'fecha_emision' => '2026-11-30',
            'subtotal' => 100.00,
            'impuesto_total' => 21.00,
            'total' => 121.00,
            'facturar_a_nombre' => 'Cliente de pruebas',
            'facturar_a_email' => 'test@example.com',
        ]);
    }

    private function obtenerEstadoReserva(int $reservaId): string
    {
        $estado = $this->connection->fetchOne(
            'SELECT estado FROM parking_reservas WHERE id = :id',
            ['id' => $reservaId],
        );

        self::assertIsString($estado);

        return $estado;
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

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(): array
    {
        $content = $this->client->getResponse()->getContent();

        self::assertIsString($content);

        $data = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }
}
