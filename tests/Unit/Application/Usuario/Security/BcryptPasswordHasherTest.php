<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\Security;

use App\Application\Usuario\Security\BcryptPasswordHasher;
use PHPUnit\Framework\TestCase;

final class BcryptPasswordHasherTest extends TestCase
{
    public function testGeneraUnHashValido(): void
    {
        $hasher = new BcryptPasswordHasher();

        $hash = $hasher->hash('password-segura');

        self::assertNotSame('password-segura', $hash);
        self::assertTrue(
            password_verify('password-segura', $hash),
        );
    }

    public function testGeneraHashesDiferentesParaLaMismaPassword(): void
    {
        $hasher = new BcryptPasswordHasher();

        $hash1 = $hasher->hash('password-segura');
        $hash2 = $hasher->hash('password-segura');

        self::assertNotSame($hash1, $hash2);
        self::assertTrue(password_verify('password-segura', $hash1));
        self::assertTrue(password_verify('password-segura', $hash2));
    }
}
