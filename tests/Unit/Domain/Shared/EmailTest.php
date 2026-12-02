<?php

// tests/Domain/Shared/EmailTest.php

declare(strict_types=1);

use App\Domain\Shared\ValueObjects\Email;
use PHPUnit\Framework\TestCase;

class EmailTest extends TestCase
{
    public function testEmailValido(): void
    {
        $email = Email::fromString('test@example.com');
        $this->assertSame('test@example.com', $email->value());
    }

    public function testEmailSeNormalizaAMinusculas(): void
    {
        $email = Email::fromString('TEST@EXAMPLE.COM');
        $this->assertSame('test@example.com', $email->value());
    }

    public function testEmailVacioLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Email::fromString('');
    }

    public function testEmailInvalidoLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Email::fromString('no-es-un-email');
    }

    public function testDosEmailsIguales(): void
    {
        $a = Email::fromString('test@example.com');
        $b = Email::fromString('TEST@example.com');
        $this->assertTrue($a->equals($b));
    }
}
