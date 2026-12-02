<?php

declare(strict_types=1);

namespace App\Application\Usuario\UseCase;

use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Exception\EmailUsuarioDuplicadoException;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;

final class CrearUsuarioUseCase
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarioRepository,
    ) {}

    public function execute(
        CrearUsuarioDTO $usuarioDTO,
        ActualizarPerfilDTO $perfilDTO,
    ): Usuario {
        $email = Email::fromString($usuarioDTO->email);

        if (null !== $this->usuarioRepository->findByEmail($email)) {
            throw EmailUsuarioDuplicadoException::paraEmail($email->value());
        }

        $usuario = UsuarioFactory::crear($usuarioDTO);
        $perfil = UsuarioFactory::crearPerfil($usuario->uuid(), $perfilDTO);

        $this->usuarioRepository->crearConPerfil($usuario, $perfil);

        return $usuario;
    }
}
