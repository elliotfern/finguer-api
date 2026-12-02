<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Reserva;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Reserva\DbalVerificadorFactura;
use Tests\Integration\IntegrationTestCase;

final class DbalVerificadorFacturaTest extends IntegrationTestCase
{
    private DbalVerificadorFactura $verificador;

    protected function setUp(): void
    {
        parent::setUp();

        $this->verificador = new DbalVerificadorFactura($this->connection);
    }

    public function testDevuelveFalseSiNoExisteFacturaParaLaReserva(): void
    {
        self::assertFalse(
            $this->verificador->existeFacturaParaReserva(123456789),
        );
    }

    public function testDevuelveTrueSiExisteFacturaParaLaReserva(): void
    {
        $reservaId = 123456789;

        $this->connection->insert('facturas', [
            'reserva_id' => $reservaId,
            'usuario_uuid' => UsuarioUuid::generate()->toBytes(),
            'numero' => 'TEST-'.bin2hex(random_bytes(5)),
            'serie' => 'T',
            'emisor_id' => 1,
            'emisor_nombre_legal' => 'Empresa de pruebas',
            'emisor_nif' => 'B12345678',
            'emisor_direccion' => 'Calle de pruebas, 1',
            'emisor_cp' => '08221',
            'emisor_ciudad' => 'Terrassa',
            'emisor_pais' => 'ES',
            'fecha_emision' => '2026-11-30',
            'subtotal' => 100.00,
            'impuesto_total' => 21.00,
            'total' => 121.00,
            'facturar_a_nombre' => 'Cliente de pruebas',
            'facturar_a_email' => 'test@example.com',
        ]);

        self::assertTrue(
            $this->verificador->existeFacturaParaReserva($reservaId),
        );
    }
}
