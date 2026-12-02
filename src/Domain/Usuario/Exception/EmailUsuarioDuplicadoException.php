<?php

declare(strict_types=1);

namespace App\Domain\Usuario\Exception;

final class EmailUsuarioDuplicadoException extends \DomainException
{
    public static function paraEmail(string $email): self
    {
        return new self(
            sprintf('Ya existe un usuario registrado con el email "%s".', $email),
        );
    }
}
