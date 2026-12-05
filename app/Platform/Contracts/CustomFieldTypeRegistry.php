<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

use Illuminate\Contracts\Container\Container;
use InvalidArgumentException;

final class CustomFieldTypeRegistry
{
    /**
     * @var array<string, CustomFieldTypeContract|class-string<CustomFieldTypeContract>>
     */
    private array $types = [];

    public function __construct(
        private readonly Container $container,
    ) {}

    /**
     * @param  CustomFieldTypeContract|class-string<CustomFieldTypeContract>  $fieldType
     */
    public function register(CustomFieldTypeContract|string $fieldType): void
    {
        $instance = $this->resolveFieldType($fieldType);
        $this->types[$instance->type()] = $instance;
    }

    public function has(string $type): bool
    {
        return array_key_exists($type, $this->types);
    }

    public function get(string $type): ?CustomFieldTypeContract
    {
        if (! $this->has($type)) {
            return null;
        }

        return $this->resolveFieldType($this->types[$type]);
    }

    /**
     * @return array<string, CustomFieldTypeContract>
     */
    public function all(): array
    {
        $resolved = [];

        foreach ($this->types as $type => $fieldType) {
            $resolved[$type] = $this->resolveFieldType($fieldType);
        }

        return $resolved;
    }

    /**
     * @param  CustomFieldTypeContract|class-string<CustomFieldTypeContract>  $fieldType
     */
    private function resolveFieldType(CustomFieldTypeContract|string $fieldType): CustomFieldTypeContract
    {
        if ($fieldType instanceof CustomFieldTypeContract) {
            return $fieldType;
        }

        $instance = $this->container->make($fieldType);

        if (! $instance instanceof CustomFieldTypeContract) {
            throw new InvalidArgumentException(sprintf(
                'Custom field type [%s] must implement %s.',
                $fieldType,
                CustomFieldTypeContract::class
            ));
        }

        return $instance;
    }
}
