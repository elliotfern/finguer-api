<?php

declare(strict_types=1);

namespace App\Application\Usuario\Schema;

class UsuarioSchema
{
    /**
     * @return array<string, mixed>
     */
    public static function create(): array
    {
        return [
            'email' => [
                'rules' => 'required|email|max:255',
                'label' => 'Email',
            ],
            'password' => [
                'rules' => 'string',
                'label' => 'Password',
            ],
            'tipo_rol' => [
                'rules' => 'string|in:cliente,cliente_anual,admin,trabajador',
                'label' => 'Rol',
            ],
            'locale' => [
                'rules' => 'string|in:ca,es,fr,en,it',
                'label' => 'Idioma',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function actualizarPerfil(): array
    {
        return [
            'nombre' => [
                'rules' => 'required|string|max:255',
                'label' => 'Nombre',
            ],
            'telefono' => [
                'rules' => 'string|max:100',
                'label' => 'Teléfono',
            ],
            'empresa' => [
                'rules' => 'string|max:255',
                'label' => 'Empresa',
            ],
            'nif' => [
                'rules' => 'string|max:30',
                'label' => 'NIF',
            ],
            'direccion' => [
                'rules' => 'string|max:255',
                'label' => 'Dirección',
            ],
            'ciudad' => [
                'rules' => 'string|max:100',
                'label' => 'Ciudad',
            ],
            'codigo_postal' => [
                'rules' => 'string|max:10',
                'label' => 'Código postal',
            ],
            'pais' => [
                'rules' => 'string|max:50',
                'label' => 'País',
            ],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public static function crearAbono(): array
    {
        return [
            'usuario_uuid' => [
                'rules' => 'required|uuid',
                'label' => 'Usuario',
            ],
            'fecha_inicio' => [
                'rules' => 'required|date',
                'label' => 'Fecha inicio',
            ],
            'fecha_fin' => [
                'rules' => 'required|date',
                'label' => 'Fecha fin',
            ],
            'matricula' => [
                'rules' => 'required|string|max:20',
                'label' => 'Matrícula',
            ],
            'vehiculo' => [
                'rules' => 'string|max:100',
                'label' => 'Vehículo',
            ],
            'limite_reservas' => [
                'rules' => 'int',
                'label' => 'Límite reservas',
            ],
            'observaciones' => [
                'rules' => 'string',
                'label' => 'Observaciones',
            ],
        ];
    }

    /**
     * Esquema para la creación administrativa de un usuario con perfil.
     *
     * @return array<string, mixed>
     */
    public static function crearUsuarioConPerfil(): array
    {
        $schema = array_merge(self::create(), self::actualizarPerfil());

        $schema['telefono']['rules'] = 'required|string|max:100';

        return $schema;
    }

    /**
     * Esquema público para el alta de un cliente durante el pago.
     *
     * @return array<string, mixed>
     */
    public static function altaCliente(): array
    {
        $schema = array_merge(
            [
                'email' => [
                    'rules' => 'required|email|max:255',
                    'label' => 'Email',
                ],
                'locale' => [
                    'rules' => 'string|in:ca,es,fr,en,it',
                    'label' => 'Idioma',
                ],
            ],
            self::actualizarPerfil(),
        );

        $schema['telefono']['rules'] = 'required|string|max:100';

        return $schema;
    }

    /**
     * @return array<string, mixed>
     */
    public static function crearConPerfil(): array
    {
        return self::crearUsuarioConPerfil();
    }

    /**
     * Esquema para la actualización administrativa de un usuario.
     *
     * @return array<string, mixed>
     */
    public static function actualizarUsuario(): array
    {
        return [
            'email' => [
                'rules' => 'required|email|max:255',
                'label' => 'Email',
            ],
            'password' => [
                'rules' => 'string',
                'label' => 'Password',
            ],
            'tipo_rol' => [
                'rules' => 'string|in:cliente,cliente_anual,admin,trabajador',
                'label' => 'Rol',
            ],
            'locale' => [
                'rules' => 'string|in:ca,es,fr,en,it',
                'label' => 'Idioma',
            ],
        ];
    }
}
