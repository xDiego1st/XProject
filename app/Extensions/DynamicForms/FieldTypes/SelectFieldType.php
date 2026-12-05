<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class SelectFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'select';
    }

    public function label(): string
    {
        return 'Pilihan Tunggal (Select2)';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return [];
    }
}
