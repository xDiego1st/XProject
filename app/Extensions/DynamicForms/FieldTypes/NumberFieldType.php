<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class NumberFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'number';
    }

    public function label(): string
    {
        return 'Angka';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['numeric'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): int|float|string|null
    {
        if ($value === null || $value === '') {
            return null;
        }

        if (! is_numeric($value)) {
            return $value;
        }

        $str = (string) $value;
        if (str_contains($str, '.')) {
            return (float) $value;
        }

        // Preserve leading-zero numeric identifiers (e.g. 16-digit codes) if string starts with 0 and length > 1
        if (is_string($value) && strlen($value) > 1 && str_starts_with($value, '0')) {
            return $value;
        }

        return (int) $value;
    }
}
