<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

use App\Extensions\ImportExport\Enums\FieldDataType;

class FieldSchema
{
    /**
     * @param  array<int, string>  $aliases
     * @param  array<int, string>  $validationRules
     * @param  array<int, string>  $normalizers
     * @param  array<int, string>  $transformers
     * @param  array<string, string>  $enumMap
     */
    public function __construct(
        public readonly string $key,
        public readonly string $label,
        public readonly FieldDataType $type,
        public readonly string $description = '',
        public readonly bool $required = false,
        public readonly bool $requiredForInsertOnly = false,
        public readonly bool $uniqueIdentifier = false,
        public readonly bool $editableInPreview = true,
        public readonly bool $preserveOnBlankUpdate = true,
        public readonly string $sensitivity = 'internal',
        public readonly array $aliases = [],
        public readonly array $validationRules = [],
        public readonly array $normalizers = [],
        public readonly array $transformers = [],
        public readonly array $enumMap = [],
        public readonly ?string $relationResolver = null,
        public readonly string $sampleHint = '',
        public readonly string $group = 'Umum',
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function toArray(): array
    {
        return [
            'key' => $this->key,
            'label' => $this->label,
            'type' => $this->type->value,
            'description' => $this->description,
            'required' => $this->required,
            'required_for_insert_only' => $this->requiredForInsertOnly,
            'unique_identifier' => $this->uniqueIdentifier,
            'editable_in_preview' => $this->editableInPreview,
            'preserve_on_blank_update' => $this->preserveOnBlankUpdate,
            'sensitivity' => $this->sensitivity,
            'aliases' => $this->aliases,
            'validation_rules' => $this->validationRules,
            'normalizers' => $this->normalizers,
            'transformers' => $this->transformers,
            'enum_map' => $this->enumMap,
            'relation_resolver' => $this->relationResolver,
            'sample_hint' => $this->sampleHint,
            'group' => $this->group,
        ];
    }
}
