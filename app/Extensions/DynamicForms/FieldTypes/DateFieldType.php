<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class DateFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'date';
    }

    public function label(): string
    {
        return 'Tanggal';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['date'];
    }
}
