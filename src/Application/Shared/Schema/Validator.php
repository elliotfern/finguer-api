<?php

declare(strict_types=1);

namespace App\Application\Shared\Schema;

final class Validator
{
    /**
     * @param array{
     *     rules?: list<array{name: string, value?: int|float|string|list<string>}>,
     *     type?: string|null,
     *     label?: string|null
     * } $schema
     *
     * @return list<string>
     */
    public static function validate(mixed $value, array $schema): array
    {
        $errors = [];
        $rules = $schema['rules'] ?? [];
        $type = $schema['type'] ?? null;

        if (is_string($value)) {
            $value = trim($value);

            if ('' === $value) {
                $value = null;
            }
        }

        $isNullable = self::hasRule($rules, 'nullable');
        $isRequired = self::hasRule($rules, 'required');

        if ($isRequired && null === $value) {
            return ['Campo obligatorio'];
        }

        if (null === $value) {
            return $isNullable ? [] : [];
        }

        $errors = array_merge(
            $errors,
            self::validateType($value, $type),
        );

        foreach ($rules as $rule) {
            $name = $rule['name'];
            $ruleValue = $rule['value'] ?? null;

            switch ($name) {
                case 'email':
                    if (
                        !is_string($value)
                        || !filter_var($value, FILTER_VALIDATE_EMAIL)
                    ) {
                        $errors[] = 'Email inválido';
                    }
                    break;

                case 'max':
                    if (
                        is_string($value)
                        && is_int($ruleValue)
                        && mb_strlen($value) > $ruleValue
                    ) {
                        $errors[] = 'Longitud máxima: '.$ruleValue;
                    }
                    break;

                case 'min_value':
                    if (
                        is_numeric($value)
                        && (float) $value < (float) $ruleValue
                    ) {
                        $errors[] = 'Valor mínimo: '.$ruleValue;
                    }
                    break;

                case 'max_value':
                    if (
                        is_numeric($value)
                        && (float) $value > (float) $ruleValue
                    ) {
                        $errors[] = 'Valor máximo: '.$ruleValue;
                    }
                    break;

                case 'regex':
                    if (
                        !is_string($value)
                        || !is_string($ruleValue)
                        || 1 !== preg_match($ruleValue, $value)
                    ) {
                        $errors[] = 'Formato inválido';
                    }
                    break;

                case 'date':
                    if (!self::isValidDate($value)) {
                        $errors[] = 'Fecha inválida';
                    }
                    break;

                case 'in':
                    if (
                        !is_array($ruleValue)
                        || !in_array($value, $ruleValue, true)
                    ) {
                        $allowed = is_array($ruleValue)
                            ? implode(', ', $ruleValue)
                            : '';

                        $errors[] = 'Valor no permitido. Permitidos: '.$allowed;
                    }
                    break;
            }
        }

        return $errors;
    }

    /**
     * @return list<string>
     */
    private static function validateType(mixed $value, ?string $type): array
    {
        return match ($type) {
            FieldType::STRING => self::validateString($value),
            FieldType::INT => self::validateInt($value),
            FieldType::FLOAT => self::validateFloat($value),
            FieldType::BOOL => self::validateBool($value),
            FieldType::UUID => self::validateUuid($value),
            default => [],
        };
    }

    /**
     * @return list<string>
     */
    private static function validateString(mixed $value): array
    {
        return is_string($value) ? [] : ['Ha de ser un string'];
    }

    /**
     * @return list<string>
     */
    private static function validateInt(mixed $value): array
    {
        return is_int($value) ? [] : ['Ha de ser un entero'];
    }

    /**
     * @return list<string>
     */
    private static function validateFloat(mixed $value): array
    {
        return is_float($value) ? [] : ['Ha de ser un número'];
    }

    /**
     * @return list<string>
     */
    private static function validateBool(mixed $value): array
    {
        return is_bool($value) ? [] : ['Ha de ser un booleano'];
    }

    /**
     * @return list<string>
     */
    private static function validateUuid(mixed $value): array
    {
        if (!is_string($value)) {
            return ['UUID inválido'];
        }

        return 1 === preg_match('/^[0-9a-f-]{36}$/', $value)
            ? []
            : ['UUID inválido'];
    }

    private static function isValidDate(mixed $value): bool
    {
        if (!is_string($value)) {
            return false;
        }

        return false !== strtotime($value);
    }

    /**
     * @param list<array{name: string, value?: int|float|string|list<string>}> $rules
     */
    private static function hasRule(array $rules, string $name): bool
    {
        foreach ($rules as $rule) {
            if ($rule['name'] === $name) {
                return true;
            }
        }

        return false;
    }
}
