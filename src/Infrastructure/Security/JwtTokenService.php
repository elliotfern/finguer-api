<?php

declare(strict_types=1);

namespace App\Infrastructure\Security;

use App\Application\Usuario\Security\JwtServiceInterface;
use Firebase\JWT\JWT;
use Firebase\JWT\Key;

final class JwtTokenService implements JwtServiceInterface
{
    private const ALGORITHM = 'HS256';

    public function __construct(
        private readonly string $secret,
    ) {
        if ('' === trim($this->secret)) {
            throw new \InvalidArgumentException('El secreto JWT no puede estar vacío.');
        }
    }

    /**
     * @param array<string, int|string> $payload
     */
    public function generate(array $payload): string
    {
        return JWT::encode(
            $payload,
            $this->secret,
            self::ALGORITHM,
        );
    }

    public function validate(string $token): \stdClass
    {
        $headers = new \stdClass();

        $payload = JWT::decode(
            $token,
            new Key($this->secret, self::ALGORITHM),
            $headers,
        );

        if (self::ALGORITHM !== ($headers->alg ?? null)) {
            throw new \UnexpectedValueException('Algoritmo JWT no válido.');
        }

        if (
            !isset($payload->sub)
            || !is_string($payload->sub)
            || !isset($payload->iat)
            || !is_numeric($payload->iat)
            || !isset($payload->exp)
            || !is_numeric($payload->exp)
        ) {
            throw new \UnexpectedValueException('Payload JWT no válido.');
        }

        return $payload;
    }
}
