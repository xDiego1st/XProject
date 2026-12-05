<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class RadioFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'radio';
    }

    public function label(): string
    {
        return 'Pilihan Radio';
    }
}
