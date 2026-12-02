<?php

declare(strict_types=1);

namespace App\Application\Usuario\Security;

interface JwtServiceInterface
{
    /**
     * @param array<string, int|string> $payload
     */
    public function generate(array $payload): string;
}
