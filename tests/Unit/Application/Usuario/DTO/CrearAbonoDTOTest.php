<?php

declare(strict_types=1);

namespace Tests\Unit\Application\Usuario\DTO;

use App\Application\Usuario\DTO\CrearAbonoDTO;
use PHPUnit\Framework\TestCase;

final class CrearAbonoDTOTest extends TestCase
{
    public function testFromArrayWithCompleteData(): void
    {
        $dto = CrearAbonoDTO::fromArray([
            'usuario_uuid' => '018f2e2e-1234-7000-8000-abcdefabcdef',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31',
            'matricula' => '1234ABC',
            'limite_reservas' => 20,
            'vehiculo' => 'Seat León',
            'observaciones' => 'Cliente anual',
        ]);

        self::assertSame(
            '018f2e2e-1234-7000-8000-abcdefabcdef',
            $dto->usuarioUuid,
        );
        self::assertSame('2026-01-01', $dto->fechaInicio);
        self::assertSame('2026-12-31', $dto->fechaFin);
        self::assertSame('1234ABC', $dto->matricula);
        self::assertSame(20, $dto->limiteReservas);
        self::assertSame('Seat León', $dto->vehiculo);
        self::assertSame('Cliente anual', $dto->observaciones);
    }

    public function testOptionalFieldsUseDefaultValues(): void
    {
        $dto = CrearAbonoDTO::fromArray([
            'usuario_uuid' => '018f2e2e-1234-7000-8000-abcdefabcdef',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31',
            'matricula' => '1234ABC',
        ]);

        self::assertSame(10, $dto->limiteReservas);
        self::assertNull($dto->vehiculo);
        self::assertNull($dto->observaciones);
    }

    public function testLimitReservationsIsConvertedToInteger(): void
    {
        $dto = CrearAbonoDTO::fromArray([
            'usuario_uuid' => '018f2e2e-1234-7000-8000-abcdefabcdef',
            'fecha_inicio' => '2026-01-01',
            'fecha_fin' => '2026-12-31',
            'matricula' => '1234ABC',
            'limite_reservas' => '15',
        ]);

        self::assertSame(15, $dto->limiteReservas);
    }
}
