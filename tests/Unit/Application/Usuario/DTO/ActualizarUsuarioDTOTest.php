<?php

declare(strict_types=1);

use App\Application\Usuario\DTO\ActualizarUsuarioDTO;
use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;
use PHPUnit\Framework\TestCase;

final class ActualizarUsuarioDTOTest extends TestCase
{
    public function testCrearDesdeArrayCompleto(): void
    {
        $dto = ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
            'tipo_rol' => 'admin',
            'locale' => 'ca',
            'password' => 'nueva-password',
        ]);

        self::assertSame('actualizado@finguer.com', $dto->email);
        self::assertSame(Rol::Admin, $dto->rol);
        self::assertSame(Locale::Ca, $dto->locale);
        self::assertSame('nueva-password', $dto->password);
    }

    public function testCamposOpcionalesNoEnviadosSonNull(): void
    {
        $dto = ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
        ]);

        self::assertSame('actualizado@finguer.com', $dto->email);
        self::assertNull($dto->rol);
        self::assertNull($dto->locale);
        self::assertNull($dto->password);
    }

    public function testPermiteActualizarSoloElRol(): void
    {
        $dto = ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
            'tipo_rol' => 'trabajador',
        ]);

        self::assertSame(Rol::Trabajador, $dto->rol);
        self::assertNull($dto->locale);
        self::assertNull($dto->password);
    }

    public function testPermiteActualizarSoloElLocale(): void
    {
        $dto = ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
            'locale' => 'fr',
        ]);

        self::assertNull($dto->rol);
        self::assertSame(Locale::Fr, $dto->locale);
        self::assertNull($dto->password);
    }

    public function testPermiteConservarLaPassword(): void
    {
        $dto = ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
            'password' => '',
        ]);

        self::assertSame('', $dto->password);
    }

    public function testRolInvalidoLanzaValueError(): void
    {
        $this->expectException(ValueError::class);

        ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
            'tipo_rol' => 'invalido',
        ]);
    }

    public function testLocaleInvalidoLanzaValueError(): void
    {
        $this->expectException(ValueError::class);

        ActualizarUsuarioDTO::fromArray([
            'email' => 'actualizado@finguer.com',
            'locale' => 'invalido',
        ]);
    }
}
