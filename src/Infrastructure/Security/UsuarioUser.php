<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Rol;
use Symfony\Component\Security\Core\User\UserInterface;

final class UsuarioUser implements UserInterface
{
    public function __construct(
        private readonly Usuario $usuario,
    ) {}

    /**
     * @return list<string>
     */
    public function getRoles(): array
    {
        return [
            match ($this->usuario->rol()) {
                Rol::Admin => 'ROLE_ADMIN',
                Rol::Trabajador => 'ROLE_TRABAJADOR',
                Rol::Cliente => 'ROLE_CLIENTE',
                Rol::ClienteAnual => 'ROLE_CLIENTE_ANUAL',
            },
        ];
    }

    public function getUserIdentifier(): string
    {
        return $this->usuario->uuid()->toString();
    }

    public function usuario(): Usuario
    {
        return $this->usuario;
    }
}
