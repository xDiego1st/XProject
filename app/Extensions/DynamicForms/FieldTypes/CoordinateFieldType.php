<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class CoordinateFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'coordinate';
    }

    public function label(): string
    {
        return 'Koordinat Peta';
    }

    public function validationRules(array $fieldConfig = []): array
    {
        return ['string'];
    }
}
