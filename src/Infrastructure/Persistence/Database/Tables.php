<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence\Database;

final class Tables
{
    // Usuario
    public const USUARIOS = 'usuarios';
    public const USUARIOS_PERFIL = 'usuarios_perfil';
    public const USUARIOS_ABONOS = 'usuarios_abonos';

    // Catálogo
    public const SERVICIOS_CATALOGO = 'parking_servicios_catalogo';

    // Carrito
    public const CARRO_COMPRA = 'carro_compra';

    // Reserva
    public const PARKING_RESERVAS = 'parking_reservas';
    public const PARKING_RESERVAS_SERVICIOS = 'parking_reservas_servicios';
    public const RESERVAS_NOTIFICACIONES = 'reservas_notificaciones';

    // Facturación
    public const FACTURAS = 'facturas';
    public const PAGOS = 'pagos';
}
