<?php

declare(strict_types=1);

namespace App\Domain\Usuario\Repository;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Perfil;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\ValueObjects\UsuarioListado;
use App\Domain\Usuario\ValueObjects\UsuarioListCriteria;

interface UsuarioRepositoryInterface
{
    public function findByUuid(UsuarioUuid $uuid): ?Usuario;

    public function findByEmail(Email $email): ?Usuario;

    public function findPerfilByUuid(UsuarioUuid $uuid): ?Perfil;

    public function save(Usuario $usuario): void;

    public function update(Usuario $usuario): void;

    public function savePerfil(Perfil $perfil): void;

    public function existsEmail(Email $email): bool;

    public function findByCriteria(
        UsuarioListCriteria $criteria,
    ): UsuarioListado;

    public function crearConPerfil(Usuario $usuario, Perfil $perfil): void;
}
