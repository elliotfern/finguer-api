<?php

declare(strict_types=1);

namespace Tests\Integration\Infrastructure\Persistence\Reserva;

use App\Domain\Shared\ValueObjects\UsuarioUuid;
use App\Infrastructure\Persistence\Database\Tables;
use App\Infrastructure\Persistence\Reserva\DbalLocalizadorGenerator;
use Tests\Integration\IntegrationTestCase;

final class DbalLocalizadorGeneratorTest extends IntegrationTestCase
{
    private DbalLocalizadorGenerator $generator;

    protected function setUp(): void
    {
        parent::setUp();

        $this->generator = new DbalLocalizadorGenerator($this->connection);
    }

    public function testGeneraLocalizadorConFormatoCorrecto(): void
    {
        $fecha = new \DateTimeImmutable(
            '2026-12-13 12:00:00',
            new \DateTimeZone('Europe/Rome'),
        );

        $localizador = $this->generator->generar($fecha);

        self::assertMatchesRegularExpression('/^\d{10}$/', $localizador);
        self::assertStringStartsWith('121326', $localizador);
    }

    public function testGeneraLocalizadorUnicoSiYaExisteUno(): void
    {
        $fecha = new \DateTimeImmutable(
            '2026-12-13 12:00:00',
            new \DateTimeZone('Europe/Rome'),
        );

        $primero = $this->generator->generar($fecha);

        $this->connection->insert(Tables::PARKING_RESERVAS, [
            'usuario_uuid' => UsuarioUuid::generate()->toBytes(),
            'localizador' => $primero,
            'estado' => 'pendiente',
            'estado_vehiculo' => 'pendiente_entrada',
            'fecha_reserva' => '2026-12-13 12:00:00',
            'entrada_prevista' => '2026-12-14 10:00:00',
            'salida_prevista' => '2026-12-15 10:00:00',
        ]);

        $segundo = $this->generator->generar($fecha);

        self::assertNotSame($primero, $segundo);
        self::assertStringStartsWith('121326', $segundo);
        self::assertMatchesRegularExpression('/^\d{10}$/', $segundo);
    }
}
