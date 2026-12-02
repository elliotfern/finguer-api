<?php

declare(strict_types=1);

namespace App\Presentation\Http\Controller\Usuario;

use App\Application\Shared\Exception\AuthException;
use App\Application\Usuario\UseCase\LoginUserUseCase;
use App\Infrastructure\Http\Message\ApiMessages;
use App\Infrastructure\Http\Response\ApiResponseFactory;
use Symfony\Component\HttpFoundation\Cookie;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;

final class LoginController
{
    private const COOKIE_NAME = 'token';

    private const COOKIE_PATH = '/';

    public function __construct(
        private readonly LoginUserUseCase $loginUser,
        private readonly ApiResponseFactory $responseFactory,
    ) {}

    #[Route(
        '/api/usuaris/login',
        name: 'api_usuario_login',
        methods: ['POST'],
    )]
    public function __invoke(Request $request): JsonResponse
    {
        $payload = json_decode($request->getContent(), true);

        if (
            !is_array($payload)
            || !isset($payload['email'], $payload['password'])
            || !is_string($payload['email'])
            || !is_string($payload['password'])
            || '' === trim($payload['email'])
            || '' === $payload['password']
        ) {
            return $this->responseFactory->error(
                ApiMessages::error('peticion_no_valida'),
                [
                    'credentials' => 'Email y contraseña son obligatorios.',
                ],
                400,
            );
        }

        try {
            $result = $this->loginUser->execute(
                trim($payload['email']),
                $payload['password'],
            );

            $response = $this->responseFactory->success(
                ApiMessages::success('loginOk'),
                [
                    'expiresAt' => $result['expiresAt'],
                ],
            );

            $host = $request->getHost();

            $isProduction = (
                'finguer.com' === $host
                || str_ends_with($host, '.finguer.com')
            );

            $cookie = Cookie::create(
                self::COOKIE_NAME,
                $result['token'],
            )
                ->withExpires(new \DateTimeImmutable('@'.$result['expiresAt']))
                ->withPath(self::COOKIE_PATH)
                ->withSecure($isProduction)
                ->withHttpOnly(true)
                ->withSameSite(Cookie::SAMESITE_LAX);

            if ($isProduction) {
                $cookie = $cookie->withDomain('.finguer.com');
            }

            $response->headers->setCookie($cookie);

            return $response;
        } catch (AuthException) {
            return $this->responseFactory->error(
                'Credenciales incorrectas.',
                [],
                401,
            );
        } catch (\Throwable $exception) {
            error_log(
                '[FINGUER] LoginController: '.$exception->getMessage(),
            );

            return $this->responseFactory->error(
                ApiMessages::error('internal'),
                [],
                500,
            );
        }
    }
}
