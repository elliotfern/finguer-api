<?php

declare(strict_types=1);

namespace App\Application\Usuario\Security;

final class BcryptPasswordHasher implements PasswordHasherInterface
{
    public function hash(string $plainPassword): string
    {
        return password_hash($plainPassword, PASSWORD_DEFAULT);
    }
}
