<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\DTO;

use App\Application\Usuario\DTO\ObtenerClienteAnualDTO;
use PHPUnit\Framework\TestCase;

final class ObtenerClienteAnualDTOTest extends TestCase
{
    public function testToArrayReturnsExpectedStructure(): void
    {
        $dto = new ObtenerClienteAnualDTO(
            uuid: '018f2e2e-1234-7000-8000-abcdefabcdef',
            nombre: 'Joan Miró',
            email: 'joan@example.com',
            empresa: 'Empresa SL',
            nif: '12345678Z',
            direccion: 'Calle Mayor, 1',
            ciudad: 'Barcelona',
            codigoPostal: '08001',
            pais: 'España',
            telefono: '+34689255821',
            tipoRol: 'cliente_anual',
            locale: 'ca',
            createdAt: '2026-01-01 10:00:00',
            updatedAt: '2026-02-01 12:00:00',
            fechaInicio: '2026-01-01',
            fechaFin: '2026-12-31',
            limiteReservas: 10,
            vehiculo: 'Seat León',
            matricula: '1234ABC',
            observaciones: 'Cliente anual',
            estado: 'activo',
        );

        self::assertSame([
            'uuid' => '018f2e2e-1234-7000-8000-abcdefabcdef',
            'nombre' => 'Joan Miró',
            'email' => 'joan@example.com',
            'empresa' => 'Empresa SL',
            'nif' => '12345678Z',
            'direccion' => 'Calle Mayor, 1',
            'ciudad' => 'Barcelona',
            'codigo_postal' => '08001',
            'pais' => 'España',
            'telefono' => '+34689255821',
            'tipo_rol' => 'cliente_anual',
            'locale' => 'ca',
            'createdAt' => '2026-01-01 10:00:00',
            'updatedAt' => '2026-02-01 12:00:00',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31',
            'limite_reservas' => 10,
            'vehiculo' => 'Seat León',
            'matricula' => '1234ABC',
            'observaciones' => 'Cliente anual',
            'estado' => 'activo',
        ], $dto->toArray());
    }

    public function testOptionalFieldsCanBeNull(): void
    {
        $dto = new ObtenerClienteAnualDTO(
            uuid: '018f2e2e-1234-7000-8000-abcdefabcdef',
            nombre: 'Joan Miró',
            email: 'joan@example.com',
            empresa: null,
            nif: null,
            direccion: null,
            ciudad: null,
            codigoPostal: null,
            pais: null,
            telefono: null,
            tipoRol: 'cliente_anual',
            locale: 'es',
            createdAt: null,
            updatedAt: null,
            fechaInicio: null,
            fechaFin: null,
            limiteReservas: null,
            vehiculo: null,
            matricula: null,
            observaciones: null,
            estado: null,
        );

        $data = $dto->toArray();

        self::assertNull($data['empresa']);
        self::assertNull($data['fecha_inicio']);
        self::assertNull($data['fecha_fin']);
        self::assertNull($data['limite_reservas']);
        self::assertNull($data['vehiculo']);
        self::assertNull($data['matricula']);
        self::assertNull($data['observaciones']);
        self::assertNull($data['estado']);
    }
}
