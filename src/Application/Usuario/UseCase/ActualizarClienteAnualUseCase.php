<?php

declare(strict_types=1);

namespace App\Application\Usuario\UseCase;

use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\CrearAbonoDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Application\Usuario\Schema\UsuarioSchema;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Abono;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\AbonoEstado;
use App\Domain\Usuario\Repository\AbonoRepositoryInterface;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Domain\Usuario\ValueObjects\Matricula;

final class ActualizarClienteAnualUseCase
{
    public function __construct(
        private readonly TransactionManagerInterface $transactionManager,
        private readonly UsuarioRepositoryInterface $usuarioRepository,
        private readonly AbonoRepositoryInterface $abonoRepository,
    ) {}

    /**
     * @param array<string, mixed> $input
     */
    public function execute(array $input): Usuario
    {
        $uuidString = trim((string) ($input['uuid'] ?? ''));

        if ('' === $uuidString) {
            throw new \InvalidArgumentException('MISSING_UUID');
        }

        $uuid = UsuarioUuid::fromString($uuidString);

        $usuario = $this->usuarioRepository->findByUuid($uuid);

        if (null === $usuario) {
            throw new \InvalidArgumentException('NOT_FOUND');
        }

        $this->transactionManager->beginTransaction();

        try {
            $perfilData = SchemaProcessor::process(
                $input,
                UsuarioSchema::actualizarPerfil(),
            );

            $perfilDTO = ActualizarPerfilDTO::fromArray($perfilData);

            $perfil = UsuarioFactory::crearPerfil(
                $uuid,
                $perfilDTO,
            );

            $this->usuarioRepository->savePerfil($perfil);

            $abonoData = SchemaProcessor::process(
                array_merge(
                    $input,
                    ['usuario_uuid' => $uuidString],
                ),
                UsuarioSchema::crearAbono(),
            );

            $abonoDTO = CrearAbonoDTO::fromArray($abonoData);

            $abonoExistente = $this->abonoRepository
                ->findByUsuarioUuid($uuid)[0] ?? null;

            $estadoInput = $input['estado'] ?? null;

            $estado = is_string($estadoInput)
                ? AbonoEstado::tryFrom($estadoInput)
                : null;

            $abono = Abono::fromDatabase(
                id: $abonoExistente?->id() ?? UsuarioUuid::generate(),
                usuarioUuid: $uuid,
                estado: $estado
                    ?? $abonoExistente?->estado()
                    ?? AbonoEstado::Activo,
                fechaInicio: new \DateTimeImmutable(
                    $abonoDTO->fechaInicio,
                ),
                fechaFin: new \DateTimeImmutable(
                    $abonoDTO->fechaFin,
                ),
                limiteReservas: $abonoDTO->limiteReservas,
                matricula: Matricula::fromString(
                    $abonoDTO->matricula,
                ),
                vehiculo: $abonoDTO->vehiculo,
                observaciones: $abonoDTO->observaciones,
            );

            $this->abonoRepository->save($abono);

            $this->transactionManager->commit();

            return $usuario;
        } catch (\Throwable $exception) {
            $this->transactionManager->rollBack();

            throw $exception;
        }
    }
}
