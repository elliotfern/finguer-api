<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Security;

use App\Domain\Shared\ValueObjects\Email;
use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Domain\Usuario\Entity\Usuario;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use App\Domain\Usuario\Enums\UsuarioEstado;
use App\Domain\Usuario\Repository\UsuarioRepositoryInterface;
use App\Infrastructure\Security\JwtAuthenticator;
use App\Infrastructure\Security\JwtTokenService;
use App\Infrastructure\Security\UsuarioUser;
use PHPUnit\Framework\TestCase;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\BadCredentialsException;
use Symfony\Component\Security\Core\Exception\UserNotFoundException;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;

final class JwtAuthenticatorTest extends TestCase
{
    private const JWT_SECRET = 'test-secret-for-jwt-authenticator-at-least-32-bytes';

    private JwtTokenService $jwtTokenService;

    private UsuarioRepositoryInterface $usuarioRepository;

    private JwtAuthenticator $authenticator;

    protected function setUp(): void
    {
        $this->jwtTokenService = new JwtTokenService(self::JWT_SECRET);

        $this->usuarioRepository = $this->createStub(
            UsuarioRepositoryInterface::class,
        );

        $this->authenticator = new JwtAuthenticator(
            $this->jwtTokenService,
            $this->usuarioRepository,
        );
    }

    public function testSupportsReturnsFalseWithoutCookie(): void
    {
        $request = Request::create('/');

        self::assertFalse($this->authenticator->supports($request));
    }

    public function testSupportsReturnsFalseWithEmptyCookie(): void
    {
        $request = Request::create('/');
        $request->cookies->set('token', '');

        self::assertFalse($this->authenticator->supports($request));
    }

    public function testSupportsReturnsTrueWithTokenCookie(): void
    {
        $request = $this->createAuthenticatedRequest();

        self::assertTrue($this->authenticator->supports($request));
    }

    public function testAuthenticateReturnsSelfValidatingPassport(): void
    {
        $usuario = $this->createUsuario();

        $repository = $this->createStub(
            UsuarioRepositoryInterface::class,
        );

        $repository
            ->method('findByUuid')
            ->willReturn($usuario);

        $this->usuarioRepository = $repository;

        $this->authenticator = new JwtAuthenticator(
            $this->jwtTokenService,
            $this->usuarioRepository,
        );

        $request = $this->createAuthenticatedRequest(
            $usuario->uuid()->toString(),
        );

        $passport = $this->authenticator->authenticate($request);

        self::assertInstanceOf(
            SelfValidatingPassport::class,
            $passport,
        );

        $badge = $passport->getBadge(UserBadge::class);

        self::assertInstanceOf(UserBadge::class, $badge);
        self::assertInstanceOf(UsuarioUser::class, $badge->getUser());
    }

    public function testAuthenticateRejectsMissingToken(): void
    {
        $request = Request::create('/');

        $this->expectException(BadCredentialsException::class);

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateRejectsInvalidToken(): void
    {
        $request = Request::create('/');
        $request->cookies->set('token', 'invalid-token');

        $this->expectException(BadCredentialsException::class);

        $this->authenticator->authenticate($request);
    }

    public function testAuthenticateRejectsInvalidUuid(): void
    {
        $request = $this->createAuthenticatedRequest('invalid-uuid');

        $passport = $this->authenticator->authenticate($request);
        $badge = $passport->getBadge(UserBadge::class);

        self::assertInstanceOf(UserBadge::class, $badge);

        $this->expectException(UserNotFoundException::class);

        $badge->getUser();
    }

    public function testAuthenticateRejectsNonexistentUser(): void
    {
        $repository = $this->createStub(
            UsuarioRepositoryInterface::class,
        );

        $repository
            ->method('findByUuid')
            ->willReturn(null);

        $this->usuarioRepository = $repository;

        $this->authenticator = new JwtAuthenticator(
            $this->jwtTokenService,
            $this->usuarioRepository,
        );

        $uuid = UsuarioUuid::generate();

        $request = $this->createAuthenticatedRequest(
            $uuid->toString(),
        );

        $passport = $this->authenticator->authenticate($request);
        $badge = $passport->getBadge(UserBadge::class);

        self::assertInstanceOf(UserBadge::class, $badge);

        $this->expectException(UserNotFoundException::class);

        $badge->getUser();
    }

    public function testAuthenticateRejectsInactiveUser(): void
    {
        $usuario = $this->createUsuario(
            UsuarioEstado::Bloqueado,
        );

        $repository = $this->createStub(
            UsuarioRepositoryInterface::class,
        );

        $repository
            ->method('findByUuid')
            ->willReturn($usuario);

        $this->usuarioRepository = $repository;

        $this->authenticator = new JwtAuthenticator(
            $this->jwtTokenService,
            $this->usuarioRepository,
        );

        $request = $this->createAuthenticatedRequest(
            $usuario->uuid()->toString(),
        );

        $passport = $this->authenticator->authenticate($request);
        $badge = $passport->getBadge(UserBadge::class);

        self::assertInstanceOf(UserBadge::class, $badge);

        $this->expectException(UserNotFoundException::class);

        $badge->getUser();
    }

    public function testAuthenticationSuccessReturnsNull(): void
    {
        $request = Request::create('/');
        $token = $this->createStub(TokenInterface::class);

        self::assertNull(
            $this->authenticator->onAuthenticationSuccess(
                $request,
                $token,
                'main',
            ),
        );
    }

    public function testAuthenticationFailureReturnsUnauthorizedResponse(): void
    {
        $response = $this->authenticator->onAuthenticationFailure(
            Request::create('/'),
            new AuthenticationException('Authentication failed.'),
        );

        self::assertInstanceOf(Response::class, $response);

        self::assertSame(
            Response::HTTP_UNAUTHORIZED,
            $response->getStatusCode(),
        );

        self::assertSame(
            [
                'success' => false,
                'message' => 'Autenticación requerida.',
                'errors' => [],
                'meta' => [],
                'data' => null,
            ],
            json_decode(
                (string) $response->getContent(),
                true,
                512,
                JSON_THROW_ON_ERROR,
            ),
        );
    }

    public function testStartReturnsUnauthorizedResponse(): void
    {
        $response = $this->authenticator->start(Request::create('/'));

        self::assertSame(
            Response::HTTP_UNAUTHORIZED,
            $response->getStatusCode(),
        );
    }

    private function createAuthenticatedRequest(
        ?string $uuid = null,
    ): Request {
        $request = Request::create('/');

        $request->cookies->set(
            'token',
            $this->jwtTokenService->generate([
                'sub' => $uuid ?? UsuarioUuid::generate()->toString(),
                'iat' => time(),
                'exp' => time() + 3600,
            ]),
        );

        return $request;
    }

    private function createUsuario(
        UsuarioEstado $estado = UsuarioEstado::Activo,
    ): Usuario {
        return Usuario::fromDatabase(
            UsuarioUuid::generate(),
            Email::fromString('admin@finguer.com'),
            $estado,
            Rol::Admin,
            Locale::Es,
            'hashed-password',
        );
    }
}
