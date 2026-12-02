<?php

declare(strict_types=1);

namespace App\Application\Shared\Schema;

final class Normalizer
{
    /**
     * @param array{type?: string|null, trim?: bool} $rules
     */
    public static function normalize(mixed $value, array $rules): mixed
    {
        $type = $rules['type'] ?? null;

        if ('' === $value) {
            $value = null;
        }

        if (null === $value) {
            return null;
        }

        return match ($type) {
            FieldType::STRING => self::normalizeString($value, $rules),
            FieldType::INT => self::normalizeInt($value),
            FieldType::FLOAT => self::normalizeFloat($value),
            FieldType::BOOL => self::normalizeBool($value),
            FieldType::UUID => self::normalizeUuid($value),
            default => $value,
        };
    }

    /**
     * @param array{type?: string|null, trim?: bool} $rules
     */
    private static function normalizeString(mixed $value, array $rules): string
    {
        $value = (string) $value;

        if (($rules['trim'] ?? true) === true) {
            $value = trim($value);
        }

        return $value;
    }

    private static function normalizeInt(mixed $value): int
    {
        return (int) $value;
    }

    private static function normalizeFloat(mixed $value): float
    {
        return (float) $value;
    }

    private static function normalizeBool(mixed $value): ?bool
    {
        return filter_var(
            $value,
            FILTER_VALIDATE_BOOLEAN,
            FILTER_NULL_ON_FAILURE,
        );
    }

    private static function normalizeUuid(mixed $value): string
    {
        return strtolower(trim((string) $value));
    }
}
