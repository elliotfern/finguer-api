<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Security;

use App\Infrastructure\Security\JwtTokenService;
use Firebase\JWT\ExpiredException;
use Firebase\JWT\JWT;
use Firebase\JWT\SignatureInvalidException;
use PHPUnit\Framework\TestCase;

final class JwtTokenServiceTest extends TestCase
{
    private const SECRET = 'test-secret-for-jwt-unit-tests-at-least-32-bytes';

    private JwtTokenService $service;

    protected function setUp(): void
    {
        $this->service = new JwtTokenService(self::SECRET);
    }

    public function testGenerateAndValidateToken(): void
    {
        $issuedAt = time();
        $expiration = $issuedAt + 3600;

        $token = $this->service->generate([
            'sub' => '01900000-0000-7000-8000-000000000001',
            'iat' => $issuedAt,
            'exp' => $expiration,
        ]);

        $payload = $this->service->validate($token);

        self::assertSame(
            '01900000-0000-7000-8000-000000000001',
            $payload->sub,
        );
        self::assertSame($issuedAt, $payload->iat);
        self::assertSame($expiration, $payload->exp);
    }

    public function testValidateRejectsExpiredToken(): void
    {
        $issuedAt = time() - 7200;

        $token = JWT::encode([
            'sub' => '01900000-0000-7000-8000-000000000001',
            'iat' => $issuedAt,
            'exp' => $issuedAt + 3600,
        ], self::SECRET, 'HS256');

        $this->expectException(ExpiredException::class);

        $this->service->validate($token);
    }

    public function testValidateRejectsInvalidSignature(): void
    {
        $token = JWT::encode([
            'sub' => '01900000-0000-7000-8000-000000000001',
            'iat' => time(),
            'exp' => time() + 3600,
        ], 'different-secret-for-jwt-tests-at-least-32-bytes', 'HS256');

        $this->expectException(SignatureInvalidException::class);

        $this->service->validate($token);
    }

    public function testValidateRejectsPayloadWithoutSubject(): void
    {
        $token = JWT::encode([
            'iat' => time(),
            'exp' => time() + 3600,
        ], self::SECRET, 'HS256');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Payload JWT no válido.');

        $this->service->validate($token);
    }

    public function testValidateRejectsPayloadWithoutIssuedAt(): void
    {
        $token = JWT::encode([
            'sub' => '01900000-0000-7000-8000-000000000001',
            'exp' => time() + 3600,
        ], self::SECRET, 'HS256');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Payload JWT no válido.');

        $this->service->validate($token);
    }

    public function testValidateRejectsPayloadWithoutExpiration(): void
    {
        $token = JWT::encode([
            'sub' => '01900000-0000-7000-8000-000000000001',
            'iat' => time(),
        ], self::SECRET, 'HS256');

        $this->expectException(\UnexpectedValueException::class);
        $this->expectExceptionMessage('Payload JWT no válido.');

        $this->service->validate($token);
    }

    public function testConstructorRejectsEmptySecret(): void
    {
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('El secreto JWT no puede estar vacío.');

        new JwtTokenService('   ');
    }
}
