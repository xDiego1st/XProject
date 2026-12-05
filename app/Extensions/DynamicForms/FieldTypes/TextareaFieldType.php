<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class TextareaFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'textarea';
    }

    public function label(): string
    {
        return 'Teks Panjang';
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

        return (string) $value;
    }
}
