<?php

declare(strict_types=1);

use App\Application\Shared\Schema\SchemaProcessor;
use App\Application\Shared\Schema\SchemaValidationException;
use PHPUnit\Framework\TestCase;

class SchemaProcessorTest extends TestCase
{
    private function schema(): array
    {
        return [
            'nombre' => [
                'rules' => 'required|string|max:255',
                'label' => 'Nombre',
            ],
            'email' => ['rules' => 'required|email', 'label' => 'Email'],
            'edad' => [
                'rules' => 'int|min_value:0|max_value:120',
                'label' => 'Edad',
            ],
        ];
    }

    public function testProcesaInputValidoSinLanzarExcepcion(): void
    {
        $result = SchemaProcessor::process(
            ['nombre' => 'Maria', 'email' => 'maria@example.com', 'edad' => 30],
            $this->schema(),
        );

        $this->assertSame('Maria', $result['nombre']);
        $this->assertSame('maria@example.com', $result['email']);
        $this->assertSame(30, $result['edad']);
    }

    public function testAcumulaTodosLosErroresDeUnaVez(): void
    {
        try {
            SchemaProcessor::process(
                ['nombre' => '', 'email' => 'no-valido', 'edad' => 30],
                $this->schema(),
            );
            $this->fail('Se esperaba SchemaValidationException');
        } catch (SchemaValidationException $e) {
            $errors = $e->toApiArray();

            $this->assertArrayHasKey('nombre', $errors);
            $this->assertArrayHasKey('email', $errors);
            $this->assertArrayNotHasKey('edad', $errors);
        }
    }

    public function testErrorIncluyeLabelYMessages(): void
    {
        try {
            SchemaProcessor::process(['email' => 'invalido'], $this->schema());
            $this->fail('Se esperaba SchemaValidationException');
        } catch (SchemaValidationException $e) {
            $errors = $e->toApiArray();

            $this->assertSame('Nombre', $errors['nombre']['label']);
            $this->assertIsArray($errors['nombre']['messages']);
        }
    }

    public function testNormalizaStringsConTrim(): void
    {
        $result = SchemaProcessor::process(
            ['nombre' => '  Maria  ', 'email' => 'maria@example.com'],
            $this->schema(),
        );

        $this->assertSame('Maria', $result['nombre']);
    }

    public function testCampoOpcionalAusenteSeGuardaComoNull(): void
    {
        $result = SchemaProcessor::process(
            ['nombre' => 'Maria', 'email' => 'maria@example.com'],
            $this->schema(),
        );

        $this->assertArrayHasKey('edad', $result);
        $this->assertNull($result['edad']);
    }
}
