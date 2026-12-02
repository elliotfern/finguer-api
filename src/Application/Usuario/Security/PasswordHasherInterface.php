<?php

declare(strict_types=1);

namespace App\Application\Usuario\Security;

interface PasswordHasherInterface
{
    public function hash(string $plainPassword): string;
}
