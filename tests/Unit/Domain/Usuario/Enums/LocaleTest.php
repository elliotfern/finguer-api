<?php

// LocaleTest.php
declare(strict_types=1);

use App\Domain\Usuario\Enums\Locale;
use PHPUnit\Framework\TestCase;

class LocaleTest extends TestCase
{
    public function testDesdeStringValido(): void
    {
        $locale = Locale::from('ca');
        $this->assertSame(Locale::Ca, $locale);
    }

    public function testLocalePorDefecto(): void
    {
        $this->assertSame(Locale::Es, Locale::default());
    }

    public function testStringInvalidoLanzaExcepcion(): void
    {
        $this->expectException(ValueError::class);
        Locale::from('invalido');
    }
}
