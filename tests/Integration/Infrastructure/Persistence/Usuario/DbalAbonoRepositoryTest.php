<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Usuario;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Abono;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\ValueObjects\Matricula;
use App\Infrastructure\Persistence\Usuario\DbalAbonoRepository;
use App\Infrastructure\Persistence\Usuario\DbalUsuarioRepository;
use Tests\Integration\IntegrationTestCase;

final class DbalAbonoRepositoryTest extends IntegrationTestCase
{
    private DbalAbonoRepository $abonoRepository;

    private DbalUsuarioRepository $usuarioRepository;

    private UsuarioUuid $usuarioUuid;

    protected function setUp(): void
    {
        parent::setUp();

        $this->abonoRepository = new DbalAbonoRepository($this->connection);
        $this->usuarioRepository = new DbalUsuarioRepository($this->connection);

        $this->usuarioUuid = UsuarioUuid::generate();

        $usuario = Usuario::create(
            $this->usuarioUuid,
            Email::fromString(
                'test_abono_'.bin2hex(random_bytes(8)).'@finguer-test.com',
            ),
            Rol::ClienteAnual,
            Locale::Es,
        );

        $this->usuarioRepository->save($usuario);
    }

    public function testGuardarYRecuperarAbono(): void
    {
        $abono = $this->crearAbono();

        $this->abonoRepository->save($abono);

        $recuperado = $this->abonoRepository->findById($abono->id());

        self::assertNotNull($recuperado);
        self::assertTrue($abono->id()->equals($recuperado->id()));
        self::assertSame(
            $abono->matricula()->value(),
            $recuperado->matricula()->value(),
        );
    }

    public function testFindActivoByUsuarioUuid(): void
    {
        $abono = $this->crearAbono();

        $this->abonoRepository->save($abono);

        $recuperado = $this->abonoRepository->findActivoByUsuarioUuid(
            $this->usuarioUuid,
        );

        self::assertNotNull($recuperado);
        self::assertTrue($abono->id()->equals($recuperado->id()));
    }

    public function testFindActivoByMatricula(): void
    {
        $matricula = 'TEST'.strtoupper(substr(bin2hex(random_bytes(4)), 0, 4));
        $abono = $this->crearAbono($matricula);

        $this->abonoRepository->save($abono);

        $recuperado = $this->abonoRepository->findActivoByMatricula($matricula);

        self::assertNotNull($recuperado);
        self::assertSame(
            $matricula,
            $recuperado->matricula()->value(),
        );
    }

    public function testFindByUsuarioUuidDevuelveArray(): void
    {
        $abono = $this->crearAbono();

        $this->abonoRepository->save($abono);

        $recuperados = $this->abonoRepository->findByUsuarioUuid(
            $this->usuarioUuid,
        );

        self::assertCount(1, $recuperados);
        self::assertTrue($abono->id()->equals($recuperados[0]->id()));
    }

    private function crearAbono(string $matricula = '1234ABC'): Abono
    {
        $hoy = new \DateTimeImmutable('today');

        return Abono::create(
            id: UsuarioUuid::generate(),
            usuarioUuid: $this->usuarioUuid,
            fechaInicio: $hoy,
            fechaFin: $hoy->modify('+1 year'),
            matricula: Matricula::fromString($matricula),
        );
    }
}
