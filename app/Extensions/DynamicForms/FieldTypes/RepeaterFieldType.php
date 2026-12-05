<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class RepeaterFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'repeater';
    }

    public function label(): string
    {
        return 'Grup Berulang (Repeater)';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['array'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): array
    {
        return is_array($value) ? array_values($value) : [];
    }
}
