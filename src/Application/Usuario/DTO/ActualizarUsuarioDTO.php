<?php

declare(strict_types=1);

namespace App\Application\Usuario\DTO;

use App\Domain\Usuario\Enums\Locale;
use App\Domain\Usuario\Enums\Rol;

final class ActualizarUsuarioDTO
{
    public function __construct(
        public readonly string $email,
        public readonly ?Rol $rol = null,
        public readonly ?Locale $locale = null,
        public readonly ?string $password = null,
    ) {}

    /**
     * @param array<string, mixed> $data
     */
    public static function fromArray(array $data): self
    {
        return new self(
            email: $data['email'],
            rol: isset($data['tipo_rol'])
                ? Rol::from($data['tipo_rol'])
                : null,
            locale: isset($data['locale'])
                ? Locale::from($data['locale'])
                : null,
            password: $data['password'] ?? null,
        );
    }
}
