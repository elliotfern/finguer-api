<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Usuario;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\ValueObjects\DireccionPostal;
use App\Domain\Usuario\ValueObjects\NombreCompleto;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use Doctrine\DBAL\DriverManager;
use Doctrine\DBAL\Exception\UniqueConstraintViolationException;
use Tests\Integration\IntegrationTestCase;

final class DbalUsuarioRepositoryTest extends IntegrationTestCase
{
    private DbalUsuarioRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();

        $this->repository = new DbalUsuarioRepository($this->connection);
    }

    public function testGuardarYRecuperarUsuarioPorUuid(): void
    {
        $uuid = UsuarioUuid::generate();
        $email = $this->emailAleatorio();

        $usuario = Usuario::create(
            $uuid,
            $email,
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $recuperado = $this->repository->findByUuid($uuid);

        self::assertNotNull($recuperado);
        self::assertTrue($uuid->equals($recuperado->uuid()));
        self::assertSame($email->value(), $recuperado->email()->value());
        self::assertSame(Rol::Cliente, $recuperado->rol());
    }

    public function testBuscarPorEmail(): void
    {
        $email = $this->emailAleatorio();

        $usuario = Usuario::create(
            UsuarioUuid::generate(),
            $email,
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $recuperado = $this->repository->findByEmail($email);

        self::assertNotNull($recuperado);
        self::assertSame($email->value(), $recuperado->email()->value());
    }

    public function testBuscarUuidInexistenteDevuelveNull(): void
    {
        self::assertNull(
            $this->repository->findByUuid(UsuarioUuid::generate()),
        );
    }

    public function testGuardarYRecuperarPerfil(): void
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            $uuid,
            $this->emailAleatorio(),
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $perfil = Perfil::create(
            $uuid,
            NombreCompleto::fromString('Test Usuario'),
            null,
            null,
            null,
            DireccionPostal::create(null, null, null),
        );

        $this->repository->savePerfil($perfil);

        $recuperado = $this->repository->findPerfilByUuid($uuid);

        self::assertNotNull($recuperado);
        self::assertSame('Test Usuario', $recuperado->nombre()->value());
    }

    public function testExistsEmail(): void
    {
        $email = $this->emailAleatorio();

        $usuario = Usuario::create(
            UsuarioUuid::generate(),
            $email,
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        self::assertTrue($this->repository->existsEmail($email));

        self::assertFalse(
            $this->repository->existsEmail(
                Email::fromString(
                    'inexistente_'.bin2hex(random_bytes(8)).'@finguer-test.com',
                ),
            ),
        );
    }

    public function testGuardarUsuarioPersisteCreatedYUpdatedAt(): void
    {
        $usuario = Usuario::create(
            UsuarioUuid::generate(),
            $this->emailAleatorio(),
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $recuperado = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($recuperado);
        self::assertNotNull($recuperado->createdAt());
        self::assertNotNull($recuperado->updatedAt());
    }

    public function testActualizarUsuarioPreservaCreatedAtOriginal(): void
    {
        $usuario = Usuario::create(
            UsuarioUuid::generate(),
            $this->emailAleatorio(),
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $original = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($original);
        self::assertNotNull($original->createdAt());

        $createdAtOriginal = $original->createdAt()->format('Y-m-d H:i:s');

        $this->repository->save($original->bloquear());

        $actualizado = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($actualizado);
        self::assertSame(
            $createdAtOriginal,
            $actualizado->createdAt()?->format('Y-m-d H:i:s'),
        );
        self::assertSame(
            UsuarioEstado::Bloqueado,
            $actualizado->estado(),
        );
    }

    public function testSaveLanzaExcepcionSiUsuarioSinCreatedAt(): void
    {
        $usuario = Usuario::fromDatabase(
            UsuarioUuid::generate(),
            $this->emailAleatorio(),
            UsuarioEstado::Activo,
            Rol::Cliente,
            Locale::Es,
            null,
        );

        $this->expectException(\LogicException::class);

        $this->repository->save($usuario);
    }

    public function testUpdatePersisteLosDatosModificadosIncluidaLaPassword(): void
    {
        $usuario = Usuario::create(
            UsuarioUuid::generate(),
            $this->emailAleatorio(),
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $original = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($original);
        self::assertNotNull($original->createdAt());

        $passwordHash = password_hash('nueva-password', PASSWORD_DEFAULT);

        $actualizado = Usuario::fromDatabase(
            uuid: $original->uuid(),
            email: $this->emailAleatorio(),
            estado: UsuarioEstado::Activo,
            rol: Rol::Admin,
            locale: Locale::Ca,
            password: $passwordHash,
            createdAt: $original->createdAt(),
            updatedAt: new \DateTimeImmutable('+1 minute'),
        );

        $this->repository->update($actualizado);

        $recuperado = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($recuperado);
        self::assertSame(
            $actualizado->email()->value(),
            $recuperado->email()->value(),
        );
        self::assertSame(Rol::Admin, $recuperado->rol());
        self::assertSame(Locale::Ca, $recuperado->locale());
        self::assertSame(UsuarioEstado::Activo, $recuperado->estado());
        self::assertSame($passwordHash, $recuperado->passwordHash());

        self::assertTrue(
            password_verify(
                'nueva-password',
                $recuperado->passwordHash() ?? '',
            ),
        );
    }

    public function testUpdatePreservaCreatedAtOriginal(): void
    {
        $usuario = Usuario::create(
            UsuarioUuid::generate(),
            $this->emailAleatorio(),
            Rol::Cliente,
            Locale::Es,
        );

        $this->repository->save($usuario);

        $original = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($original);
        self::assertNotNull($original->createdAt());

        $createdAtOriginal = $original->createdAt()->format('Y-m-d H:i:s');

        $actualizado = Usuario::fromDatabase(
            uuid: $original->uuid(),
            email: $this->emailAleatorio(),
            estado: $original->estado(),
            rol: Rol::Trabajador,
            locale: Locale::Es,
            password: null,
            createdAt: $original->createdAt(),
            updatedAt: new \DateTimeImmutable('+1 minute'),
        );

        $this->repository->update($actualizado);

        $recuperado = $this->repository->findByUuid($usuario->uuid());

        self::assertNotNull($recuperado);
        self::assertSame(
            $createdAtOriginal,
            $recuperado->createdAt()?->format('Y-m-d H:i:s'),
        );
    }

    public function testUpdateNoCreaUnUsuarioInexistente(): void
    {
        $usuario = Usuario::fromDatabase(
            uuid: UsuarioUuid::generate(),
            email: $this->emailAleatorio(),
            estado: UsuarioEstado::Activo,
            rol: Rol::Admin,
            locale: Locale::Es,
            password: null,
            createdAt: new \DateTimeImmutable(),
            updatedAt: new \DateTimeImmutable(),
        );

        $this->repository->update($usuario);

        self::assertNull(
            $this->repository->findByUuid($usuario->uuid()),
        );
    }

    private function emailAleatorio(): Email
    {
        return Email::fromString(
            'test_'.bin2hex(random_bytes(8)).'@finguer-test.com',
        );
    }

    public function testCrearConPerfilGuardaUsuarioYPerfil(): void
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            $uuid,
            $this->emailAleatorio(),
            Rol::Cliente,
            Locale::Es,
        );

        $perfil = Perfil::create(
            $uuid,
            NombreCompleto::fromString('Maria Garcia'),
            null,
            null,
            null,
            DireccionPostal::create(null, null, null),
        );

        $this->repository->crearConPerfil($usuario, $perfil);

        $usuarioRecuperado = $this->repository->findByUuid($uuid);
        $perfilRecuperado = $this->repository->findPerfilByUuid($uuid);

        self::assertNotNull($usuarioRecuperado);
        self::assertNotNull($perfilRecuperado);

        self::assertSame(
            $usuario->email()->value(),
            $usuarioRecuperado->email()->value(),
        );

        self::assertSame(
            'Maria Garcia',
            $perfilRecuperado->nombre()->value(),
        );

        self::assertTrue(
            $usuarioRecuperado->uuid()->equals(
                $perfilRecuperado->usuarioUuid(),
            ),
        );
    }

    public function testCrearConPerfilRevierteUsuarioSiFallaInsercionDelPerfil(): void
    {
        $connection = DriverManager::getConnection(
            $this->connection->getParams(),
        );

        $uuid = UsuarioUuid::generate();

        try {
            $connection->insert(
                'usuarios_perfil',
                [
                    'usuario_uuid' => $uuid->toBytes(),
                    'nombre' => 'Perfil existente',
                ],
            );

            $repository = new DbalUsuarioRepository($connection);

            $usuario = Usuario::create(
                $uuid,
                $this->emailAleatorio(),
                Rol::Cliente,
                Locale::Es,
            );

            $perfil = Perfil::create(
                $uuid,
                NombreCompleto::fromString('Perfil duplicado'),
                null,
                null,
                null,
                DireccionPostal::create(null, null, null),
            );

            try {
                $repository->crearConPerfil($usuario, $perfil);

                self::fail(
                    'Se esperaba una excepción por duplicidad de clave primaria.',
                );
            } catch (UniqueConstraintViolationException) {
                // El conflicto es intencionado.
            }

            $usuariosEncontrados = $connection->fetchOne(
                'SELECT COUNT(*) FROM usuarios WHERE uuid = :uuid',
                ['uuid' => $uuid->toBytes()],
            );

            self::assertSame(0, (int) $usuariosEncontrados);
        } finally {
            $connection->delete(
                'usuarios_perfil',
                ['usuario_uuid' => $uuid->toBytes()],
            );

            $connection->close();
        }
    }
}
