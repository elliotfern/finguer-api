<?php

declare(strict_types=1);

namespace App\Tests\Unit\Domain\Notificacion\Entity;

use App\Domain\Notificacion\Entity\Notificacion;
use App\Domain\Notificacion\Enums\EstadoNotificacion;
use App\Domain\Notificacion\Enums\TipoNotificacion;
use App\Domain\Shared\ValueObjects\Email;
use PHPUnit\Framework\TestCase;

final class NotificacionTest extends TestCase
{
    public function testPuedeCrearUnaNotificacionEnviada(): void
    {
        $fecha = new \DateTimeImmutable('2026-12-08 10:00:00');

        $notificacion = new Notificacion(
            id: 1,
            reservaId: 25,
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Enviada,
            email: Email::fromString('cliente@example.com'),
            payload: ['localizador' => '0812261234'],
            errorText: null,
            createdAt: $fecha,
        );

        self::assertSame(1, $notificacion->id);
        self::assertSame(25, $notificacion->reservaId);
        self::assertSame(
            TipoNotificacion::ConfirmacionReserva,
            $notificacion->tipo,
        );
        self::assertSame(EstadoNotificacion::Enviada, $notificacion->estado);
        self::assertSame(
            'cliente@example.com',
            $notificacion->email?->value(),
        );
        self::assertSame(
            ['localizador' => '0812261234'],
            $notificacion->payload,
        );
        self::assertNull($notificacion->errorText);
        self::assertSame($fecha, $notificacion->createdAt);
    }

    public function testPuedeCrearUnaNotificacionConError(): void
    {
        $notificacion = new Notificacion(
            id: null,
            reservaId: 25,
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Error,
            email: Email::fromString('cliente@example.com'),
            payload: [],
            errorText: 'Error al conectar con el servidor SMTP.',
            createdAt: new \DateTimeImmutable(),
        );

        self::assertNull($notificacion->id);
        self::assertSame(EstadoNotificacion::Error, $notificacion->estado);
        self::assertSame(
            'Error al conectar con el servidor SMTP.',
            $notificacion->errorText,
        );
    }

    public function testPuedeCrearUnaNotificacionSinEmail(): void
    {
        $notificacion = new Notificacion(
            id: null,
            reservaId: 25,
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Omitida,
            email: null,
            payload: ['motivo' => 'email_no_disponible'],
            errorText: null,
            createdAt: new \DateTimeImmutable(),
        );

        self::assertNull($notificacion->email);
        self::assertSame(EstadoNotificacion::Omitida, $notificacion->estado);
    }

    public function testNoPermiteUnIdentificadorDeReservaInvalido(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Notificacion(
            id: null,
            reservaId: 0,
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Enviada,
            email: null,
            payload: [],
            errorText: null,
            createdAt: new \DateTimeImmutable(),
        );
    }

    public function testNoPermiteUnIdentificadorDeNotificacionInvalido(): void
    {
        $this->expectException(\InvalidArgumentException::class);

        new Notificacion(
            id: 0,
            reservaId: 25,
            tipo: TipoNotificacion::ConfirmacionReserva,
            estado: EstadoNotificacion::Enviada,
            email: null,
            payload: [],
            errorText: null,
            createdAt: new \DateTimeImmutable(),
        );
    }
}
