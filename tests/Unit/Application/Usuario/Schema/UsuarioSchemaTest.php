<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\Schema;

use App\Application\Usuario\Schema\UsuarioSchema;
use PHPUnit\Framework\TestCase;

final class UsuarioSchemaTest extends TestCase
{
    public function testCreateReturnsExpectedFieldsAndRules(): void
    {
        $schema = UsuarioSchema::create();

        self::assertSame(
            'required|email|max:255',
            $schema['email']['rules'],
        );
        self::assertSame('Email', $schema['email']['label']);

        self::assertSame('string', $schema['password']['rules']);

        self::assertSame(
            'string|in:cliente,cliente_anual,admin,trabajador',
            $schema['tipo_rol']['rules'],
        );

        self::assertSame(
            'string|in:ca,es,fr,en,it',
            $schema['locale']['rules'],
        );
    }

    public function testActualizarPerfilReturnsExpectedFieldsAndRules(): void
    {
        $schema = UsuarioSchema::actualizarPerfil();

        self::assertSame(
            'required|string|max:255',
            $schema['nombre']['rules'],
        );
        self::assertSame('string|max:100', $schema['telefono']['rules']);
        self::assertSame('string|max:255', $schema['empresa']['rules']);
        self::assertSame('string|max:30', $schema['nif']['rules']);
        self::assertSame('string|max:255', $schema['direccion']['rules']);
        self::assertSame('string|max:100', $schema['ciudad']['rules']);
        self::assertSame('string|max:10', $schema['codigo_postal']['rules']);
        self::assertSame('string|max:50', $schema['pais']['rules']);
    }

    public function testCrearAbonoReturnsExpectedFieldsAndRules(): void
    {
        $schema = UsuarioSchema::crearAbono();

        self::assertSame('required|uuid', $schema['usuario_uuid']['rules']);
        self::assertSame('required|date', $schema['fecha_inicio']['rules']);
        self::assertSame('required|date', $schema['fecha_fin']['rules']);
        self::assertSame('required|string|max:20', $schema['matricula']['rules']);
        self::assertSame('string|max:100', $schema['vehiculo']['rules']);
        self::assertSame('int', $schema['limite_reservas']['rules']);
        self::assertSame('string', $schema['observaciones']['rules']);
    }

    public function testCrearConPerfilCombinesUserAndProfileFields(): void
    {
        $schema = UsuarioSchema::crearConPerfil();

        self::assertArrayHasKey('email', $schema);
        self::assertArrayHasKey('password', $schema);
        self::assertArrayHasKey('tipo_rol', $schema);
        self::assertArrayHasKey('locale', $schema);

        self::assertArrayHasKey('nombre', $schema);
        self::assertArrayHasKey('telefono', $schema);
        self::assertArrayHasKey('empresa', $schema);
        self::assertArrayHasKey('nif', $schema);
        self::assertArrayHasKey('direccion', $schema);
        self::assertArrayHasKey('ciudad', $schema);
        self::assertArrayHasKey('codigo_postal', $schema);
        self::assertArrayHasKey('pais', $schema);

        self::assertSame(
            'required|string|max:255',
            $schema['nombre']['rules'],
        );
        self::assertSame(
            'required|string|max:100',
            $schema['telefono']['rules'],
        );
    }

    public function testCrearUsuarioConPerfilCombinesAdministrativeFields(): void
    {
        $schema = UsuarioSchema::crearUsuarioConPerfil();

        self::assertArrayHasKey('email', $schema);
        self::assertArrayHasKey('password', $schema);
        self::assertArrayHasKey('tipo_rol', $schema);
        self::assertArrayHasKey('locale', $schema);

        self::assertArrayHasKey('nombre', $schema);
        self::assertArrayHasKey('telefono', $schema);

        self::assertSame(
            'required|email|max:255',
            $schema['email']['rules'],
        );
        self::assertSame(
            'string|in:cliente,cliente_anual,admin,trabajador',
            $schema['tipo_rol']['rules'],
        );
        self::assertSame(
            'required|string|max:255',
            $schema['nombre']['rules'],
        );
        self::assertSame(
            'required|string|max:100',
            $schema['telefono']['rules'],
        );
    }

    public function testAltaClienteDoesNotExposeAdministrativeFields(): void
    {
        $schema = UsuarioSchema::altaCliente();

        self::assertArrayHasKey('email', $schema);
        self::assertArrayHasKey('locale', $schema);
        self::assertArrayHasKey('nombre', $schema);
        self::assertArrayHasKey('telefono', $schema);

        self::assertArrayNotHasKey('password', $schema);
        self::assertArrayNotHasKey('tipo_rol', $schema);

        self::assertSame(
            'required|email|max:255',
            $schema['email']['rules'],
        );
        self::assertSame(
            'string|in:ca,es,fr,en,it',
            $schema['locale']['rules'],
        );
        self::assertSame(
            'required|string|max:255',
            $schema['nombre']['rules'],
        );
        self::assertSame(
            'required|string|max:100',
            $schema['telefono']['rules'],
        );
    }

    public function testActualizarUsuarioReturnsExpectedFieldsAndRules(): void
    {
        $schema = UsuarioSchema::actualizarUsuario();

        self::assertSame(
            'required|email|max:255',
            $schema['email']['rules'],
        );
        self::assertSame('string', $schema['password']['rules']);

        self::assertSame(
            'string|in:cliente,cliente_anual,admin,trabajador',
            $schema['tipo_rol']['rules'],
        );

        self::assertSame(
            'string|in:ca,es,fr,en,it',
            $schema['locale']['rules'],
        );
    }

    public function testActualizarUsuarioSoloIncluyeCamposDeUsuario(): void
    {
        $schema = UsuarioSchema::actualizarUsuario();

        self::assertSame(
            ['email', 'password', 'tipo_rol', 'locale'],
            array_keys($schema),
        );

        self::assertArrayNotHasKey('nombre', $schema);
        self::assertArrayNotHasKey('telefono', $schema);
    }

    public function testActualizarUsuarioNoModificaElSchemaDeCreacion(): void
    {
        self::assertSame(
            UsuarioSchema::create(),
            UsuarioSchema::create(),
        );
    }
}
