<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class PhoneFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'phone';
    }

    public function label(): string
    {
        return 'Nomor Telepon';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['string', 'max:24'];
    }

    public function castValue(mixed $value, array $fieldConfig = []): ?string
    {
        if ($value === null || $value === '') {
            return null;
        }

        return trim((string) $value);
    }
}
