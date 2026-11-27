<?php

declare(strict_types=1);

namespace App\Application\Shared\Schema;

use RuntimeException;

final class SchemaValidationException extends RuntimeException
{
    /**
     * @param array<array-key, mixed> $errors
     */
    public function __construct(
        private readonly array $errors
    ) {
        parent::__construct('Error de validación.');
    }

    /**
     * @return array<array-key, mixed>
     */
    public function getErrors(): array
    {
        return $this->errors;
    }

    /**
     * @return array<array-key, mixed>
     */
    public function toApiArray(): array
    {
        return $this->errors;
    }
}
