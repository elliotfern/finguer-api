<?php

declare(strict_types=1);

namespace App\Infrastructure\Http\Message;

final class ApiMessages
{
    /**
     * @var array<string, string>
     */
    private const SUCCESS = [
        'get' => 'Datos obtenidos correctamente.',
        'create' => 'Registro creado correctamente.',
        'createUser' => 'El nuevo usuario se ha registrado correctamente. Ya puedes iniciar sesión con tus credenciales.',
        'update' => 'Registro actualizado correctamente.',
        'delete' => 'Registro eliminado correctamente.',
        'default' => 'Operación realizada correctamente.',
        'loginOk' => 'Has iniciado sesión correctamente.',
    ];

    /**
     * @var array<string, string>
     */
    private const ERROR = [
        'not_found' => 'No se ha encontrado el registro solicitado.',
        'validacion' => 'Hay errores de validación en los datos enviados.',
        'save' => 'No se ha podido guardar el registro.',
        'delete' => 'No se ha podido eliminar el registro.',
        'default' => 'Se ha producido un error durante la operación.',
        'errorBD' => 'Se ha producido un error en la base de datos.',
        'errorEndPoint' => 'La operación solicitada no es válida.',
        'duplicado' => 'Ya existe un registro con ese valor.',
        'privacidad' => 'Es necesario aceptar la política de privacidad.',
        'email_duplicado' => 'Este correo electrónico ya está registrado.',
        'internal' => 'Se ha producido un error interno.',
        'no_autenticado' => 'Es necesario iniciar sesión para realizar esta operación.',
        'sin_permisos' => 'No tienes permisos para realizar esta operación.',
        'regla_negocio' => 'No se puede realizar la operación por una regla de negocio.',
        'conflicto_estado' => 'La operación no se puede realizar debido al estado actual del registro.',
        'transicion_no_permitida' => 'El cambio de estado solicitado no está permitido.',
        'reserva_con_factura' => 'No se puede realizar la operación porque la reserva tiene una factura emitida.',
        'metodo_no_permitido' => 'El método HTTP utilizado no está permitido.',
        'peticion_no_valida' => 'La petición enviada no es válida.',
    ];

    public static function success(string $key): string
    {
        return self::SUCCESS[$key] ?? self::SUCCESS['default'];
    }

    public static function error(string $key): string
    {
        return self::ERROR[$key] ?? self::ERROR['default'];
    }
}
