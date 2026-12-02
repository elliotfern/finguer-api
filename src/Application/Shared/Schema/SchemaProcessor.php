<?php

declare(strict_types=1);

namespace App\Application\Shared\Schema;

final class SchemaProcessor
{
    /**
     * @param array<string, mixed>                                 $input
     * @param array<string, array{rules?: string, label?: string}> $schema
     *
     * @return array<string, mixed>
     *
     * @throws SchemaValidationException
     */
    public static function process(array $input, array $schema): array
    {
        $result = [];

        /**
         * @var array<string, array{label: string, messages: list<string>}> $errors
         */
        $errors = [];

        foreach ($schema as $field => $rulesRaw) {
            $rules = RuleParser::parse($rulesRaw);

            $value = $input[$field] ?? null;

            if (is_string($value)) {
                $value = trim($value);

                if ('' === $value) {
                    $value = null;
                }
            }

            $value = Normalizer::normalize($value, $rules);

            $fieldErrors = Validator::validate($value, $rules);

            if ([] !== $fieldErrors) {
                $errors[$field] = [
                    'label' => $rules['label'] ?? $field,
                    'messages' => $fieldErrors,
                ];

                continue;
            }

            $result[$field] = $value;
        }

        if ([] !== $errors) {
            throw new SchemaValidationException($errors);
        }

        return $result;
    }
}
