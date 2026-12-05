<?php

declare(strict_types=1);

namespace App\Extensions\ImportExport\DTO;

class FieldSchemaRegistry
{
    /** @var array<string, FieldSchema> */
    private array $fields = [];

    /**
     * @param  array<int, FieldSchema>  $fields
     */
    public function __construct(array $fields = [])
    {
        foreach ($fields as $field) {
            $this->fields[$field->key] = $field;
        }
    }

    /**
     * @return array<string, FieldSchema>
     */
    public function all(): array
    {
        return $this->fields;
    }

    public function get(string $key): ?FieldSchema
    {
        return $this->fields[$key] ?? null;
    }

    public function has(string $key): bool
    {
        return isset($this->fields[$key]);
    }

    /**
     * @return array<int, string>
     */
    public function keys(): array
    {
        return array_keys($this->fields);
    }

    /**
     * @return array<int, string>
     */
    public function whitelistKeys(): array
    {
        return $this->keys();
    }

    /**
     * @return array<int, string>
     */
    public function requiredKeys(): array
    {
        return array_values(array_map(
            static fn (FieldSchema $f): string => $f->key,
            array_filter($this->fields, static fn (FieldSchema $f): bool => $f->required)
        ));
    }

    /**
     * @return array<int, string>
     */
    public function uniqueIdentifierKeys(): array
    {
        return array_values(array_map(
            static fn (FieldSchema $f): string => $f->key,
            array_filter($this->fields, static fn (FieldSchema $f): bool => $f->uniqueIdentifier)
        ));
    }

    /**
     * @return array<int, string>
     */
    public function editableKeys(): array
    {
        return array_values(array_map(
            static fn (FieldSchema $f): string => $f->key,
            array_filter($this->fields, static fn (FieldSchema $f): bool => $f->editableInPreview)
        ));
    }

    public function fingerprint(): string
    {
        $signature = [];
        foreach ($this->fields as $field) {
            $signature[] = [
                'key' => $field->key,
                'type' => $field->type->value,
                'required' => $field->required,
                'unique' => $field->uniqueIdentifier,
                'resolver' => $field->relationResolver,
                'rules' => $field->validationRules,
            ];
        }

        return hash('sha256', (string) json_encode($signature, JSON_UNESCAPED_UNICODE));
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function toUiArray(): array
    {
        return array_values(array_map(
            static fn (FieldSchema $f): array => $f->toArray(),
            $this->fields
        ));
    }
}
