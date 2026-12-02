<?php

declare(strict_types=1);

namespace App\Application\Usuario\UseCase;

use App\Application\Usuario\DTO\ActualizarPerfilDTO;
use App\Application\Usuario\DTO\ActualizarUsuarioDTO;
use App\Application\Usuario\Factory\UsuarioFactory;
use App\Application\Usuario\Security\PasswordHasherInterface;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Exception\EmailUsuarioDuplicadoException;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;

final class ActualizarUsuarioUseCase
{
    public function __construct(
        private readonly UsuarioRepositoryInterface $usuarioRepository,
        private readonly PasswordHasherInterface $passwordHasher,
    ) {}

    public function execute(
        string $uuidString,
        ActualizarUsuarioDTO $usuarioDTO,
        ?ActualizarPerfilDTO $perfilDTO = null,
    ): Usuario {
        if ('' === trim($uuidString)) {
            throw new \InvalidArgumentException('MISSING_UUID');
        }

        $uuid = UsuarioUuid::fromString($uuidString);

        $usuarioExistente = $this->usuarioRepository->findByUuid($uuid);

        if (null === $usuarioExistente) {
            throw new \RuntimeException('NOT_FOUND');
        }

        $email = Email::fromString($usuarioDTO->email);

        $usuarioConEmail = $this->usuarioRepository->findByEmail($email);

        if (
            null !== $usuarioConEmail
            && !$usuarioConEmail->uuid()->equals($uuid)
        ) {
            throw EmailUsuarioDuplicadoException::paraEmail($email->value());
        }

        $password = $usuarioExistente->passwordHash();
        $plainPassword = trim($usuarioDTO->password ?? '');

        if ('' !== $plainPassword) {
            $password = $this->passwordHasher->hash($plainPassword);
        }

        $usuarioActualizado = Usuario::fromDatabase(
            uuid: $usuarioExistente->uuid(),
            email: $email,
            estado: $usuarioExistente->estado(),
            rol: $usuarioDTO->rol ?? $usuarioExistente->rol(),
            locale: $usuarioDTO->locale ?? $usuarioExistente->locale(),
            password: $password,
            createdAt: $usuarioExistente->createdAt(),
            updatedAt: new \DateTimeImmutable(),
        );

        $this->usuarioRepository->update($usuarioActualizado);

        if (null !== $perfilDTO) {
            $perfil = UsuarioFactory::crearPerfil($uuid, $perfilDTO);

            $this->usuarioRepository->savePerfil($perfil);
        }

        return $usuarioActualizado;
    }
}
