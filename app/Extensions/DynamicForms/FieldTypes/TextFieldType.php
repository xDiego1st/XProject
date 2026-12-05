<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class TextFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'text';
    }

    public function label(): string
    {
        return 'Teks Singkat';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['string'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }
}
