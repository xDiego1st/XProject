<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class EmailFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'email';
    }

    public function label(): string
    {
        return 'Alamat Email';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['email'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return strtolower(trim((string) $value));
    }
}
