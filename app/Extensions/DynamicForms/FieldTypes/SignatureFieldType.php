<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class SignatureFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'signature';
    }

    public function label(): string
    {
        return 'Tanda Tangan Digital';
    }
}
