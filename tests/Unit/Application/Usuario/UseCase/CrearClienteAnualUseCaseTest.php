<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\UseCase;

use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Application\Usuario\UseCase\CrearClienteAnualUseCase;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Usuario\Entity\Abono;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Repository\AbonoRepositoryInterface;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use PHPUnit\Framework\TestCase;

final class CrearClienteAnualUseCaseTest extends TestCase
{
    public function testCreaUsuarioPerfilYAbonoYConfirmaLaTransaccion(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createMock(AbonoRepositoryInterface::class);

        $transactionManager
            ->expects(self::once())
            ->method('beginTransaction');

        $transactionManager
            ->expects(self::once())
            ->method('commit');

        $transactionManager
            ->expects(self::never())
            ->method('rollBack');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->with(self::callback(
                static fn (Email $email): bool => 'nuevo.cliente@example.com' === (string) $email,
            ))
            ->willReturn(null);

        $usuarioRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::isInstanceOf(Usuario::class));

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil')
            ->with(self::isInstanceOf(Perfil::class));

        $abonoRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::isInstanceOf(Abono::class));

        $useCase = new CrearClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $usuario = $useCase->execute($this->datosCliente());

        self::assertInstanceOf(Usuario::class, $usuario);
    }

    public function testReutilizaUsuarioExistenteSinVolverACrearlo(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createMock(AbonoRepositoryInterface::class);

        $usuarioExistente = UsuarioFactory::crear(
            CrearUsuarioDTO::fromArray([
                'email' => 'existente@example.com',
                'tipo_rol' => 'cliente_anual',
            ]),
        );

        $transactionManager
            ->expects(self::once())
            ->method('beginTransaction');

        $transactionManager
            ->expects(self::once())
            ->method('commit');

        $transactionManager
            ->expects(self::never())
            ->method('rollBack');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn($usuarioExistente);

        $usuarioRepository
            ->expects(self::never())
            ->method('save');

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil')
            ->with(self::isInstanceOf(Perfil::class));

        $abonoRepository
            ->expects(self::once())
            ->method('save')
            ->with(self::isInstanceOf(Abono::class));

        $useCase = new CrearClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        $usuario = $useCase->execute(
            $this->datosCliente('existente@example.com'),
        );

        self::assertSame($usuarioExistente, $usuario);
    }

    public function testRevierteLaTransaccionSiFallaLaCreacionDelAbono(): void
    {
        $transactionManager = $this->createMock(TransactionManagerInterface::class);
        $usuarioRepository = $this->createMock(UsuarioRepositoryInterface::class);
        $abonoRepository = $this->createMock(AbonoRepositoryInterface::class);

        $transactionManager
            ->expects(self::once())
            ->method('beginTransaction');

        $transactionManager
            ->expects(self::never())
            ->method('commit');

        $transactionManager
            ->expects(self::once())
            ->method('rollBack');

        $usuarioRepository
            ->expects(self::once())
            ->method('findByEmail')
            ->willReturn(null);

        $usuarioRepository
            ->expects(self::once())
            ->method('save');

        $usuarioRepository
            ->expects(self::once())
            ->method('savePerfil');

        $abonoRepository
            ->expects(self::once())
            ->method('save')
            ->willThrowException(
                new \RuntimeException('Error al guardar el abono.'),
            );

        $useCase = new CrearClienteAnualUseCase(
            $transactionManager,
            $usuarioRepository,
            $abonoRepository,
        );

        try {
            $useCase->execute($this->datosCliente());
            self::fail('Se esperaba una excepción al guardar el abono.');
        } catch (\RuntimeException $exception) {
            self::assertSame(
                'Error al guardar el abono.',
                $exception->getMessage(),
            );
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function datosCliente(string $email = 'nuevo.cliente@example.com'): array
    {
        return [
            'email' => $email,
            'nombre' => 'Juan Pérez',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2027-01-01',
            'matricula' => '1234ABC',
        ];
    }
}
