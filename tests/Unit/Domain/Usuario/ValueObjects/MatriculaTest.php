<?php

declare(strict_types=1);

use App\Domain\Usuario\ValueObjects\Matricula;
use PHPUnit\Framework\TestCase;

class MatriculaTest extends TestCase
{
    public function testMatriculaEspanolaValida(): void
    {
        $matricula = Matricula::fromString('1234ABC');
        $this->assertSame('1234ABC', $matricula->value());
    }

    public function testMatriculaSeNormalizaAMayusculas(): void
    {
        $matricula = Matricula::fromString('1234abc');
        $this->assertSame('1234ABC', $matricula->value());
    }

    public function testMatriculaEuropeaValida(): void
    {
        $matricula = Matricula::fromString('AB-123-CD');
        $this->assertSame('AB-123-CD', $matricula->value());
    }

    public function testMatriculaVaciaLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Matricula::fromString('');
    }

    public function testMatriculaDemasiadoLargaLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Matricula::fromString(str_repeat('A', 21));
    }

    public function testMatriculaConCaracteresInvalidosLanzaExcepcion(): void
    {
        $this->expectException(InvalidArgumentException::class);
        Matricula::fromString('1234@#$%');
    }

    public function testDosMatriculasIguales(): void
    {
        $a = Matricula::fromString('1234ABC');
        $b = Matricula::fromString('1234abc');
        $this->assertTrue($a->equals($b));
    }
}
