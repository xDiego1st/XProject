<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

use App\Platform\Contracts\CustomFieldTypeContract;

abstract class AbstractCoreFieldType implements CustomFieldTypeContract
{
    public function component(): string
    {
        return 'custom.dynamic-forms.fields.'.$this->type();
    }

    /**
     * @param  array<string, mixed>  $fieldConfig
     * @return array<int, string>|string
     */
    public function validationRules(array $fieldConfig = []): array|string
    {
        return [];
    }

    /**
     * @param  array<string, mixed>  $fieldConfig
     */
    public function castValue(mixed $value, array $fieldConfig = []): mixed
    {
        if ($value === '') {
            return null;
        }

        return $value;
    }

    public function isLayout(): bool
    {
        return false;
    }
}
