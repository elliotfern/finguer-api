<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\Security;

use App\Application\Usuario\Security\BcryptPasswordVerifier;
use PHPUnit\Framework\TestCase;

final class BcryptPasswordVerifierTest extends TestCase
{
    public function testVerificaPasswordCorrecto(): void
    {
        $verifier = new BcryptPasswordVerifier();
        $hash = password_hash('correct-password', PASSWORD_BCRYPT);

        self::assertIsString($hash);
        self::assertTrue($verifier->verify('correct-password', $hash));
    }

    public function testRechazaPasswordIncorrecto(): void
    {
        $verifier = new BcryptPasswordVerifier();
        $hash = password_hash('correct-password', PASSWORD_BCRYPT);

        self::assertIsString($hash);
        self::assertFalse($verifier->verify('wrong-password', $hash));
    }
}
