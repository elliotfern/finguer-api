<?php

declare(strict_types=1);

namespace App\Application\Usuario\UseCase;

use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\CrearUsuarioDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;

final class AltaClienteUseCase
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarioRepository,
    ) {}

    public function execute(
        string $email,
        Locale $locale,
        ActualizarPerfilDTO $perfilDTO,
    ): UsuarioUuid {
        $emailVO = Email::fromString($email);

        $existente = $this->usuarioRepository->findByEmail($emailVO);

        if (null !== $existente) {
            return $existente->uuid();
        }

        $usuarioDTO = new CrearUsuarioDTO(
            email: $emailVO->value(),
            rol: Rol::Cliente,
            locale: $locale,
        );

        $usuario = UsuarioFactory::crear($usuarioDTO);
        $perfil = UsuarioFactory::crearPerfil($usuario->uuid(), $perfilDTO);

        $this->usuarioRepository->crearConPerfil($usuario, $perfil);

        return $usuario->uuid();
    }
}
