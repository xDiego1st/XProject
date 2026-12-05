<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class HeadingFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'heading';
    }

    public function label(): string
    {
        return 'Judul Bagian (Layout)';
    }

    public function isLayout(): bool
    {
        return true;
    }

    public function castValue(mixed $value, array $fieldConfig = []): mixed
    {
        return null;
    }
}
