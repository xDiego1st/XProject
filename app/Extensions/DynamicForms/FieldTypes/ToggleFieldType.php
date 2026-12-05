<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class ToggleFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'toggle';
    }

    public function label(): string
    {
        return 'Sakelar (Ya/Tidak)';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['boolean'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): ?bool
    {
        if ($value === null || $value === '') {
            return null;
        }

        return filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value;
    }
}
