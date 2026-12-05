<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Services;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmissionValue;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Models\DinamisForm\Form;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use App\Services\DinamisForm\DynamicFormRuleParser;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FormValidationCompiler
{
    public function __construct(
        private readonly ConditionalLogicEvaluator $conditionalEvaluator,
        private readonly CustomFieldTypeRegistry $fieldTypeRegistry,
    ) {}

    /**
     * Validate and sanitize a submission payload against a specific FormVersion snapshot (or Form).
     * Automatically skips `required` and strips values for sections/fields hidden by conditional logic.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function compileAndValidate(
        FormVersion|Form|array $schemaSource,
        array $payload,
        ?int $formId = null,
        ?int $ignoreSubmissionId = null,
    ): array {
        $snapshot = $this->resolveSnapshot($schemaSource);
        $resolvedFormId = $formId ?? $this->resolveFormId($schemaSource, $snapshot);
        $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];

        $rules = [];
        $attributes = [];
        $dataToValidate = [];
        $sanitized = [];
        $fieldCastMap = [];
        $uniqueChecks = [];

        $usesSectionNesting = $this->detectSectionNesting($sections, $payload);

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $sectionTitle = (string) ($section['title'] ?? 'section');
            $sectionKey = (string) ($section['key'] ?? Str::snake($sectionTitle));
            $isRepeatableSection = (bool) ($section['is_repeatable'] ?? false);
            $sectionConditions = is_array($section['custom_conditions'] ?? null) ? $section['custom_conditions'] : null;

            $sectionState = $this->conditionalEvaluator->evaluate($sectionConditions, $payload, $sectionKey);
            if (! $sectionState['visible']) {
                // Hidden section: skip all validation and strip section values from sanitized payload
                continue;
            }

            $fields = is_array($section['fields'] ?? null) ? $section['fields'] : [];

            if ($usesSectionNesting && $isRepeatableSection) {
                $rows = isset($payload[$sectionKey]) && is_array($payload[$sectionKey]) ? array_values($payload[$sectionKey]) : [];
                $sanitized[$sectionKey] = [];
                $dataToValidate[$sectionKey] = [];

                foreach ($rows as $rowIndex => $row) {
                    $rowArray = is_array($row) ? $row : [];
                    $dataToValidate[$sectionKey][$rowIndex] = [];
                    $sanitized[$sectionKey][$rowIndex] = [];

                    $this->compileFieldList(
                        fields: $fields,
                        sourceData: $rowArray,
                        rootPayload: $payload,
                        sectionKey: $sectionKey,
                        pathPrefix: "{$sectionKey}.{$rowIndex}",
                        rules: $rules,
                        attributes: $attributes,
                        dataToValidate: $dataToValidate[$sectionKey][$rowIndex],
                        sanitized: $sanitized[$sectionKey][$rowIndex],
                        fieldCastMap: $fieldCastMap,
                        uniqueChecks: $uniqueChecks,
                        rowContext: $rowArray,
                    );
                }

                continue;
            }

            if ($usesSectionNesting) {
                $sectionData = isset($payload[$sectionKey]) && is_array($payload[$sectionKey]) ? $payload[$sectionKey] : [];
                $dataToValidate[$sectionKey] = [];
                $sanitized[$sectionKey] = [];

                $this->compileFieldList(
                    fields: $fields,
                    sourceData: $sectionData,
                    rootPayload: $payload,
                    sectionKey: $sectionKey,
                    pathPrefix: $sectionKey,
                    rules: $rules,
                    attributes: $attributes,
                    dataToValidate: $dataToValidate[$sectionKey],
                    sanitized: $sanitized[$sectionKey],
                    fieldCastMap: $fieldCastMap,
                    uniqueChecks: $uniqueChecks,
                    rowContext: $sectionData,
                );

                continue;
            }

            $this->compileFieldList(
                fields: $fields,
                sourceData: $payload,
                rootPayload: $payload,
                sectionKey: $sectionKey,
                pathPrefix: '',
                rules: $rules,
                attributes: $attributes,
                dataToValidate: $dataToValidate,
                sanitized: $sanitized,
                fieldCastMap: $fieldCastMap,
                uniqueChecks: $uniqueChecks,
                rowContext: $payload,
            );
        }

        $validator = Validator::make($dataToValidate, $rules, [], $attributes);

        if ($resolvedFormId !== null && $uniqueChecks !== []) {
            $validator->after(function ($v) use ($uniqueChecks, $resolvedFormId, $ignoreSubmissionId): void {
                foreach ($uniqueChecks as $check) {
                    $val = data_get($v->getData(), $check['data_path']);
                    if ($val === null || $val === '') {
                        continue;
                    }

                    if ($this->valueExistsInForm($resolvedFormId, $check['field_key'], $val, $check['field_type'], $ignoreSubmissionId)) {
                        $v->errors()->add(
                            $check['data_path'],
                            "Nilai {$check['label']} sudah digunakan sebelumnya pada formulir ini."
                        );
                    }
                }
            });
        }

        $validated = $validator->validate();

        // Apply type casting only to visible/present fields
        return $this->applyFieldCasts($sanitized, $validated, $fieldCastMap);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $sourceData
     * @param  array<string, mixed>  $rootPayload
     * @param  array<string, mixed>  $rules
     * @param  array<string, string>  $attributes
     * @param  array<string, mixed>  $dataToValidate
     * @param  array<string, mixed>  $sanitized
     * @param  array<string, array<string, mixed>>  $fieldCastMap
     * @param  array<int, array<string, string>>  $uniqueChecks
     * @param  array<string, mixed>|null  $rowContext
     */
    private function compileFieldList(
        array $fields,
        array $sourceData,
        array $rootPayload,
        string $sectionKey,
        string $pathPrefix,
        array &$rules,
        array &$attributes,
        array &$dataToValidate,
        array &$sanitized,
        array &$fieldCastMap,
        array &$uniqueChecks,
        ?array $rowContext = null,
    ): void {
        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $fieldKey = (string) ($field['field_key'] ?? $field['name'] ?? '');
            if ($fieldKey === '') {
                continue;
            }

            $inputType = (string) ($field['input_type'] ?? $field['type'] ?? 'text');
            if (CoreFieldCatalog::isLayoutType($inputType)) {
                continue;
            }

            $fieldConditions = is_array($field['custom_conditions'] ?? null) ? $field['custom_conditions'] : null;
            $condState = $this->conditionalEvaluator->evaluate($fieldConditions, $rootPayload, $sectionKey, $rowContext);

            if (! $condState['visible']) {
                // Hidden field: ignore validation rules and strip value from sanitized payload
                continue;
            }

            $dotPath = $pathPrefix !== '' ? "{$pathPrefix}.{$fieldKey}" : $fieldKey;
            $label = (string) ($field['input_name'] ?? $field['label'] ?? $fieldKey);
            $attributes[$dotPath] = $label;

            $children = is_array($field['children'] ?? null) ? $field['children'] : [];
            $isRepeater = in_array($inputType, ['repeater', 'json', 'nested_repeater', 'table_repeater'], true)
                || (bool) ($field['is_repeatable'] ?? false)
                || $children !== [];

            $rawValue = $sourceData[$fieldKey] ?? null;

            if ($isRepeater) {
                $rows = is_array($rawValue) ? array_values($rawValue) : [];
                $dataToValidate[$fieldKey] = $rows;
                $sanitized[$fieldKey] = [];

                $fieldRules = DynamicFormRuleParser::toLaravelRules(
                    $field['rules'] ?? null,
                    includeRequired: $condState['enabled'],
                    forceRequired: $condState['required'],
                    isFileField: false,
                );
                $fieldRules[] = 'array';
                if (! empty($field['min_rows']) && ($condState['required'] || $rows !== [])) {
                    $fieldRules[] = 'min:'.(int) $field['min_rows'];
                }
                if (! empty($field['max_rows'])) {
                    $fieldRules[] = 'max:'.(int) $field['max_rows'];
                }

                $rules[$dotPath] = array_values(array_unique($fieldRules));

                foreach ($rows as $childIdx => $childRow) {
                    $childRowArray = is_array($childRow) ? $childRow : [];
                    $dataToValidate[$fieldKey][$childIdx] = [];
                    $sanitized[$fieldKey][$childIdx] = [];

                    $this->compileFieldList(
                        fields: $children,
                        sourceData: $childRowArray,
                        rootPayload: $rootPayload,
                        sectionKey: $sectionKey,
                        pathPrefix: "{$dotPath}.{$childIdx}",
                        rules: $rules,
                        attributes: $attributes,
                        dataToValidate: $dataToValidate[$fieldKey][$childIdx],
                        sanitized: $sanitized[$fieldKey][$childIdx],
                        fieldCastMap: $fieldCastMap,
                        uniqueChecks: $uniqueChecks,
                        rowContext: $childRowArray,
                    );
                }

                continue;
            }

            $dataToValidate[$fieldKey] = $rawValue;
            $sanitized[$fieldKey] = $rawValue;

            $parsed = DynamicFormRuleParser::parse($field['rules'] ?? null);
            if ($parsed['is_unique_in_form']) {
                $uniqueChecks[] = [
                    'data_path' => $dotPath,
                    'field_key' => $fieldKey,
                    'field_type' => $inputType,
                    'label' => $label,
                ];
            }

            $compiledRules = DynamicFormRuleParser::toLaravelRules(
                $field['rules'] ?? null,
                includeRequired: $condState['enabled'],
                forceRequired: $condState['required'],
                isFileField: CoreFieldCatalog::isFileType($inputType),
            );

            $typeHandler = $this->fieldTypeRegistry->get($inputType);
            if ($typeHandler !== null) {
                $typeRules = $typeHandler->validationRules($field);
                $typeRuleList = is_array($typeRules) ? $typeRules : explode('|', $typeRules);
                foreach ($typeRuleList as $tr) {
                    $tr = trim((string) $tr);
                    if ($tr !== '' && ! in_array($tr, $compiledRules, true)) {
                        $compiledRules[] = $tr;
                    }
                }
            }

            $rules[$dotPath] = array_values(array_unique($compiledRules));
            $fieldCastMap[$dotPath] = [
                'type' => $inputType,
                'config' => $field,
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<string, mixed>  $payload
     */
    private function detectSectionNesting(array $sections, array $payload): bool
    {
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $sectionKey = (string) ($section['key'] ?? Str::snake((string) ($section['title'] ?? '')));
            if ($sectionKey !== '' && isset($payload[$sectionKey]) && is_array($payload[$sectionKey])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @return array<string, mixed>
     */
    private function resolveSnapshot(FormVersion|Form|array $schemaSource): array
    {
        if (is_array($schemaSource)) {
            return $schemaSource;
        }

        if ($schemaSource instanceof FormVersion) {
            return is_array($schemaSource->schema_snapshot) ? $schemaSource->schema_snapshot : [];
        }

        $published = $schemaSource->publishedVersion;
        if ($published instanceof FormVersion) {
            return is_array($published->schema_snapshot) ? $published->schema_snapshot : [];
        }

        return app(FormSchemaService::class)->buildSnapshotArray($schemaSource);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function resolveFormId(FormVersion|Form|array $schemaSource, array $snapshot): ?int
    {
        if ($schemaSource instanceof FormVersion) {
            return (int) $schemaSource->form_id;
        }

        if ($schemaSource instanceof Form) {
            return (int) $schemaSource->id;
        }

        return isset($snapshot['form']['id']) ? (int) $snapshot['form']['id'] : null;
    }

    private function valueExistsInForm(
        int $formId,
        string $fieldKey,
        mixed $value,
        string $fieldType,
        ?int $ignoreSubmissionId,
    ): bool {
        $query = FormSubmissionValue::query()
            ->where('form_id', $formId)
            ->where('field_key', $fieldKey)
            ->whereHas('submission', function ($q) use ($ignoreSubmissionId): void {
                $q->where('is_draft', false);
                if ($ignoreSubmissionId !== null) {
                    $q->where('id', '!=', $ignoreSubmissionId);
                }
            });

        if ($fieldType === 'number' && is_numeric($value)) {
            $query->where('value_number', (float) $value);
        } elseif ($fieldType === 'date') {
            $query->whereDate('value_date', (string) $value);
        } elseif ($fieldType === 'toggle') {
            $query->where('value_boolean', (bool) $value);
        } else {
            $query->where('value_string', trim((string) $value));
        }

        return $query->exists();
    }

    /**
     * @param  array<string, mixed>  $sanitized
     * @param  array<string, mixed>  $validated
     * @param  array<string, array<string, mixed>>  $fieldCastMap
     * @return array<string, mixed>
     */
    private function applyFieldCasts(array $sanitized, array $validated, array $fieldCastMap): array
    {
        $result = $sanitized;

        foreach ($fieldCastMap as $dotPath => $meta) {
            if (! data_get($result, $dotPath) && data_get($validated, $dotPath) === null) {
                continue;
            }

            $val = data_get($validated, $dotPath, data_get($result, $dotPath));
            $typeHandler = $this->fieldTypeRegistry->get((string) $meta['type']);

            if ($typeHandler !== null) {
                $val = $typeHandler->castValue($val, (array) $meta['config']);
            }

            data_set($result, $dotPath, $val);
        }

        return $result;
    }
}
