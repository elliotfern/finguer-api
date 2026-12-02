<?php

declare(strict_types=1);

namespace App\Application\Usuario\UseCase;

use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Transaction\TransactionManagerInterface;
use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\CrearAbonoDTO;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Application\Usuario\Schema\UsuarioSchema;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Repository\AbonoRepositoryInterface;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;

final class CrearClienteAnualUseCase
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
        $usuarioData = SchemaProcessor::process(
            array_merge($input, ['tipo_rol' => 'cliente_anual']),
            UsuarioSchema::create(),
        );

        $perfilData = SchemaProcessor::process(
            $input,
            UsuarioSchema::actualizarPerfil(),
        );

        $this->transactionManager->beginTransaction();

        try {
            $email = Email::fromString($usuarioData['email']);

            $usuario = $this->usuarioRepository->findByEmail($email);

            if (null === $usuario) {
                $usuarioDTO = CrearUsuarioDTO::fromArray(
                    array_merge(
                        $usuarioData,
                        ['tipo_rol' => 'cliente_anual'],
                    ),
                );

                $usuario = UsuarioFactory::crear($usuarioDTO);

                $this->usuarioRepository->save($usuario);
            }

            $perfilDTO = ActualizarPerfilDTO::fromArray($perfilData);

            $perfil = UsuarioFactory::crearPerfil(
                $usuario->uuid(),
                $perfilDTO,
            );

            $this->usuarioRepository->savePerfil($perfil);

            $abonoData = SchemaProcessor::process(
                array_merge(
                    $input,
                    [
                        'usuario_uuid' => $usuario->uuid()->toString(),
                    ],
                ),
                UsuarioSchema::crearAbono(),
            );

            $abonoDTO = CrearAbonoDTO::fromArray($abonoData);

            $abono = UsuarioFactory::crearAbono($abonoDTO);

            $this->abonoRepository->save($abono);

            $this->transactionManager->commit();

            return $usuario;
        } catch (\Throwable $exception) {
            $this->transactionManager->rollBack();

            throw $exception;
        }
    }
}
