<?php

declare(strict_types=1);

namespace App\Application\Usuario\UseCase;

use App\Application\Shared\Exception\AuthException;
use App\Application\Usuario\Security\JwtServiceInterface;
use App\Application\Usuario\Security\PasswordVerifierInterface;
use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;

final class LoginUserUseCase
{
    private const TOKEN_DURATION = 10 * 24 * 60 * 60;

    public function __construct(
        private readonly UsuarioRepositoryInterface $repository,
        private readonly PasswordVerifierInterface $passwordVerifier,
        private readonly JwtServiceInterface $jwtService,
    ) {}

    /**
     * @return array{
     *     token: string,
     *     expiresAt: int,
     *     message: string
     * }
     */
    public function execute(string $email, string $password): array
    {
        $emailVO = Email::fromString($email);

        $user = $this->repository->findByEmail($emailVO);

        if (null === $user) {
            throw new AuthException('Credencials invàlides.');
        }

        if (UsuarioEstado::Activo !== $user->estado()) {
            throw new AuthException('Credencials invàlides.');
        }

        if (!$user->hasPassword()) {
            throw new AuthException('Credencials invàlides.');
        }

        $passwordHash = $user->password();

        if (
            null === $passwordHash
            || !$this->passwordVerifier->verify($password, $passwordHash)
        ) {
            throw new AuthException('Credencials invàlides.');
        }

        if (!in_array($user->rol(), [Rol::Admin, Rol::Trabajador], true)) {
            throw new AuthException('Credencials invàlides.');
        }

        $issuedAt = time();
        $expiration = $issuedAt + self::TOKEN_DURATION;

        $token = $this->jwtService->generate([
            'sub' => $user->uuid()->toString(),
            'iat' => $issuedAt,
            'exp' => $expiration,
        ]);

        return [
            'token' => $token,
            'expiresAt' => $expiration,
            'message' => 'Accés autoritzat, accedint a la intranet...',
        ];
    }
}
