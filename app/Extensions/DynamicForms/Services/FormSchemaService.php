<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Services;

use App\Extensions\DynamicForms\Models\FormVersion;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\DinamisForm\FormSection;
use App\Models\DinamisForm\FormStatus;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class FormSchemaService
{
    /**
     * Non-destructive upsert of form sections and fields (including nested children)
     * keyed by `field_uuid` and section `id`. Preserves existing rules, conditional logic,
     * dependencies, options, layout config, and sensitivity flags when omitted in partial updates.
     *
     * @param  array<int, array<string, mixed>>  $sectionsPayload
     */
    public function upsertStructure(Form $form, array $sectionsPayload, ?int $actorId = null): Form
    {
        return DB::transaction(function () use ($form, $sectionsPayload, $actorId): Form {
            $existingSections = FormSection::query()
                ->where('form_id', $form->id)
                ->get()
                ->keyBy('id');

            $sectionIds = $existingSections->keys()->all();
            $existingFields = $this->loadAllFormFields($sectionIds);

            $fieldsByUuid = [];
            $fieldsById = [];
            foreach ($existingFields as $existingField) {
                $fieldsById[(int) $existingField->id] = $existingField;
                if (! empty($existingField->field_uuid)) {
                    $fieldsByUuid[(string) $existingField->field_uuid] = $existingField;
                }
            }

            $keptSectionIds = [];
            $keptFieldIds = [];

            foreach (array_values($sectionsPayload) as $sectionIndex => $sectionData) {
                if (! is_array($sectionData)) {
                    continue;
                }

                $sectionId = isset($sectionData['id']) && is_numeric($sectionData['id'])
                    ? (int) $sectionData['id']
                    : null;

                /** @var FormSection|null $existingSection */
                $existingSection = $sectionId !== null ? $existingSections->get($sectionId) : null;

                $attributes = [
                    'form_id' => $form->id,
                    'title' => (string) ($sectionData['title'] ?? $existingSection?->title ?? ('Bagian '.($sectionIndex + 1))),
                    'description' => array_key_exists('description', $sectionData)
                        ? $sectionData['description']
                        : $existingSection?->description,
                    'custom_conditions' => array_key_exists('custom_conditions', $sectionData)
                        ? $sectionData['custom_conditions']
                        : $existingSection?->custom_conditions,
                    'ordering' => array_key_exists('ordering', $sectionData)
                        ? (int) $sectionData['ordering']
                        : (array_key_exists('order', $sectionData) ? (int) $sectionData['order'] : ($sectionIndex + 1)),
                    'is_repeatable' => array_key_exists('is_repeatable', $sectionData)
                        ? (bool) $sectionData['is_repeatable']
                        : ($existingSection?->is_repeatable ?? false),
                ];

                if ($existingSection !== null) {
                    $existingSection->fill($attributes)->save();
                    $section = $existingSection;
                } else {
                    $section = FormSection::query()->create($attributes);
                }

                $keptSectionIds[] = (int) $section->id;

                $fieldsPayload = is_array($sectionData['fields'] ?? null) ? $sectionData['fields'] : [];
                $this->upsertFieldsRecursive(
                    fieldsPayload: $fieldsPayload,
                    sectionId: (int) $section->id,
                    parentFieldId: null,
                    fieldsByUuid: $fieldsByUuid,
                    fieldsById: $fieldsById,
                    keptFieldIds: $keptFieldIds,
                );
            }

            // Delete only fields that were explicitly removed from the structure
            $removedFieldIds = array_values(array_diff(array_keys($fieldsById), $keptFieldIds));
            if ($removedFieldIds !== []) {
                FormField::query()->whereIn('id', $removedFieldIds)->delete();
            }

            // Delete only sections that were explicitly removed from the structure
            $removedSectionIds = array_values(array_diff(array_keys($existingSections->all()), $keptSectionIds));
            if ($removedSectionIds !== []) {
                FormSection::query()->whereIn('id', $removedSectionIds)->delete();
            }

            if ($actorId !== null) {
                $form->updated_by = $actorId;
                $form->save();
            }

            Cache::forget("form_schema:{$form->id}");

            return $form->fresh([
                'sections' => fn ($q) => $q->orderBy('ordering'),
                'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
            ]);
        });
    }

    /**
     * Create an immutable published FormVersion JSON snapshot and set it active on the Form.
     */
    public function publishVersion(Form $form, ?int $actorId = null): FormVersion
    {
        return DB::transaction(function () use ($form, $actorId): FormVersion {
            $nextVersion = ((int) FormVersion::query()
                ->where('form_id', $form->id)
                ->max('version_number')) + 1;

            // Ensure all fields have stable field_uuid before snapshotting
            $freshForm = $form->fresh([
                'sections' => fn ($q) => $q->orderBy('ordering'),
                'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
            ]) ?? $form;

            $this->ensureFieldUuidsRecursive($freshForm);

            $snapshot = $this->buildSnapshotArray($freshForm, $nextVersion);

            $version = FormVersion::query()->create([
                'form_id' => $freshForm->id,
                'version_number' => $nextVersion,
                'schema_snapshot' => $snapshot,
                'published_by' => $actorId,
                'published_at' => now(),
            ]);

            $freshForm->forceFill([
                'current_published_version_id' => $version->id,
                'status' => Form::STATUS_PUBLISHED,
                'is_active' => true,
                'updated_by' => $actorId ?? $freshForm->updated_by,
            ])->save();

            Cache::forget("form_schema:{$freshForm->id}");

            return $version;
        });
    }

    /**
     * Duplicate an existing form (with sections, fields, nested children, and statuses) as a draft.
     */
    public function duplicateForm(Form $form, string $newName, string $newSlug, ?int $actorId = null): Form
    {
        return DB::transaction(function () use ($form, $newName, $newSlug, $actorId): Form {
            $clone = Form::query()->create([
                'name' => $newName,
                'slug' => $newSlug,
                'description' => $form->description,
                'status' => Form::STATUS_DRAFT,
                'is_active' => true,
                'current_published_version_id' => null,
                'created_by' => $actorId,
                'updated_by' => $actorId,
            ]);

            $sections = $form->sections()
                ->with(['fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive')])
                ->orderBy('ordering')
                ->get();

            foreach ($sections as $section) {
                $clonedSection = FormSection::query()->create([
                    'form_id' => $clone->id,
                    'title' => $section->title,
                    'description' => $section->description,
                    'custom_conditions' => $section->custom_conditions,
                    'ordering' => $section->ordering,
                    'is_repeatable' => (bool) $section->is_repeatable,
                ]);

                $this->cloneFieldsRecursive($section->fields, (int) $clonedSection->id, null);
            }

            foreach ($form->statuses as $status) {
                FormStatus::query()->create([
                    'form_id' => $clone->id,
                    'key' => $status->key,
                    'category' => $status->category,
                    'label' => $status->label,
                    'desc' => $status->desc,
                    'color' => $status->color,
                    'icon' => $status->icon,
                    'order' => $status->order,
                ]);
            }

            return $clone->fresh([
                'sections' => fn ($q) => $q->orderBy('ordering'),
                'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
            ]);
        });
    }

    public function archiveForm(Form $form, ?int $actorId = null): Form
    {
        $form->forceFill([
            'status' => Form::STATUS_ARCHIVED,
            'is_active' => false,
            'updated_by' => $actorId ?? $form->updated_by,
        ])->save();

        Cache::forget("form_schema:{$form->id}");

        return $form->fresh();
    }

    /**
     * Build a portable schema snapshot array from a Form model.
     *
     * @return array<string, mixed>
     */
    public function buildSnapshotArray(Form $form, ?int $versionNumber = null): array
    {
        $form->loadMissing([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ]);

        $sectionsSnapshot = [];
        foreach ($form->sections as $section) {
            $sectionsSnapshot[] = [
                'id' => (int) $section->id,
                'key' => Str::snake((string) $section->title),
                'title' => (string) $section->title,
                'description' => $section->description,
                'custom_conditions' => $section->custom_conditions,
                'ordering' => (int) $section->ordering,
                'is_repeatable' => (bool) $section->is_repeatable,
                'fields' => $this->serializeFieldsRecursive($section->fields),
            ];
        }

        return [
            'form' => [
                'id' => (int) $form->id,
                'name' => (string) $form->name,
                'slug' => (string) $form->slug,
                'description' => $form->description,
                'version_number' => $versionNumber,
            ],
            'sections' => $sectionsSnapshot,
        ];
    }

    /**
     * @param  array<int, int>  $sectionIds
     * @return array<int, FormField>
     */
    private function loadAllFormFields(array $sectionIds): array
    {
        if ($sectionIds === []) {
            return [];
        }

        $rootFields = FormField::query()
            ->whereIn('form_section_id', $sectionIds)
            ->with('childrenRecursive')
            ->get();

        $all = [];
        $collect = function ($fields) use (&$all, &$collect): void {
            foreach ($fields as $field) {
                $all[] = $field;
                if ($field->relationLoaded('childrenRecursive') && $field->childrenRecursive->isNotEmpty()) {
                    $collect($field->childrenRecursive);
                }
            }
        };

        $collect($rootFields);

        return $all;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fieldsPayload
     * @param  array<string, FormField>  $fieldsByUuid
     * @param  array<int, FormField>  $fieldsById
     * @param  array<int, int>  $keptFieldIds
     */
    private function upsertFieldsRecursive(
        array $fieldsPayload,
        int $sectionId,
        ?int $parentFieldId,
        array &$fieldsByUuid,
        array &$fieldsById,
        array &$keptFieldIds,
    ): void {
        foreach (array_values($fieldsPayload) as $fieldIndex => $fieldData) {
            if (! is_array($fieldData)) {
                continue;
            }

            $uuid = isset($fieldData['field_uuid']) && is_string($fieldData['field_uuid']) && trim($fieldData['field_uuid']) !== ''
                ? trim($fieldData['field_uuid'])
                : null;
            $numericId = isset($fieldData['id']) && is_numeric($fieldData['id'])
                ? (int) $fieldData['id']
                : null;

            $existing = null;
            if ($uuid !== null && isset($fieldsByUuid[$uuid])) {
                $existing = $fieldsByUuid[$uuid];
            } elseif ($numericId !== null && isset($fieldsById[$numericId])) {
                $existing = $fieldsById[$numericId];
            }

            $inputName = (string) ($fieldData['input_name'] ?? $fieldData['label'] ?? $existing?->input_name ?? '');
            $fieldKey = (string) ($fieldData['field_key'] ?? $fieldData['name'] ?? $existing?->field_key ?? Str::snake($inputName));
            if ($inputName === '' && $fieldKey === '') {
                continue;
            }
            if ($inputName === '') {
                $inputName = Str::headline($fieldKey);
            }
            if ($fieldKey === '') {
                $fieldKey = Str::snake($inputName);
            }

            $inputType = (string) ($fieldData['input_type'] ?? $fieldData['type'] ?? $existing?->input_type ?? 'text');
            $fieldType = (string) ($fieldData['field_type'] ?? $existing?->field_type ?? $this->inferFieldStorageType($inputType));

            $rulesValue = array_key_exists('rules', $fieldData)
                ? $fieldData['rules']
                : ($existing?->rules);

            $isRepeatable = array_key_exists('is_repeatable', $fieldData)
                ? (bool) $fieldData['is_repeatable']
                : ($existing?->is_repeatable ?? in_array($inputType, ['repeater', 'json'], true));

            $attributes = [
                'form_section_id' => $parentFieldId === null ? $sectionId : null,
                'parent_field_id' => $parentFieldId,
                'field_uuid' => $existing?->field_uuid ?: ($uuid ?? (string) Str::uuid()),
                'field_key' => $fieldKey,
                'field_type' => $fieldType,
                'input_name' => $inputName,
                'input_type' => $inputType,
                'input_desc' => array_key_exists('input_desc', $fieldData)
                    ? $fieldData['input_desc']
                    : $existing?->input_desc,
                'placeholder' => array_key_exists('placeholder', $fieldData)
                    ? $fieldData['placeholder']
                    : $existing?->placeholder,
                'rules' => $rulesValue,
                'is_repeatable' => $isRepeatable,
                'min_rows' => array_key_exists('min_rows', $fieldData)
                    ? $fieldData['min_rows']
                    : $existing?->min_rows,
                'max_rows' => array_key_exists('max_rows', $fieldData)
                    ? $fieldData['max_rows']
                    : $existing?->max_rows,
                'is_searchable' => array_key_exists('is_searchable', $fieldData)
                    ? (bool) $fieldData['is_searchable']
                    : ($existing?->is_searchable ?? false),
                'is_sensitive' => array_key_exists('is_sensitive', $fieldData)
                    ? (bool) $fieldData['is_sensitive']
                    : ($existing?->is_sensitive ?? false),
                'options' => array_key_exists('options', $fieldData)
                    ? $fieldData['options']
                    : $existing?->options,
                'layout_config' => array_key_exists('layout_config', $fieldData)
                    ? $fieldData['layout_config']
                    : $existing?->layout_config,
                'custom_conditions' => array_key_exists('custom_conditions', $fieldData)
                    ? $fieldData['custom_conditions']
                    : $existing?->custom_conditions,
                'action_buttons' => array_key_exists('action_buttons', $fieldData)
                    ? $fieldData['action_buttons']
                    : $existing?->action_buttons,
                'depends_on' => array_key_exists('depends_on', $fieldData)
                    ? $fieldData['depends_on']
                    : $existing?->depends_on,
                'ordering' => array_key_exists('ordering', $fieldData)
                    ? (int) $fieldData['ordering']
                    : (array_key_exists('order', $fieldData) ? (int) $fieldData['order'] : ($fieldIndex + 1)),
            ];

            if ($existing !== null) {
                $existing->fill($attributes)->save();
                $field = $existing;
            } else {
                $field = FormField::query()->create($attributes);
                $fieldsById[(int) $field->id] = $field;
                $fieldsByUuid[(string) $field->field_uuid] = $field;
            }

            $keptFieldIds[] = (int) $field->id;

            if (! empty($fieldData['children']) && is_array($fieldData['children'])) {
                $this->upsertFieldsRecursive(
                    fieldsPayload: $fieldData['children'],
                    sectionId: $sectionId,
                    parentFieldId: (int) $field->id,
                    fieldsByUuid: $fieldsByUuid,
                    fieldsById: $fieldsById,
                    keptFieldIds: $keptFieldIds,
                );
            }
        }
    }

    private function ensureFieldUuidsRecursive(Form $form): void
    {
        foreach ($form->sections as $section) {
            $this->assignMissingUuids($section->fields);
        }
    }

    private function assignMissingUuids(iterable $fields): void
    {
        foreach ($fields as $field) {
            if (empty($field->field_uuid)) {
                $field->field_uuid = (string) Str::uuid();
                $field->save();
            }

            if ($field->relationLoaded('childrenRecursive') && $field->childrenRecursive->isNotEmpty()) {
                $this->assignMissingUuids($field->childrenRecursive);
            }
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    private function serializeFieldsRecursive(iterable $fields): array
    {
        $serialized = [];

        foreach ($fields as $field) {
            $children = $field->relationLoaded('childrenRecursive')
                ? $this->serializeFieldsRecursive($field->childrenRecursive)
                : [];

            $serialized[] = [
                'id' => (int) $field->id,
                'field_uuid' => (string) $field->field_uuid,
                'field_key' => (string) $field->field_key,
                'field_type' => (string) $field->field_type,
                'input_name' => (string) $field->input_name,
                'input_type' => (string) $field->input_type,
                'input_desc' => $field->input_desc,
                'placeholder' => $field->placeholder,
                'rules' => $field->rules,
                'is_repeatable' => (bool) $field->is_repeatable,
                'min_rows' => $field->min_rows,
                'max_rows' => $field->max_rows,
                'is_searchable' => (bool) $field->is_searchable,
                'is_sensitive' => (bool) $field->is_sensitive,
                'options' => $field->options,
                'layout_config' => $field->layout_config,
                'custom_conditions' => $field->custom_conditions,
                'action_buttons' => $field->action_buttons,
                'depends_on' => $field->depends_on,
                'ordering' => (int) $field->ordering,
                'children' => $children,
            ];
        }

        return $serialized;
    }

    private function cloneFieldsRecursive(iterable $fields, int $sectionId, ?int $parentFieldId): void
    {
        foreach ($fields as $field) {
            $cloned = FormField::query()->create([
                'form_section_id' => $parentFieldId === null ? $sectionId : null,
                'parent_field_id' => $parentFieldId,
                'field_uuid' => (string) Str::uuid(),
                'field_key' => $field->field_key,
                'field_type' => $field->field_type,
                'input_name' => $field->input_name,
                'input_type' => $field->input_type,
                'input_desc' => $field->input_desc,
                'placeholder' => $field->placeholder,
                'rules' => $field->rules,
                'is_repeatable' => (bool) $field->is_repeatable,
                'min_rows' => $field->min_rows,
                'max_rows' => $field->max_rows,
                'is_searchable' => (bool) $field->is_searchable,
                'is_sensitive' => (bool) $field->is_sensitive,
                'options' => $field->options,
                'layout_config' => $field->layout_config,
                'custom_conditions' => $field->custom_conditions,
                'action_buttons' => $field->action_buttons,
                'depends_on' => $field->depends_on,
                'ordering' => $field->ordering,
            ]);

            if ($field->relationLoaded('childrenRecursive') && $field->childrenRecursive->isNotEmpty()) {
                $this->cloneFieldsRecursive($field->childrenRecursive, $sectionId, (int) $cloned->id);
            }
        }
    }

    private function inferFieldStorageType(string $inputType): string
    {
        return match (strtolower(trim($inputType))) {
            'number' => 'number',
            'date' => 'date',
            'datetime' => 'datetime',
            'toggle' => 'boolean',
            'repeater', 'json', 'checkbox', 'multi_select' => 'json',
            default => 'string',
        };
    }
}
