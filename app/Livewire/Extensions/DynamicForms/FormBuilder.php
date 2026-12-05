<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DynamicForms;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\ConditionalLogicEvaluator;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Models\DinamisForm\Form;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\DinamisForm\DynamicFormRuleParser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FormBuilder extends Component
{
    use WithProgressiveDeferredLoad;

    #[Locked]
    public int $formId;

    public string $formName = '';

    public string $formSlug = '';

    public string $formDescription = '';

    public string $formStatus = Form::STATUS_DRAFT;

    public ?int $currentVersionNumber = null;

    public string $activeTab = 'builder';

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sections = [];

    /**
     * Active inspector target: 'section:0' or '0.fields.1' or '0.fields.1.children.0'
     */
    public ?string $selectedTargetPath = null;

    /**
     * Live validation configurator state synced with selected field's `rules`.
     *
     * @var array<string, mixed>
     */
    public array $validationEditor = [
        'required' => false,
        'numeric' => false,
        'integer' => false,
        'decimal' => false,
        'decimal_precision' => '0,2',
        'email' => false,
        'url' => false,
        'min' => '',
        'max' => '',
        'digits' => '',
        'regex' => '',
        'date_before' => '',
        'date_after' => '',
        'mimes' => '',
        'max_size' => '',
        'in_options' => '',
        'unique_in_form' => false,
    ];

    /**
     * Live preview formdata state.
     *
     * @var array<string, mixed>
     */
    public array $formdata = [];

    /**
     * Snapshot version currently inspected in version preview modal.
     *
     * @var array<string, mixed>|null
     */
    public ?array $inspectingVersionSnapshot = null;

    public ?int $inspectingVersionNumber = null;

    public function mount(int $id): void
    {
        $this->authorizeView();

        $this->formId = $id;
        $this->loadFormFromDatabase();
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.view', 'forms.manage']),
            403,
            'Anda tidak memiliki akses ke Form Builder.'
        );
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        Gate::forUser($user)->authorize('forms.manage');
    }

    protected function authorizePublish(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.publish', 'forms.manage']),
            403,
            'Anda tidak memiliki izin untuk mempublikasikan versi formulir.'
        );
    }

    public function setTab(string $tab): void
    {
        $allowed = ['builder', 'preview', 'versions'];
        $this->activeTab = in_array($tab, $allowed, true) ? $tab : 'builder';

        if ($this->activeTab === 'preview') {
            $this->initializePreviewData();
        }
    }

    public function loadFormFromDatabase(): void
    {
        $form = Form::with([
            'publishedVersion:id,form_id,version_number',
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ])->findOrFail($this->formId);

        $this->formName = (string) $form->name;
        $this->formSlug = (string) $form->slug;
        $this->formDescription = (string) ($form->description ?? '');
        $this->formStatus = (string) ($form->status ?: Form::STATUS_DRAFT);
        $this->currentVersionNumber = $form->publishedVersion?->version_number;

        $this->sections = [];
        foreach ($form->sections as $sIdx => $sec) {
            $fields = [];
            foreach ($sec->fields as $field) {
                $fields[] = $this->serializeFieldModel($field);
            }

            $this->sections[] = [
                'id' => (int) $sec->id,
                'temp_key' => 'sec_'.$sec->id,
                'title' => (string) $sec->title,
                'description' => (string) ($sec->description ?? ''),
                'ordering' => (int) ($sec->ordering ?: ($sIdx + 1)),
                'is_repeatable' => (bool) $sec->is_repeatable,
                'custom_conditions' => is_array($sec->custom_conditions) ? $sec->custom_conditions : [],
                'fields' => $fields,
            ];
        }

        if ($this->sections === []) {
            $this->addSection('Bagian Utama');
        } elseif ($this->selectedTargetPath === null) {
            $this->selectedTargetPath = ! empty($this->sections[0]['fields'])
                ? '0.fields.0'
                : 'section:0';
        }

        $this->syncValidationEditorFromSelected();
    }

    public function addSection(string $title = 'Bagian Baru'): void
    {
        $this->authorizeManage();

        $nextOrder = count($this->sections) + 1;
        $this->sections[] = [
            'id' => null,
            'temp_key' => 'sec_'.Str::random(8),
            'title' => $title,
            'description' => '',
            'ordering' => $nextOrder,
            'is_repeatable' => false,
            'custom_conditions' => [],
            'fields' => [],
        ];

        $this->selectedTargetPath = 'section:'.(count($this->sections) - 1);
    }

    public function removeSection(int $sectionIndex): void
    {
        $this->authorizeManage();

        if (! isset($this->sections[$sectionIndex])) {
            return;
        }

        unset($this->sections[$sectionIndex]);
        $this->sections = array_values($this->sections);
        $this->reindexOrdering();

        $this->selectedTargetPath = $this->sections !== [] ? 'section:0' : null;
        $this->syncValidationEditorFromSelected();
    }

    public function moveSection(int $sectionIndex, int $direction): void
    {
        $this->authorizeManage();

        $targetIndex = $sectionIndex + $direction;
        if (! isset($this->sections[$sectionIndex], $this->sections[$targetIndex])) {
            return;
        }

        $tmp = $this->sections[$sectionIndex];
        $this->sections[$sectionIndex] = $this->sections[$targetIndex];
        $this->sections[$targetIndex] = $tmp;
        $this->reindexOrdering();

        $this->selectedTargetPath = 'section:'.$targetIndex;
    }

    /**
     * Reorder sections via drag-and-drop temp_keys.
     *
     * @param  array<int, string>  $orderedKeys
     */
    public function reorderSections(array $orderedKeys): void
    {
        $this->authorizeManage();

        $byKey = [];
        foreach ($this->sections as $section) {
            $key = (string) ($section['temp_key'] ?? '');
            if ($key !== '') {
                $byKey[$key] = $section;
            }
        }

        $reordered = [];
        foreach ($orderedKeys as $key) {
            $k = (string) $key;
            if (isset($byKey[$k])) {
                $reordered[] = $byKey[$k];
                unset($byKey[$k]);
            }
        }

        foreach ($byKey as $remaining) {
            $reordered[] = $remaining;
        }

        $this->sections = $reordered;
        $this->reindexOrdering();
    }

    public function addField(int $sectionIndex, string $inputType = 'text'): void
    {
        $this->authorizeManage();

        if (! isset($this->sections[$sectionIndex])) {
            return;
        }

        $catalog = app(CustomFieldTypeRegistry::class);
        $typeObj = $catalog->get($inputType);
        $baseLabel = $typeObj ? $typeObj->label() : Str::headline($inputType);

        $fields = $this->sections[$sectionIndex]['fields'] ?? [];
        $nextIdx = count($fields) + 1;
        $keyBase = Str::snake($baseLabel) ?: 'field';
        $fieldKey = $this->ensureUniqueFieldKey("{$keyBase}_{$nextIdx}");

        $newField = [
            'id' => null,
            'field_uuid' => (string) Str::uuid(),
            'field_key' => $fieldKey,
            'field_type' => $this->inferStorageType($inputType),
            'input_name' => "{$baseLabel} {$nextIdx}",
            'input_type' => $inputType,
            'input_desc' => '',
            'placeholder' => '',
            'rules' => CoreFieldCatalog::isLayoutType($inputType) ? null : 'nullable',
            'is_repeatable' => $inputType === 'repeater',
            'min_rows' => null,
            'max_rows' => null,
            'is_searchable' => false,
            'is_sensitive' => false,
            'options' => in_array($inputType, ['select', 'multi_select', 'radio', 'checkbox'], true)
                ? [
                    ['label' => 'Opsi 1', 'value' => 'opsi_1'],
                    ['label' => 'Opsi 2', 'value' => 'opsi_2'],
                ]
                : [],
            'layout_config' => ['width_percentage' => 100],
            'custom_conditions' => [],
            'action_buttons' => [],
            'depends_on' => '',
            'ordering' => $nextIdx,
            'children' => [],
        ];

        $this->sections[$sectionIndex]['fields'][] = $newField;
        $newFieldIndex = count($this->sections[$sectionIndex]['fields']) - 1;
        $this->selectTarget("{$sectionIndex}.fields.{$newFieldIndex}");
    }

    public function addChildField(string $parentPath, string $inputType = 'text'): void
    {
        $this->authorizeManage();

        $target = data_get($this->sections, $parentPath);
        if (! is_array($target)) {
            return;
        }

        $children = is_array($target['children'] ?? null) ? $target['children'] : [];
        $nextIdx = count($children) + 1;
        $catalog = app(CustomFieldTypeRegistry::class);
        $typeObj = $catalog->get($inputType);
        $baseLabel = $typeObj ? $typeObj->label() : Str::headline($inputType);
        $fieldKey = $this->ensureUniqueFieldKey('sub_'.(Str::snake($baseLabel) ?: 'field')."_{$nextIdx}");

        $children[] = [
            'id' => null,
            'field_uuid' => (string) Str::uuid(),
            'field_key' => $fieldKey,
            'field_type' => $this->inferStorageType($inputType),
            'input_name' => "{$baseLabel} {$nextIdx}",
            'input_type' => $inputType,
            'input_desc' => '',
            'placeholder' => '',
            'rules' => 'nullable',
            'is_repeatable' => $inputType === 'repeater',
            'min_rows' => null,
            'max_rows' => null,
            'is_searchable' => false,
            'is_sensitive' => false,
            'options' => in_array($inputType, ['select', 'multi_select', 'radio', 'checkbox'], true)
                ? [
                    ['label' => 'Opsi 1', 'value' => 'opsi_1'],
                    ['label' => 'Opsi 2', 'value' => 'opsi_2'],
                ]
                : [],
            'layout_config' => ['width_percentage' => 50],
            'custom_conditions' => [],
            'action_buttons' => [],
            'depends_on' => '',
            'ordering' => $nextIdx,
            'children' => [],
        ];

        data_set($this->sections, "{$parentPath}.is_repeatable", true);
        data_set($this->sections, "{$parentPath}.children", $children);

        $childIdx = count($children) - 1;
        $this->selectTarget("{$parentPath}.children.{$childIdx}");
    }

    public function removeFieldByPath(string $fieldPath): void
    {
        $this->authorizeManage();

        $parts = explode('.', $fieldPath);
        $indexToRemove = array_pop($parts);
        $parentPath = implode('.', $parts);

        $list = data_get($this->sections, $parentPath);
        if (! is_array($list) || ! isset($list[$indexToRemove])) {
            return;
        }

        unset($list[$indexToRemove]);
        data_set($this->sections, $parentPath, array_values($list));
        $this->reindexOrdering();

        if ($this->selectedTargetPath === $fieldPath) {
            $sectionIdx = (int) ($parts[0] ?? 0);
            $this->selectedTargetPath = isset($this->sections[$sectionIdx]) ? "section:{$sectionIdx}" : null;
            $this->syncValidationEditorFromSelected();
        }
    }

    public function moveField(int $sectionIndex, int $fieldIndex, int $direction): void
    {
        $this->authorizeManage();

        $targetIndex = $fieldIndex + $direction;
        if (! isset($this->sections[$sectionIndex]['fields'][$fieldIndex], $this->sections[$sectionIndex]['fields'][$targetIndex])) {
            return;
        }

        $tmp = $this->sections[$sectionIndex]['fields'][$fieldIndex];
        $this->sections[$sectionIndex]['fields'][$fieldIndex] = $this->sections[$sectionIndex]['fields'][$targetIndex];
        $this->sections[$sectionIndex]['fields'][$targetIndex] = $tmp;
        $this->reindexOrdering();

        $this->selectTarget("{$sectionIndex}.fields.{$targetIndex}");
    }

    /**
     * Reorder root fields within a section by `field_uuid` via drag-and-drop.
     *
     * @param  array<int, string>  $orderedUuids
     */
    public function reorderFields(int $sectionIndex, array $orderedUuids): void
    {
        $this->authorizeManage();

        if (! isset($this->sections[$sectionIndex]['fields'])) {
            return;
        }

        $byUuid = [];
        foreach ($this->sections[$sectionIndex]['fields'] as $field) {
            $uuid = (string) ($field['field_uuid'] ?? '');
            if ($uuid !== '') {
                $byUuid[$uuid] = $field;
            }
        }

        $reordered = [];
        foreach ($orderedUuids as $uuid) {
            $u = (string) $uuid;
            if (isset($byUuid[$u])) {
                $reordered[] = $byUuid[$u];
                unset($byUuid[$u]);
            }
        }

        foreach ($byUuid as $remaining) {
            $reordered[] = $remaining;
        }

        $this->sections[$sectionIndex]['fields'] = $reordered;
        $this->reindexOrdering();
    }

    public function selectTarget(string $path): void
    {
        $this->selectedTargetPath = $path;
        $this->syncValidationEditorFromSelected();
    }

    public function updatedSelectedTargetPath(): void
    {
        $this->syncValidationEditorFromSelected();
    }

    public function updated(string $propertyName): void
    {
        if (str_starts_with($propertyName, 'validationEditor.')) {
            $this->applyValidationEditorToSelectedField();

            return;
        }

        if ($this->selectedTargetPath !== null
            && ! str_starts_with($this->selectedTargetPath, 'section:')
            && $propertyName === "sections.{$this->selectedTargetPath}.rules") {
            $this->syncValidationEditorFromSelected();
        }
    }

    public function applyValidationConfigToField(string $fieldPath, array $config): void
    {
        $this->authorizeManage();

        $this->selectedTargetPath = $fieldPath;
        $this->validationEditor = array_merge($this->defaultValidationEditor(), $config);
        $this->applyValidationEditorToSelectedField();
    }

    public function addFieldOption(string $fieldPath): void
    {
        $this->authorizeManage();

        $options = data_get($this->sections, "{$fieldPath}.options", []);
        if (! is_array($options)) {
            $options = [];
        }

        $next = count($options) + 1;
        $options[] = ['label' => "Opsi {$next}", 'value' => "opsi_{$next}"];
        data_set($this->sections, "{$fieldPath}.options", $options);
    }

    public function removeFieldOption(string $fieldPath, int $optIndex): void
    {
        $this->authorizeManage();

        $options = data_get($this->sections, "{$fieldPath}.options", []);
        if (! is_array($options) || ! isset($options[$optIndex])) {
            return;
        }

        unset($options[$optIndex]);
        data_set($this->sections, "{$fieldPath}.options", array_values($options));
    }

    public function addConditionGroup(string $targetPath, string $action = 'show', string $logicOperator = 'AND'): void
    {
        $this->authorizeManage();

        $condPath = $this->resolveConditionsDataPath($targetPath);
        if ($condPath === null) {
            return;
        }

        $groups = data_get($this->sections, $condPath, []);
        if (! is_array($groups)) {
            $groups = [];
        }

        $firstFieldKey = $this->allFieldKeys()[0]['value'] ?? '';

        $groups[] = [
            'action' => $action,
            'logic_operator' => strtoupper($logicOperator) === 'OR' ? 'OR' : 'AND',
            'rules' => [
                [
                    'target_field' => $firstFieldKey,
                    'operator' => '=',
                    'value' => '',
                ],
            ],
        ];

        data_set($this->sections, $condPath, $groups);
    }

    public function removeConditionGroup(string $targetPath, int $groupIndex): void
    {
        $this->authorizeManage();

        $condPath = $this->resolveConditionsDataPath($targetPath);
        if ($condPath === null) {
            return;
        }

        $groups = data_get($this->sections, $condPath, []);
        if (! is_array($groups) || ! isset($groups[$groupIndex])) {
            return;
        }

        unset($groups[$groupIndex]);
        data_set($this->sections, $condPath, array_values($groups));
    }

    public function addConditionRule(string $targetPath, int $groupIndex): void
    {
        $this->authorizeManage();

        $condPath = $this->resolveConditionsDataPath($targetPath);
        if ($condPath === null) {
            return;
        }

        $rules = data_get($this->sections, "{$condPath}.{$groupIndex}.rules", []);
        if (! is_array($rules)) {
            $rules = [];
        }

        $firstFieldKey = $this->allFieldKeys()[0]['value'] ?? '';
        $rules[] = [
            'target_field' => $firstFieldKey,
            'operator' => '=',
            'value' => '',
        ];

        data_set($this->sections, "{$condPath}.{$groupIndex}.rules", $rules);
    }

    public function removeConditionRule(string $targetPath, int $groupIndex, int $ruleIndex): void
    {
        $this->authorizeManage();

        $condPath = $this->resolveConditionsDataPath($targetPath);
        if ($condPath === null) {
            return;
        }

        $rules = data_get($this->sections, "{$condPath}.{$groupIndex}.rules", []);
        if (! is_array($rules) || ! isset($rules[$ruleIndex])) {
            return;
        }

        unset($rules[$ruleIndex]);
        data_set($this->sections, "{$condPath}.{$groupIndex}.rules", array_values($rules));
    }

    public function saveDraftSchema(FormSchemaService $schemaService): void
    {
        $this->authorizeManage();

        $this->validate([
            'formName' => ['required', 'string', 'min:3', 'max:200'],
            'formDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $form = Form::query()->findOrFail($this->formId);
        $form->forceFill([
            'name' => trim($this->formName),
            'description' => trim($this->formDescription) !== '' ? trim($this->formDescription) : null,
            'updated_by' => auth()->id(),
        ])->save();

        $this->reindexOrdering();
        $schemaService->upsertStructure($form, $this->sections, auth()->id());
        $this->loadFormFromDatabase();

        $this->dispatch('toastMagic', status: 'success', title: 'Draft Skema Disimpan', message: 'Struktur formulir disimpan secara non-destruktif.');
    }

    public function publishNewVersion(FormSchemaService $schemaService): void
    {
        $this->authorizePublish();

        $this->validate([
            'formName' => ['required', 'string', 'min:3', 'max:200'],
            'formDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $form = Form::query()->findOrFail($this->formId);
        $form->forceFill([
            'name' => trim($this->formName),
            'description' => trim($this->formDescription) !== '' ? trim($this->formDescription) : null,
            'updated_by' => auth()->id(),
        ])->save();

        $this->reindexOrdering();
        $updatedForm = $schemaService->upsertStructure($form, $this->sections, auth()->id());
        $version = $schemaService->publishVersion($updatedForm, auth()->id());
        $this->loadFormFromDatabase();

        $this->dispatch('toastMagic', status: 'success', title: 'Versi Dipublikasikan', message: "Versi v{$version->version_number} berhasil dipublikasikan secara immutable.");
    }

    public function inspectVersion(int $versionId): void
    {
        $this->authorizeView();

        $version = FormVersion::query()
            ->where('form_id', $this->formId)
            ->findOrFail($versionId);

        $this->inspectingVersionNumber = (int) $version->version_number;
        $this->inspectingVersionSnapshot = is_array($version->schema_snapshot) ? $version->schema_snapshot : [];
        $this->dispatch('open-version-snapshot-modal');
    }

    #[Computed]
    public function availableFieldTypes(): array
    {
        $registry = app(CustomFieldTypeRegistry::class);
        $all = $registry->all();
        $list = [];

        foreach ($all as $type => $handler) {
            $list[] = [
                'type' => (string) $type,
                'label' => $handler->label(),
                'is_layout' => CoreFieldCatalog::isLayoutType((string) $type),
            ];
        }

        return $list;
    }

    #[Computed]
    public function allFieldKeys(): array
    {
        $keys = [];
        $collect = function (array $fields) use (&$collect, &$keys): void {
            foreach ($fields as $field) {
                $key = (string) ($field['field_key'] ?? '');
                if ($key !== '' && ! CoreFieldCatalog::isLayoutType((string) ($field['input_type'] ?? 'text'))) {
                    $keys[] = [
                        'value' => $key,
                        'label' => ($field['input_name'] ?: $key)." ({$key})",
                    ];
                }
                if (! empty($field['children']) && is_array($field['children'])) {
                    $collect($field['children']);
                }
            }
        };

        foreach ($this->sections as $section) {
            $collect($section['fields'] ?? []);
        }

        return $keys;
    }

    #[Computed]
    public function versions()
    {
        return FormVersion::query()
            ->with('publisher:id,name')
            ->where('form_id', $this->formId)
            ->orderByDesc('version_number')
            ->get();
    }

    public function shouldDisplaySection(string $sectionTitle): bool
    {
        foreach ($this->sections as $sec) {
            if (($sec['title'] ?? '') === $sectionTitle || Str::snake((string) ($sec['title'] ?? '')) === Str::snake($sectionTitle)) {
                $conditions = $sec['custom_conditions'] ?? null;
                if (empty($conditions)) {
                    return true;
                }

                $state = app(ConditionalLogicEvaluator::class)->evaluate(
                    $conditions,
                    $this->formdata,
                    Str::snake((string) ($sec['title'] ?? ''))
                );

                return $state['visible'];
            }
        }

        return true;
    }

    public function shouldDisplayField(mixed $fieldName, ?string $modelPath = null): bool
    {
        $key = is_object($fieldName)
            ? ($fieldName->field_key ?? $fieldName->name ?? '')
            : (is_array($fieldName) ? ($fieldName['field_key'] ?? $fieldName['name'] ?? '') : (string) $fieldName);

        $field = $this->findFieldConfigByKey((string) $key);
        if ($field === null || empty($field['custom_conditions'])) {
            return true;
        }

        $state = app(ConditionalLogicEvaluator::class)->evaluate($field['custom_conditions'], $this->formdata);

        return $state['visible'];
    }

    public function isFieldRequired(string $fieldName): bool
    {
        $field = $this->findFieldConfigByKey($fieldName);
        if ($field === null) {
            return false;
        }

        $parsed = DynamicFormRuleParser::parse($field['rules'] ?? null);
        if ($parsed['is_required']) {
            return true;
        }

        if (! empty($field['custom_conditions'])) {
            $state = app(ConditionalLogicEvaluator::class)->evaluate($field['custom_conditions'], $this->formdata);

            return $state['required'];
        }

        return false;
    }

    public function getPreviewData(): array
    {
        $fields = [];
        $details = [];

        foreach ($this->sections as $section) {
            $title = trim((string) ($section['title'] ?? '')) ?: 'Bagian';
            $sectionKey = Str::snake($title);
            $isRepeatable = (bool) ($section['is_repeatable'] ?? false);

            $sectionFields = [];
            foreach ($section['fields'] ?? [] as $field) {
                $key = (string) ($field['field_key'] ?? '');
                if ($key === '') {
                    continue;
                }

                $sectionFields[$key] = $field['rules'] ?? 'nullable';
                $details[$key] = $this->mapFieldToPreviewDetail($field, $sectionKey, $details);
            }

            $fields[$title] = [
                'description' => $section['description'] ?? '',
                'repeatable' => $isRepeatable,
                'custom_conditions' => $section['custom_conditions'] ?? [],
                'fields' => $sectionFields,
            ];
        }

        return [
            'fields' => $fields,
            'details' => $details,
            'data' => $this->formdata,
        ];
    }

    public function render()
    {
        $user = auth()->user();
        $canManage = $user ? Gate::forUser($user)->allows('forms.manage') : false;
        $canPublish = $user ? Gate::forUser($user)->any(['forms.publish', 'forms.manage']) : false;

        return view('livewire.extensions.dynamic-forms.form-builder', [
            'canManage' => $canManage,
            'canPublish' => $canPublish,
            'previewData' => $this->activeTab === 'preview' ? $this->getPreviewData() : null,
        ])->layout('layouts.base')->layoutData(['title' => "Builder: {$this->formName}"]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeFieldModel(mixed $field): array
    {
        $children = [];
        if ($field->relationLoaded('childrenRecursive') && $field->childrenRecursive->isNotEmpty()) {
            foreach ($field->childrenRecursive as $child) {
                $children[] = $this->serializeFieldModel($child);
            }
        }

        $options = is_array($field->options) ? $field->options : [];

        return [
            'id' => (int) $field->id,
            'field_uuid' => (string) ($field->field_uuid ?: Str::uuid()),
            'field_key' => (string) $field->field_key,
            'field_type' => (string) ($field->field_type ?: 'string'),
            'input_name' => (string) $field->input_name,
            'input_type' => (string) ($field->input_type ?: 'text'),
            'input_desc' => (string) ($field->input_desc ?? ''),
            'placeholder' => (string) ($field->placeholder ?? ''),
            'rules' => $field->rules,
            'is_repeatable' => (bool) $field->is_repeatable,
            'min_rows' => $field->min_rows,
            'max_rows' => $field->max_rows,
            'is_searchable' => (bool) $field->is_searchable,
            'is_sensitive' => (bool) $field->is_sensitive,
            'options' => $options,
            'layout_config' => is_array($field->layout_config) ? $field->layout_config : ['width_percentage' => 100],
            'custom_conditions' => is_array($field->custom_conditions) ? $field->custom_conditions : [],
            'action_buttons' => is_array($field->action_buttons) ? $field->action_buttons : [],
            'depends_on' => (string) ($field->depends_on ?? ''),
            'ordering' => (int) $field->ordering,
            'children' => $children,
        ];
    }

    private function reindexOrdering(): void
    {
        foreach ($this->sections as $sIdx => &$section) {
            $section['ordering'] = $sIdx + 1;
            $this->reindexFields($section['fields']);
        }
        unset($section);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     */
    private function reindexFields(array &$fields): void
    {
        foreach ($fields as $fIdx => &$field) {
            $field['ordering'] = $fIdx + 1;
            if (! empty($field['children']) && is_array($field['children'])) {
                $this->reindexFields($field['children']);
            }
        }
        unset($field);
    }

    private function ensureUniqueFieldKey(string $base): string
    {
        $existing = collect($this->allFieldKeys())->pluck('value')->all();
        $candidate = $base;
        $counter = 2;
        while (in_array($candidate, $existing, true)) {
            $candidate = "{$base}_{$counter}";
            $counter++;
        }

        return $candidate;
    }

    private function inferStorageType(string $inputType): string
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

    private function resolveConditionsDataPath(string $targetPath): ?string
    {
        if (str_starts_with($targetPath, 'section:')) {
            $idx = substr($targetPath, 8);

            return isset($this->sections[$idx]) ? "{$idx}.custom_conditions" : null;
        }

        return data_get($this->sections, $targetPath) !== null ? "{$targetPath}.custom_conditions" : null;
    }

    /**
     * @return array<string, mixed>
     */
    private function defaultValidationEditor(): array
    {
        return [
            'required' => false,
            'numeric' => false,
            'integer' => false,
            'decimal' => false,
            'decimal_precision' => '0,2',
            'email' => false,
            'url' => false,
            'min' => '',
            'max' => '',
            'digits' => '',
            'regex' => '',
            'date_before' => '',
            'date_after' => '',
            'mimes' => '',
            'max_size' => '',
            'in_options' => '',
            'unique_in_form' => false,
        ];
    }

    private function syncValidationEditorFromSelected(): void
    {
        if ($this->selectedTargetPath === null || str_starts_with($this->selectedTargetPath, 'section:')) {
            $this->validationEditor = $this->defaultValidationEditor();

            return;
        }

        $field = data_get($this->sections, $this->selectedTargetPath);
        if (! is_array($field)) {
            $this->validationEditor = $this->defaultValidationEditor();

            return;
        }

        $parsed = DynamicFormRuleParser::parse($field['rules'] ?? null);

        $this->validationEditor = [
            'required' => (bool) $parsed['is_required'],
            'numeric' => (bool) ($parsed['is_numeric'] && ! $parsed['is_integer'] && ! $parsed['is_decimal']),
            'integer' => (bool) $parsed['is_integer'],
            'decimal' => (bool) $parsed['is_decimal'],
            'decimal_precision' => (string) ($parsed['decimal'] ?: '0,2'),
            'email' => (bool) $parsed['is_email'],
            'url' => (bool) $parsed['is_url'],
            'min' => $parsed['min'] !== null ? (string) $parsed['min'] : '',
            'max' => $parsed['max'] !== null ? (string) $parsed['max'] : '',
            'digits' => $parsed['digits'] !== null ? (string) $parsed['digits'] : '',
            'regex' => (string) ($parsed['regex'] ?? ''),
            'date_before' => (string) ($parsed['date_before'] ?? ''),
            'date_after' => (string) ($parsed['date_after'] ?? ''),
            'mimes' => implode(',', (array) $parsed['mimes']),
            'max_size' => $parsed['max_size'] !== null ? (string) $parsed['max_size'] : '',
            'in_options' => implode(',', (array) $parsed['in_options']),
            'unique_in_form' => (bool) $parsed['is_unique_in_form'],
        ];
    }

    private function applyValidationEditorToSelectedField(): void
    {
        if ($this->selectedTargetPath === null || str_starts_with($this->selectedTargetPath, 'section:')) {
            return;
        }

        $field = data_get($this->sections, $this->selectedTargetPath);
        if (! is_array($field)) {
            return;
        }

        $managedNames = [
            'required',
            'nullable',
            'numeric',
            'integer',
            'decimal',
            'email',
            'url',
            'min',
            'max',
            'digits',
            'regex',
            'date_before',
            'before',
            'date_after',
            'after',
            'mimes',
            'max_size',
            'in',
            'unique_in_form',
        ];

        $preservedTokens = [];
        foreach (DynamicFormRuleParser::tokenize($field['rules'] ?? null) as $existingToken) {
            $baseName = strtolower(trim(explode(':', $existingToken, 2)[0]));
            if ($baseName !== '' && ! in_array($baseName, $managedNames, true)) {
                $preservedTokens[] = $existingToken;
            }
        }

        $tokens = [];
        $ed = $this->validationEditor;

        $tokens[] = ! empty($ed['required']) ? 'required' : 'nullable';

        if (! empty($ed['integer'])) {
            $tokens[] = 'integer';
        } elseif (! empty($ed['decimal'])) {
            $precision = trim((string) ($ed['decimal_precision'] ?? '0,2')) ?: '0,2';
            $tokens[] = "decimal:{$precision}";
            data_set($this->sections, "{$this->selectedTargetPath}.field_type", 'decimal');
        } elseif (! empty($ed['numeric'])) {
            $tokens[] = 'numeric';
        }

        if (! empty($ed['email'])) {
            $tokens[] = 'email';
        }
        if (! empty($ed['url'])) {
            $tokens[] = 'url';
        }
        if (trim((string) ($ed['min'] ?? '')) !== '') {
            $tokens[] = 'min:'.trim((string) $ed['min']);
        }
        if (trim((string) ($ed['max'] ?? '')) !== '') {
            $tokens[] = 'max:'.trim((string) $ed['max']);
        }
        if (trim((string) ($ed['digits'] ?? '')) !== '') {
            $tokens[] = 'digits:'.(int) $ed['digits'];
        }
        if (trim((string) ($ed['regex'] ?? '')) !== '') {
            $tokens[] = 'regex:'.trim((string) $ed['regex']);
        }
        if (trim((string) ($ed['date_before'] ?? '')) !== '') {
            $tokens[] = 'date_before:'.trim((string) $ed['date_before']);
        }
        if (trim((string) ($ed['date_after'] ?? '')) !== '') {
            $tokens[] = 'date_after:'.trim((string) $ed['date_after']);
        }
        if (trim((string) ($ed['mimes'] ?? '')) !== '') {
            $mimes = array_values(array_filter(array_map('trim', explode(',', (string) $ed['mimes']))));
            if ($mimes !== []) {
                $tokens[] = 'mimes:'.implode(',', $mimes);
            }
        }
        if (trim((string) ($ed['max_size'] ?? '')) !== '') {
            $tokens[] = 'max_size:'.(int) $ed['max_size'];
        }
        if (trim((string) ($ed['in_options'] ?? '')) !== '') {
            $opts = array_values(array_filter(array_map('trim', explode(',', (string) $ed['in_options']))));
            if ($opts !== []) {
                $tokens[] = 'in:'.implode(',', $opts);
            }
        }
        if (! empty($ed['unique_in_form'])) {
            $tokens[] = 'unique_in_form';
        }

        $mergedTokens = array_values(array_unique(array_merge($tokens, $preservedTokens)));

        data_set($this->sections, "{$this->selectedTargetPath}.rules", implode('|', $mergedTokens));
    }

    private function initializePreviewData(): void
    {
        foreach ($this->sections as $sec) {
            $sectionKey = Str::snake((string) ($sec['title'] ?? 'bagian'));
            $isRepeatable = (bool) ($sec['is_repeatable'] ?? false);

            if ($isRepeatable && ! isset($this->formdata[$sectionKey])) {
                $this->formdata[$sectionKey] = [[]];
            } elseif (! $isRepeatable && ! isset($this->formdata[$sectionKey])) {
                $this->formdata[$sectionKey] = [];
            }
        }
    }

    /**
     * @param  array<string, mixed>  $field
     * @param  array<string, mixed>  $details
     * @return array<string, mixed>
     */
    private function mapFieldToPreviewDetail(array $field, string $sectionKey, array &$details): array
    {
        $childrenMapped = [];
        foreach ((array) ($field['children'] ?? []) as $child) {
            $cKey = (string) ($child['field_key'] ?? '');
            if ($cKey === '') {
                continue;
            }
            $childDetail = $this->mapFieldToPreviewDetail($child, $sectionKey, $details);
            $childrenMapped[$cKey] = $childDetail;
            $details[$cKey] = $childDetail;
        }

        $pct = (int) ($field['layout_config']['width_percentage'] ?? 100);
        $colClass = match (true) {
            $pct <= 25 => 'col-md-3 mb-3',
            $pct <= 34 => 'col-md-4 mb-3',
            $pct <= 50 => 'col-md-6 mb-3',
            $pct <= 75 => 'col-md-9 mb-3',
            default => 'col-md-12 mb-3',
        };

        return [
            'field_key' => (string) ($field['field_key'] ?? ''),
            'name' => (string) ($field['field_key'] ?? ''),
            'label' => (string) ($field['input_name'] ?? ''),
            'desc' => (string) ($field['input_desc'] ?? ''),
            'placeholder' => (string) ($field['placeholder'] ?? ''),
            'type' => (string) ($field['input_type'] ?? 'text'),
            'field_type' => (string) ($field['field_type'] ?? 'string'),
            'data_select' => is_array($field['options'] ?? null) ? $field['options'] : [],
            'class' => $colClass,
            'repeatable' => (bool) ($field['is_repeatable'] ?? false),
            'rules' => $field['rules'] ?? 'nullable',
            'custom_conditions' => $field['custom_conditions'] ?? [],
            'depends_on' => $field['depends_on'] ?? null,
            'min_rows' => $field['min_rows'] ?? null,
            'max_rows' => $field['max_rows'] ?? null,
            'section_key' => $sectionKey,
            'children' => $childrenMapped,
        ];
    }

    /**
     * @return array<string, mixed>|null
     */
    private function findFieldConfigByKey(string $fieldKey): ?array
    {
        $search = function (array $fields) use (&$search, $fieldKey): ?array {
            foreach ($fields as $f) {
                if (($f['field_key'] ?? '') === $fieldKey) {
                    return $f;
                }
                if (! empty($f['children']) && is_array($f['children'])) {
                    $found = $search($f['children']);
                    if ($found !== null) {
                        return $found;
                    }
                }
            }

            return null;
        };

        foreach ($this->sections as $section) {
            $found = $search($section['fields'] ?? []);
            if ($found !== null) {
                return $found;
            }
        }

        return null;
    }
}
