<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Core\User\UserInterface;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\EntryPoint\AuthenticationEntryPointInterface;

final class JwtAuthenticator extends AbstractAuthenticator implements AuthenticationEntryPointInterface
{
    public function __construct(
        private readonly JwtTokenService $jwtTokenService,
        private readonly UsuarioRepositoryInterface $usuarioRepository,
    ) {}

    public function supports(Request $request): bool
    {
        if (1 === preg_match('#^/api/doc(?:\.json)?$#', $request->getPathInfo())) {
            return true;
        }

        $token = $request->cookies->get('token');

        return is_string($token) && '' !== $token;
    }

    public function authenticate(Request $request): Passport
    {
        $token = $request->cookies->get('token');

        if (!is_string($token) || '' === $token) {
            throw new BadCredentialsException('Token de autenticación no encontrado.');
        }

        try {
            $payload = $this->jwtTokenService->validate($token);
        } catch (\Throwable $exception) {
            throw new BadCredentialsException('Token de autenticación no válido.', 0, $exception);
        }

        return new SelfValidatingPassport(
            new UserBadge(
                $payload->sub,
                fn (string $userIdentifier): UserInterface => $this->loadUser($userIdentifier),
            ),
        );
    }

    public function onAuthenticationSuccess(
        Request $request,
        TokenInterface $token,
        string $firewallName,
    ): ?Response {
        return null;
    }

    public function onAuthenticationFailure(
        Request $request,
        AuthenticationException $exception,
    ): Response {
        return $this->unauthorizedResponse();
    }

    public function start(
        Request $request,
        ?AuthenticationException $authException = null,
    ): Response {
        return $this->unauthorizedResponse();
    }

    private function loadUser(string $userIdentifier): UsuarioUser
    {
        try {
            $uuid = UsuarioUuid::fromString($userIdentifier);
        } catch (\InvalidArgumentException $exception) {
            throw new UserNotFoundException('Usuario no encontrado.', 0, $exception);
        }

        $usuario = $this->usuarioRepository->findByUuid($uuid);

        if (
            !$usuario instanceof Usuario
            || UsuarioEstado::Activo !== $usuario->estado()
        ) {
            throw new UserNotFoundException('Usuario no encontrado.');
        }

        return new UsuarioUser($usuario);
    }

    private function unauthorizedResponse(): JsonResponse
    {
        return new JsonResponse([
            'success' => false,
            'message' => 'Autenticación requerida.',
            'errors' => [],
            'meta' => [],
            'data' => null,
        ], Response::HTTP_UNAUTHORIZED);
    }
}
