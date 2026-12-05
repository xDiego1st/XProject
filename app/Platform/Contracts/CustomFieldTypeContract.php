<?php

declare(strict_types=1);

namespace App\Platform\Contracts;

interface CustomFieldTypeContract
{
    public function type(): string;

    public function label(): string;

    public function component(): string;

    /**
     * @param  array<string, mixed>  $fieldConfig
     * @return array<int, string>|string
     */
    public function validationRules(array $fieldConfig = []): array|string;

    /**
     * @param  array<string, mixed>  $fieldConfig
     */
    public function castValue(mixed $value, array $fieldConfig = []): mixed;
}
