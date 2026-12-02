<?php

declare(strict_types=1);

use App\Application\Shared\Schema\RuleParser;
use App\Application\Shared\Schema\Validator;
use PHPUnit\Framework\TestCase;

class ValidatorTest extends TestCase
{
    private function schema(string $rules): array
    {
        return RuleParser::parse(['rules' => $rules, 'label' => 'Test']);
    }

    // --- required ---

    public function testRequiredRechazaNull(): void
    {
        $errors = Validator::validate(null, $this->schema('required|string'));
        $this->assertNotEmpty($errors);
    }

    public function testRequiredRechazaStringVacio(): void
    {
        $errors = Validator::validate('', $this->schema('required|string'));
        $this->assertNotEmpty($errors);
    }

    public function testRequiredRechazaStringSoloEspacios(): void
    {
        $errors = Validator::validate('   ', $this->schema('required|string'));
        $this->assertNotEmpty($errors);
    }

    public function testNoRequiredPermiteNull(): void
    {
        $errors = Validator::validate(null, $this->schema('string'));
        $this->assertEmpty($errors);
    }

    // --- email ---

    public function testEmailAceptaFormatoValido(): void
    {
        $errors = Validator::validate(
            'test@example.com',
            $this->schema('required|email'),
        );
        $this->assertEmpty($errors);
    }

    public function testEmailRechazaFormatoInvalido(): void
    {
        $errors = Validator::validate(
            'no-es-un-email',
            $this->schema('required|email'),
        );
        $this->assertNotEmpty($errors);
    }

    // --- max (longitud string) ---

    public function testMaxAceptaLongitudIgualAlLimite(): void
    {
        $errors = Validator::validate('12345', $this->schema('string|max:5'));
        $this->assertEmpty($errors);
    }

    public function testMaxRechazaLongitudMayorAlLimite(): void
    {
        $errors = Validator::validate('123456', $this->schema('string|max:5'));
        $this->assertNotEmpty($errors);
    }

    // --- min_value / max_value ---

    public function testMinValueRechazaPorDebajo(): void
    {
        $errors = Validator::validate(0, $this->schema('int|min_value:1'));
        $this->assertNotEmpty($errors);
    }

    public function testMinValueAceptaIgual(): void
    {
        $errors = Validator::validate(1, $this->schema('int|min_value:1'));
        $this->assertEmpty($errors);
    }

    public function testMaxValueRechazaPorEncima(): void
    {
        $errors = Validator::validate(10, $this->schema('int|max_value:9'));
        $this->assertNotEmpty($errors);
    }

    public function testMaxValueAceptaIgual(): void
    {
        $errors = Validator::validate(9, $this->schema('int|max_value:9'));
        $this->assertEmpty($errors);
    }

    // --- regex ---

    public function testRegexAceptaCoincidencia(): void
    {
        $errors = Validator::validate(
            'Seat Ibiza 2020',
            $this->schema('string|regex:/^[a-zA-Z0-9\s]+$/'),
        );
        $this->assertEmpty($errors);
    }

    public function testRegexRechazaNoCoincidencia(): void
    {
        $errors = Validator::validate(
            'Seat Ibiza @#$',
            $this->schema('string|regex:/^[a-zA-Z0-9\s]+$/'),
        );
        $this->assertNotEmpty($errors);
    }

    // --- date ---

    public function testDateAceptaFechaValida(): void
    {
        $errors = Validator::validate('2026-08-07', $this->schema('date'));
        $this->assertEmpty($errors);
    }

    public function testDateRechazaFechaInvalida(): void
    {
        $errors = Validator::validate('no-es-una-fecha', $this->schema('date'));
        $this->assertNotEmpty($errors);
    }

    // --- tipos ---

    public function testTypeStringRechazaNoString(): void
    {
        $errors = Validator::validate(123, $this->schema('string'));
        $this->assertNotEmpty($errors);
    }

    public function testTypeIntRechazaNoInt(): void
    {
        $errors = Validator::validate('no-es-int', $this->schema('int'));
        $this->assertNotEmpty($errors);
    }

    public function testTypeUuidAceptaFormatoValido(): void
    {
        $errors = Validator::validate(
            '018f2e2e-1234-7000-8000-abcdefabcdef',
            $this->schema('uuid'),
        );
        $this->assertEmpty($errors);
    }

    public function testTypeUuidRechazaFormatoInvalido(): void
    {
        $errors = Validator::validate('no-es-uuid', $this->schema('uuid'));
        $this->assertNotEmpty($errors);
    }

    public function testInAceptaValorPermitido(): void
    {
        $errors = Validator::validate(
            'pagada',
            $this->schema('required|string|in:pendiente,pagada,cancelada'),
        );
        $this->assertEmpty($errors);
    }

    public function testInRechazaValorNoPermitido(): void
    {
        $errors = Validator::validate(
            'valor_invalido',
            $this->schema('required|string|in:pendiente,pagada,cancelada'),
        );
        $this->assertNotEmpty($errors);
    }
}
