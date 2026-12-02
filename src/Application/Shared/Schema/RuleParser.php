<?php

declare(strict_types=1);

namespace App\Application\Shared\Schema;

final class RuleParser
{
    /**
     * @param array{rules?: string, label?: string} $schemaField
     *
     * @return array{
     *     rules: list<array{name: string, value?: int|float|string|list<string>}>,
     *     label: string|null,
     *     type: string|null
     * }
     */
    public static function parse(array $schemaField): array
    {
        $parsed = [
            'rules' => [],
            'label' => $schemaField['label'] ?? null,
            'type' => null,
        ];

        $rulesString = $schemaField['rules'] ?? '';

        foreach (explode('|', $rulesString) as $part) {
            if (in_array($part, ['required', 'nullable', 'email'], true)) {
                $parsed['rules'][] = ['name' => $part];
                continue;
            }

            if (str_starts_with($part, 'max:')) {
                $parsed['rules'][] = [
                    'name' => 'max',
                    'value' => (int) substr($part, 4),
                ];
                continue;
            }

            if (str_starts_with($part, 'min_value:')) {
                $parsed['rules'][] = [
                    'name' => 'min_value',
                    'value' => (float) substr($part, 10),
                ];
                continue;
            }

            if (str_starts_with($part, 'max_value:')) {
                $parsed['rules'][] = [
                    'name' => 'max_value',
                    'value' => (float) substr($part, 10),
                ];
                continue;
            }

            if (str_starts_with($part, 'regex:')) {
                $parsed['rules'][] = [
                    'name' => 'regex',
                    'value' => substr($part, 6),
                ];
                continue;
            }

            if ('date' === $part) {
                $parsed['rules'][] = ['name' => 'date'];
                $parsed['type'] = FieldType::DATE;
                continue;
            }

            if (in_array(
                $part,
                [
                    FieldType::STRING,
                    FieldType::INT,
                    FieldType::UUID,
                    FieldType::BOOL,
                ],
                true,
            )) {
                $parsed['type'] = $part;
                continue;
            }

            if (str_starts_with($part, 'in:')) {
                $parsed['rules'][] = [
                    'name' => 'in',
                    'value' => explode(',', substr($part, 3)),
                ];
            }
        }

        return $parsed;
    }
}
