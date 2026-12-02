<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Usuario\UseCase\ObtenerUsuarioUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Domain\Usuario\ValueObjects\DireccionPostal;
use App\Domain\Usuario\ValueObjects\NombreCompleto;
use PHPUnit\Framework\TestCase;

final class ObtenerUsuarioUseCaseTest extends TestCase
{
    public function testDevuelveDtoCompletoCuandoUsuarioYPerfilExisten(): void
    {
        $uuid = UsuarioUuid::generate();
        $createdAt = new \DateTimeImmutable('2025-01-15 10:00:00');
        $updatedAt = new \DateTimeImmutable('2026-03-20 14:30:00');

        $usuario = Usuario::fromDatabase(
            $uuid,
            Email::fromString('test@finguer.com'),
            UsuarioEstado::Activo,
            Rol::Cliente,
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
            null,
            DireccionPostal::create('Calle Mayor 1', 'Terrassa', '08221'),
        );

        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $repository->method('findByUuid')->willReturn($usuario);
        $repository->method('findPerfilByUuid')->willReturn($perfil);

        $useCase = new ObtenerUsuarioUseCase($repository);
        $dto = $useCase->execute($uuid->toString());

        self::assertSame($uuid->toString(), $dto->uuid);
        self::assertSame('Maria Garcia', $dto->nombre);
        self::assertSame('test@finguer.com', $dto->email);
        self::assertSame('activo', $dto->estado);
        self::assertSame('Terrassa', $dto->ciudad);
        self::assertSame('cliente', $dto->tipoRol);
        self::assertSame('es', $dto->locale);
        self::assertSame('2025-01-15 10:00:00', $dto->createdAt);
        self::assertSame('2026-03-20 14:30:00', $dto->updatedAt);
    }

    public function testDevuelveDtoConCamposVaciosCuandoNoHayPerfil(): void
    {
        $uuid = UsuarioUuid::generate();

        $usuario = Usuario::fromDatabase(
            $uuid,
            Email::fromString('test@finguer.com'),
            UsuarioEstado::Activo,
            Rol::Cliente,
            Locale::Es,
            null,
        );

        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $repository->method('findByUuid')->willReturn($usuario);
        $repository->method('findPerfilByUuid')->willReturn(null);

        $useCase = new ObtenerUsuarioUseCase($repository);
        $dto = $useCase->execute($uuid->toString());

        self::assertSame('', $dto->nombre);
        self::assertNull($dto->empresa);
        self::assertNull($dto->nif);
        self::assertNull($dto->direccion);
        self::assertNull($dto->ciudad);
        self::assertNull($dto->codigoPostal);
        self::assertNull($dto->pais);
        self::assertNull($dto->telefono);
    }

    public function testLanzaExcepcionSiUuidEstaVacio(): void
    {
        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $useCase = new ObtenerUsuarioUseCase($repository);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('MISSING_UUID');

        $useCase->execute('');
    }

    public function testLanzaExcepcionSiUuidEsInvalido(): void
    {
        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $useCase = new ObtenerUsuarioUseCase($repository);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('BAD_UUID');

        $useCase->execute('no-es-un-uuid-valido');
    }

    public function testLanzaExcepcionSiUsuarioNoExiste(): void
    {
        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $repository->method('findByUuid')->willReturn(null);

        $useCase = new ObtenerUsuarioUseCase($repository);

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('NOT_FOUND');

        $useCase->execute(UsuarioUuid::generate()->toString());
    }
}
