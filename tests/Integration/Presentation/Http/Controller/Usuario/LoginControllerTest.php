<?php

declare(strict_types=1);

namespace Tests\Integration\Presentation\Http\Controller\Usuario;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Security\JwtTokenService;
use Symfony\Component\HttpFoundation\Cookie;
use Tests\Integration\HttpIntegrationTestCase;

final class LoginControllerTest extends HttpIntegrationTestCase
{
    private const PASSWORD = 'Test-password-123';

    public function testLoginCorrectoDevuelveCookieJwt(): void
    {
        $uuid = UsuarioUuid::generate();
        $email = $this->crearUsuarioAutenticable($uuid);

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/login',
            [
                'email' => $email,
                'password' => self::PASSWORD,
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(200, $response->getStatusCode());

        $content = $response->getContent();

        self::assertNotFalse($content);

        $result = json_decode(
            $content,
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertTrue($result['success']);
        self::assertSame(
            'Has iniciado sesión correctamente.',
            $result['message'],
        );

        self::assertArrayHasKey('expiresAt', $result['data']);
        self::assertIsInt($result['data']['expiresAt']);

        $cookies = $response->headers->getCookies();

        $tokenCookie = null;

        foreach ($cookies as $cookie) {
            if ('token' === $cookie->getName()) {
                $tokenCookie = $cookie;
                break;
            }
        }

        self::assertInstanceOf(Cookie::class, $tokenCookie);
        self::assertNotEmpty($tokenCookie->getValue());
        self::assertTrue($tokenCookie->isHttpOnly());
        self::assertFalse($tokenCookie->isSecure());
        self::assertSame('/', $tokenCookie->getPath());
        self::assertSame(Cookie::SAMESITE_LAX, $tokenCookie->getSameSite());
        self::assertNull($tokenCookie->getDomain());

        self::assertSame(
            $result['data']['expiresAt'],
            $tokenCookie->getExpiresTime(),
        );

        $jwtService = static::getContainer()->get(JwtTokenService::class);

        self::assertInstanceOf(JwtTokenService::class, $jwtService);

        $claims = $jwtService->validate($tokenCookie->getValue());

        self::assertSame(
            $uuid->toString(),
            $claims->sub,
        );

        self::assertSame(
            $result['data']['expiresAt'],
            $claims->exp,
        );
    }

    public function testPasswordIncorrectaDevuelve401(): void
    {
        $uuid = UsuarioUuid::generate();
        $email = $this->crearUsuarioAutenticable($uuid);

        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/login',
            [
                'email' => $email,
                'password' => 'password-incorrecta',
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(401, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertSame(
            'Credenciales incorrectas.',
            $result['message'],
        );
        self::assertNull($result['data']);
    }

    public function testEmailAusenteDevuelve400(): void
    {
        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/login',
            [
                'password' => self::PASSWORD,
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertNotEmpty($result['errors']);
    }

    public function testPasswordAusenteDevuelve400(): void
    {
        $this->client->jsonRequest(
            'POST',
            '/api/usuaris/login',
            [
                'email' => 'test@finguer.com',
            ],
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertNotEmpty($result['errors']);
    }

    public function testJsonInvalidoDevuelve400(): void
    {
        $this->client->request(
            'POST',
            '/api/usuaris/login',
            server: [
                'CONTENT_TYPE' => 'application/json',
            ],
            content: '{"email":',
        );

        $response = $this->client->getResponse();

        self::assertSame(400, $response->getStatusCode());

        $result = json_decode(
            $response->getContent() ?: '',
            true,
            512,
            JSON_THROW_ON_ERROR,
        );

        self::assertFalse($result['success']);
        self::assertNotEmpty($result['errors']);
    }

    private function crearUsuarioAutenticable(
        UsuarioUuid $uuid,
    ): string {
        $email = 'login_'.bin2hex(random_bytes(8)).'@finguer-test.com';

        $passwordHash = password_hash(
            self::PASSWORD,
            PASSWORD_BCRYPT,
        );

        $this->connection->insert(
            'usuarios',
            [
                'uuid' => $uuid->toBytes(),
                'email' => $email,
                'estado' => 'activo',
                'password' => $passwordHash,
                'tipo_rol' => 'admin',
                'locale' => 'es',
            ],
        );

        return $email;
    }
}
