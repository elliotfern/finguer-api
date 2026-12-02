<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Usuario\UseCase\ListarUsuariosUseCase;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Domain\Usuario\ValueObjects\UsuarioListado;
use App\Domain\Usuario\ValueObjects\UsuarioListCriteria;
use App\Domain\Usuario\ValueObjects\UsuarioResumen;
use PHPUnit\Framework\TestCase;

final class ListarUsuariosUseCaseTest extends TestCase
{
    public function testExecuteMapsDomainListingToApplicationDto(): void
    {
        $criteria = UsuarioListCriteria::fromRequest([
            'q' => 'maria',
            'role' => 'cliente_anual',
        ]);

        $uuid = UsuarioUuid::generate();
        $createdAt = new \DateTimeImmutable('2026-07-01 10:00:00');

        $resumen = new UsuarioResumen(
            uuid: $uuid,
            nombre: 'Maria Garcia',
            email: 'maria@example.com',
            telefono: '600111222',
            rol: Rol::ClienteAnual,
            createdAt: $createdAt,
        );

        $listado = new UsuarioListado([$resumen], 1);

        $repository = $this->createMock(UsuarioRepositoryInterface::class);
        $repository
            ->expects(self::once())
            ->method('findByCriteria')
            ->with($criteria)
            ->willReturn($listado);

        $useCase = new ListarUsuariosUseCase($repository);
        $result = $useCase->execute($criteria);

        self::assertSame(1, $result->total);
        self::assertCount(1, $result->items);

        $item = $result->items[0];

        self::assertSame($uuid->toString(), $item->uuid);
        self::assertSame('Maria Garcia', $item->nombre);
        self::assertSame('maria@example.com', $item->email);
        self::assertSame('600111222', $item->telefono);
        self::assertSame('cliente_anual', $item->tipoRol);
        self::assertSame('2026-07-01 10:00:00', $item->createdAt);
    }

    public function testExecuteReturnsNullCreatedAtWhenSummaryHasNoDate(): void
    {
        $criteria = UsuarioListCriteria::fromRequest([]);
        $uuid = UsuarioUuid::generate();

        $resumen = new UsuarioResumen(
            uuid: $uuid,
            nombre: 'Test',
            email: 'test@example.com',
            telefono: '',
            rol: Rol::Cliente,
            createdAt: null,
        );

        $listado = new UsuarioListado([$resumen], 1);

        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $repository
            ->method('findByCriteria')
            ->willReturn($listado);

        $useCase = new ListarUsuariosUseCase($repository);
        $result = $useCase->execute($criteria);

        self::assertNull($result->items[0]->createdAt);
    }

    public function testExecuteReturnsEmptyResultWhenRepositoryFindsNothing(): void
    {
        $criteria = UsuarioListCriteria::fromRequest([]);
        $emptyListado = new UsuarioListado([], 0);

        $repository = $this->createStub(UsuarioRepositoryInterface::class);
        $repository
            ->method('findByCriteria')
            ->willReturn($emptyListado);

        $useCase = new ListarUsuariosUseCase($repository);
        $result = $useCase->execute($criteria);

        self::assertSame(0, $result->total);
        self::assertSame([], $result->items);
    }
}
