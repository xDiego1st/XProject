<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

class DescriptionBlockFieldType extends AbstractCoreFieldType
{
    public function type(): string
    {
        return 'description_block';
    }

    public function label(): string
    {
        return 'Blok Deskripsi (Layout)';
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
