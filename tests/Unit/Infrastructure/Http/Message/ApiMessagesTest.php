<?php

declare(strict_types=1);

namespace Tests\Unit\Infrastructure\Http\Message;

use App\Infrastructure\Http\Message\ApiMessages;
use PHPUnit\Framework\TestCase;

final class ApiMessagesTest extends TestCase
{
    public function testSuccessReturnsKnownMessage(): void
    {
        self::assertSame(
            'Datos obtenidos correctamente.',
            ApiMessages::success('get')
        );
    }

    public function testSuccessReturnsDefaultMessageForUnknownKey(): void
    {
        self::assertSame(
            ApiMessages::success('default'),
            ApiMessages::success('unknown')
        );
    }

    public function testErrorReturnsKnownMessage(): void
    {
        self::assertSame(
            'No se ha encontrado el registro solicitado.',
            ApiMessages::error('not_found')
        );
    }

    public function testErrorReturnsDefaultMessageForUnknownKey(): void
    {
        self::assertSame(
            ApiMessages::error('default'),
            ApiMessages::error('unknown')
        );
    }
}
