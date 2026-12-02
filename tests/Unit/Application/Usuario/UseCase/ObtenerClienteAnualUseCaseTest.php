<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Usuario\UseCase\ObtenerClienteAnualUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Abono;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\AbonoEstado;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\AbonoRepositoryInterface;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Domain\Usuario\ValueObjects\DireccionPostal;
use App\Domain\Usuario\ValueObjects\Matricula;
use App\Domain\Usuario\ValueObjects\NombreCompleto;
use PHPUnit\Framework\TestCase;

final class ObtenerClienteAnualUseCaseTest extends TestCase
{
    public function testDevuelveDtoCompletoCuandoExistenUsuarioPerfilYAbonoActivo(): void
    {
        $uuid = UsuarioUuid::generate();
        $createdAt = new \DateTimeImmutable('2025-01-15 10:00:00');
        $updatedAt = new \DateTimeImmutable('2026-03-20 14:30:00');

        $usuario = Usuario::fromDatabase(
            $uuid,
            Email::fromString('anual@finguer.com'),
            UsuarioEstado::Activo,
            Rol::ClienteAnual,
            Locale::Es,
            null,
            $createdAt,
            $updatedAt,
        );

        $perfil = Perfil::create(
            $uuid,
            NombreCompleto::fromString('Maria Garcia'),
            null,
            null,
            'Empresa de prueba',
            DireccionPostal::create(
                'Calle Mayor 1',
                'Terrassa',
                '08221',
                'España',
            ),
        );

        $abono = Abono::fromDatabase(
            id: UsuarioUuid::generate(),
            usuarioUuid: $uuid,
            estado: AbonoEstado::Activo,
            fechaInicio: new \DateTimeImmutable('2026-01-01'),
            fechaFin: new \DateTimeImmutable('2026-12-31'),
            limiteReservas: 20,
            matricula: Matricula::fromString('1234ABC'),
            vehiculo: 'Coche de empresa',
            observaciones: 'Abono anual',
        );

        $usuarioRepository = $this->createStub(UsuarioRepositoryInterface::class);
        $usuarioRepository->method('findByUuid')->willReturn($usuario);
        $usuarioRepository->method('findPerfilByUuid')->willReturn($perfil);

        $abonoRepository = $this->createStub(AbonoRepositoryInterface::class);
        $abonoRepository->method('findActivoByUsuarioUuid')->willReturn($abono);

        $useCase = new ObtenerClienteAnualUseCase(
            $usuarioRepository,
            $abonoRepository,
        );

        $dto = $useCase->execute($uuid->toString());

        self::assertSame($uuid->toString(), $dto->uuid);
        self::assertSame('Maria Garcia', $dto->nombre);
        self::assertSame('anual@finguer.com', $dto->email);
        self::assertSame('Empresa de prueba', $dto->empresa);
        self::assertSame('Calle Mayor 1', $dto->direccion);
        self::assertSame('Terrassa', $dto->ciudad);
        self::assertSame('08221', $dto->codigoPostal);
        self::assertSame('España', $dto->pais);
        self::assertSame('cliente_anual', $dto->tipoRol);
        self::assertSame('es', $dto->locale);
        self::assertSame('2025-01-15 10:00:00', $dto->createdAt);
        self::assertSame('2026-03-20 14:30:00', $dto->updatedAt);
        self::assertSame('2026-01-01', $dto->fechaInicio);
        self::assertSame('2026-12-31', $dto->fechaFin);
        self::assertSame(20, $dto->limiteReservas);
        self::assertSame('1234ABC', $dto->matricula);
        self::assertSame('Coche de empresa', $dto->vehiculo);
        self::assertSame('Abono anual', $dto->observaciones);
        self::assertSame('activo', $dto->estado);
    }

    public function testDevuelveCamposOpcionalesVaciosCuandoNoHayPerfilNiAbonoActivo(): void
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::fromDatabase(
            $uuid,
            Email::fromString('anual@finguer.com'),
            UsuarioEstado::Activo,
            Rol::ClienteAnual,
            Locale::Es,
            null,
        );

        $usuarioRepository = $this->createStub(UsuarioRepositoryInterface::class);
        $usuarioRepository->method('findByUuid')->willReturn($usuario);
        $usuarioRepository->method('findPerfilByUuid')->willReturn(null);

        $abonoRepository = $this->createStub(AbonoRepositoryInterface::class);
        $abonoRepository->method('findActivoByUsuarioUuid')->willReturn(null);

        $useCase = new ObtenerClienteAnualUseCase(
            $usuarioRepository,
            $abonoRepository,
        );

        $dto = $useCase->execute($uuid->toString());

        self::assertSame('', $dto->nombre);
        self::assertNull($dto->empresa);
        self::assertNull($dto->nif);
        self::assertNull($dto->direccion);
        self::assertNull($dto->ciudad);
        self::assertNull($dto->codigoPostal);
        self::assertNull($dto->pais);
        self::assertNull($dto->telefono);
        self::assertNull($dto->fechaInicio);
        self::assertNull($dto->fechaFin);
        self::assertNull($dto->limiteReservas);
        self::assertNull($dto->vehiculo);
        self::assertNull($dto->matricula);
        self::assertNull($dto->observaciones);
        self::assertNull($dto->estado);
    }

    public function testLanzaExcepcionSiUuidEstaVacio(): void
    {
        $useCase = new ObtenerClienteAnualUseCase(
            $this->createStub(UsuarioRepositoryInterface::class),
            $this->createStub(AbonoRepositoryInterface::class),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MISSING_UUID');

        $useCase->execute('  ');
    }

    public function testLanzaExcepcionSiUuidEsInvalido(): void
    {
        $useCase = new ObtenerClienteAnualUseCase(
            $this->createStub(UsuarioRepositoryInterface::class),
            $this->createStub(AbonoRepositoryInterface::class),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('BAD_UUID');

        $useCase->execute('no-es-un-uuid-valido');
    }

    public function testLanzaExcepcionSiUsuarioNoExiste(): void
    {
        $usuarioRepository = $this->createStub(UsuarioRepositoryInterface::class);
        $usuarioRepository->method('findByUuid')->willReturn(null);

        $useCase = new ObtenerClienteAnualUseCase(
            $usuarioRepository,
            $this->createStub(AbonoRepositoryInterface::class),
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('NOT_FOUND');

        $useCase->execute(UsuarioUuid::generate()->toString());
    }
}
