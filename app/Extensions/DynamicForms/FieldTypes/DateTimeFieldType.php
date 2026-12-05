<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class DateTimeFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'datetime';
    }

    public function label(): string
    {
        return 'Tanggal & Waktu';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['date'];
    }
}
