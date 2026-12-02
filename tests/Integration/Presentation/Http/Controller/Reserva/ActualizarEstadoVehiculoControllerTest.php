<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Reserva;

use App\Domain\Reserva\Entity\Reserva;
use App\Domain\Reserva\Enums\EstadoVehiculo;
use App\Domain\Reserva\Enums\TipoReserva;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Rol;
use App\Infrastructure\Persistence\Reserva\DbalReservaRepository;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\BrowserKit\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class ActualizarEstadoVehiculoControllerTest extends HttpIntegrationTestCase
{
    private const ENDPOINT = '/api/reserva/post/actualizar-estado-vehiculo';

    public function testAdminPuedeMarcarVehiculoDentroYDespuesSalido(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseIsSuccessful();

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame($reservaId, $response['data']['id']);
        self::assertSame(
            EstadoVehiculo::Dentro->value,
            $response['data']['estado_vehiculo'],
        );

        // Comprobamos que el nuevo estado se ha persistido.
        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => EstadoVehiculo::Salido->value,
        ]);

        self::assertResponseIsSuccessful();

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame(
            EstadoVehiculo::Salido->value,
            $response['data']['estado_vehiculo'],
        );
    }

    public function testMarcarVehiculoDentroEsIdempotente(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseIsSuccessful();

        // Repetimos la misma operación.
        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseIsSuccessful();

        $response = $this->decodeResponse();

        self::assertTrue($response['success']);
        self::assertSame(
            EstadoVehiculo::Dentro->value,
            $response['data']['estado_vehiculo'],
        );
    }

    public function testMarcarVehiculoSalidoSinHaberEntradoDevuelveConflicto(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => EstadoVehiculo::Salido->value,
        ]);

        self::assertResponseStatusCodeSame(409);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('pendiente_entrada', $response['errors']['from']);
        self::assertSame('salido', $response['errors']['to']);
        self::assertSame(
            ['dentro'],
            $response['errors']['allowed_to'],
        );
    }

    public function testReservaInexistenteDevuelve404(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => 999999999,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseStatusCodeSame(404);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('Reserva no encontrada', $response['message']);
    }

    public function testNoSePuedeSolicitarPendienteEntradaManualmente(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => EstadoVehiculo::PendienteEntrada->value,
        ]);

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertStringContainsString(
            'No se puede volver manualmente a pendiente_entrada',
            $response['message'],
        );
    }

    public function testEstadoVehiculoInvalidoDevuelve400(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $reservaId = $this->crearReserva($uuid);

        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => $reservaId,
            'estado_vehiculo' => 'estado_inexistente',
        ]);

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame(
            array_map(
                static fn (EstadoVehiculo $estado): string => $estado->value,
                EstadoVehiculo::cases(),
            ),
            $response['errors']['allowed'],
        );
    }

    public function testIdInvalidoDevuelve400(): void
    {
        $uuid = $this->crearUsuario(Rol::Admin);
        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => 0,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseStatusCodeSame(400);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
        self::assertSame('Parámetro id inválido', $response['message']);
    }

    public function testUsuarioNoAutenticadoDevuelve401(): void
    {
        $this->enviarPeticion([
            'id' => 1,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseStatusCodeSame(401);

        $response = $this->decodeResponse();

        self::assertFalse($response['success']);
    }

    public function testUsuarioClienteNoPuedeActualizarEstadoDevuelve403(): void
    {
        $uuid = $this->crearUsuario(Rol::Cliente);
        $this->autenticarUsuario($uuid);

        $this->enviarPeticion([
            'id' => 1,
            'estado_vehiculo' => EstadoVehiculo::Dentro->value,
        ]);

        self::assertResponseStatusCodeSame(403);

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
                'integration_'.bin2hex(random_bytes(8)).'@finguer-test.com',
            ),
            rol: $rol,
        );

        $repository = static::getContainer()->get(
            DbalUsuarioRepository::class,
        );

        self::assertInstanceOf(DbalUsuarioRepository::class, $repository);

        $repository->save($usuario);

        return $uuid;
    }

    private function crearReserva(UsuarioUuid $uuid): int
    {
        $reserva = Reserva::crear(
            usuarioUuid: $uuid,
            localizador: '070826'.bin2hex(random_bytes(2)),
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

        $repository = static::getContainer()->get(
            DbalReservaRepository::class,
        );

        self::assertInstanceOf(DbalReservaRepository::class, $repository);

        $guardada = $repository->save($reserva);

        $id = $guardada->id();

        self::assertNotNull($id);

        return $id;
    }

    private function autenticarUsuario(UsuarioUuid $uuid): void
    {
        $jwtService = static::getContainer()->get(JwtTokenService::class);

        self::assertInstanceOf(JwtTokenService::class, $jwtService);

        $issuedAt = time();
        $expiration = $issuedAt + 3600;

        $token = $jwtService->generate([
            'sub' => $uuid->toString(),
            'iat' => $issuedAt,
            'exp' => $expiration,
        ]);

        $this->client->getCookieJar()->set(new Cookie(
            'token',
            $token,
            $expiration,
            '/',
            '',
            false,
            true,
        ));
    }

    /**
     * @param array<string, mixed> $payload
     */
    private function enviarPeticion(array $payload): void
    {
        $this->client->request(
            'POST',
            self::ENDPOINT,
            server: ['CONTENT_TYPE' => 'application/json'],
            content: json_encode($payload, JSON_THROW_ON_ERROR),
        );
    }

    /**
     * @return array<string, mixed>
     */
    private function decodeResponse(): array
    {
        $content = $this->client->getResponse()->getContent();

        self::assertIsString($content);

        $data = json_decode($content, true, 512, JSON_THROW_ON_ERROR);

        self::assertIsArray($data);

        /* @var array<string, mixed> $data */
        return $data;
    }
}
