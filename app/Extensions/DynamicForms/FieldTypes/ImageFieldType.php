<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class ImageFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'image';
    }

    public function label(): string
    {
        return 'Unggah Gambar / Kamera';
    }
}
