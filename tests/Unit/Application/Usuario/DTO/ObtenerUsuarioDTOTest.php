<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\DTO;

use App\Application\Usuario\DTO\ObtenerUsuarioDTO;
use PHPUnit\Framework\TestCase;

final class ObtenerUsuarioDTOTest extends TestCase
{
    public function testToArrayReturnsExpectedStructure(): void
    {
        $dto = new ObtenerUsuarioDTO(
            uuid: '018f2e2e-1234-7000-8000-abcdefabcdef',
            nombre: 'Joan Miró',
            email: 'joan@example.com',
            estado: 'activo',
            empresa: 'Empresa SL',
            nif: '12345678Z',
            direccion: 'Calle Mayor, 1',
            ciudad: 'Barcelona',
            codigoPostal: '08001',
            pais: 'España',
            telefono: '+34689255821',
            tipoRol: 'cliente',
            locale: 'ca',
            createdAt: '2026-01-01 10:00:00',
            updatedAt: '2026-02-01 12:00:00',
        );

        self::assertSame([
            'uuid' => '018f2e2e-1234-7000-8000-abcdefabcdef',
            'nombre' => 'Joan Miró',
            'email' => 'joan@example.com',
            'estado' => 'activo',
            'empresa' => 'Empresa SL',
            'nif' => '12345678Z',
            'direccion' => 'Calle Mayor, 1',
            'ciudad' => 'Barcelona',
            'codigo_postal' => '08001',
            'pais' => 'España',
            'telefono' => '+34689255821',
            'tipo_rol' => 'cliente',
            'locale' => 'ca',
            'createdAt' => '2026-01-01 10:00:00',
            'updatedAt' => '2026-02-01 12:00:00',
        ], $dto->toArray());
    }

    public function testOptionalFieldsCanBeNull(): void
    {
        $dto = new ObtenerUsuarioDTO(
            uuid: '018f2e2e-1234-7000-8000-abcdefabcdef',
            nombre: 'Joan Miró',
            email: 'joan@example.com',
            estado: 'activo',
            empresa: null,
            nif: null,
            direccion: null,
            ciudad: null,
            codigoPostal: null,
            pais: null,
            telefono: null,
            tipoRol: 'cliente',
            locale: 'es',
            createdAt: null,
            updatedAt: null,
        );

        $data = $dto->toArray();

        self::assertNull($data['empresa']);
        self::assertNull($data['nif']);
        self::assertNull($data['direccion']);
        self::assertNull($data['ciudad']);
        self::assertNull($data['codigo_postal']);
        self::assertNull($data['pais']);
        self::assertNull($data['telefono']);
        self::assertNull($data['createdAt']);
        self::assertNull($data['updatedAt']);
    }
}
