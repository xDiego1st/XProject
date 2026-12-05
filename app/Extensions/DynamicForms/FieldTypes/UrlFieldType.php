<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class UrlFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'url';
    }

    public function label(): string
    {
        return 'Tautan URL';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['url'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }
}
