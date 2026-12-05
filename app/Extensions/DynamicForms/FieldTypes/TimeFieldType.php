<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class TimeFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'time';
    }

    public function label(): string
    {
        return 'Waktu';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['string'];
    }
}
