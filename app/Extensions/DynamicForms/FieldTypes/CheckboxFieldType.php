<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class CheckboxFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'checkbox';
    }

    public function label(): string
    {
        return 'Kotak Centang';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['array'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): array
    {
        if ($value === null || $value === '') {
            return [];
        }

        return is_array($value) ? array_values($value) : [$value];
    }
}
