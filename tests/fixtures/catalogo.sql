-- Servicio mínimo necesario para las pruebas de integración
-- del repositorio de catálogo y del carrito.

INSERT INTO parking_servicios_catalogo (
    codigo,
    nombre,
    descripcion,
    tipo,
    iva_percent,
    precio_base,
    dias_incluidos,
    min_con_iva,
    extra_dia_con_iva,
    modo_precio,
    seg_base,
    seg_umbral_con_iva,
    seg_min_con_iva,
    seg_factor,
    activo
) VALUES (
    'RESERVA_FINGUER',
    'Reserva Finguer Class',
    'Reserva estándar de plaza de aparcamiento Finguer.',
    'parking',
    21.00,
    NULL,
    10,
    100.00,
    5.00,
    'FIJO',
    'TOTAL_CON_IVA',
    NULL,
    NULL,
    NULL,
    1
);