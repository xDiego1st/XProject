<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\FieldTypes;

use App\Platform\Contracts\CustomFieldTypeContract;
use App\Platform\Contracts\CustomFieldTypeRegistry;

final class CoreFieldCatalog
{
    /**
     * @return array<int, class-string<CustomFieldTypeContract>>
     */
    public static function classes(): array
    {
        return [
            TextFieldType::class,
            TextareaFieldType::class,
            NumberFieldType::class,
            EmailFieldType::class,
            PhoneFieldType::class,
            UrlFieldType::class,
            DateFieldType::class,
            TimeFieldType::class,
            DateTimeFieldType::class,
            SelectFieldType::class,
            MultiSelectFieldType::class,
            RadioFieldType::class,
            CheckboxFieldType::class,
            ToggleFieldType::class,
            FileFieldType::class,
            ImageFieldType::class,
            SignatureFieldType::class,
            CoordinateFieldType::class,
            RepeaterFieldType::class,
            HeadingFieldType::class,
            DescriptionBlockFieldType::class,
        ];
    }

    /**
     * @return array<string, CustomFieldTypeContract>
     */
    public static function all(): array
    {
        $catalog = [];

        foreach (self::classes() as $className) {
            /** @var CustomFieldTypeContract $instance */
            $instance = new $className;
            $catalog[$instance->type()] = $instance;
        }

        return $catalog;
    }

    /**
     * @return array<int, string>
     */
    public static function types(): array
    {
        return array_keys(self::all());
    }

    /**
     * @return array<int, string>
     */
    public static function layoutTypes(): array
    {
        return ['heading', 'description_block'];
    }

    public static function isLayoutType(string $type): bool
    {
        return in_array(strtolower(trim($type)), self::layoutTypes(), true);
    }

    public static function isFileType(string $type): bool
    {
        return in_array(strtolower(trim($type)), ['file', 'image', 'photo', 'camera', 'dokumen', 'signature'], true);
    }

    public static function registerAll(CustomFieldTypeRegistry $registry): void
    {
        foreach (self::classes() as $className) {
            $registry->register($className);
        }
    }
}
