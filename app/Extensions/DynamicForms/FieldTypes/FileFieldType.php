<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class FileFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'file';
    }

    public function label(): string
    {
        return 'Unggah Berkas';
    }
}
