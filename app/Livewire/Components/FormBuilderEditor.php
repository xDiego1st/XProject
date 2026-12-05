<?php

declare(strict_types=1);

namespace App\Livewire\Components;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\ConditionalLogicEvaluator;
use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Platform\Contracts\CustomFieldTypeRegistry;
use App\Services\DinamisForm\DynamicFormRuleParser;
use App\Traits\DinamisForm\WithFormDinamisAutoFill;
use App\Traits\WithSweetAlert;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class FormBuilderEditor extends Component
{
    use WithFormDinamisAutoFill;
    use WithSweetAlert;

    #[Locked]
    public ?int $formId = null;

    #[Locked]
    public bool $canManage = false;

    #[Locked]
    public bool $canPublish = false;

    public bool $showVersions = true;

    public bool $showMetadata = true;

    public bool $showActionBar = true;

    public bool $compact = false;

    #[Locked]
    public string $context = 'studio';

    public string $saveButtonLabel = 'Simpan Draft Skema';

    public string $formName = '';

    public string $formSlug = '';

    public string $formDescription = '';

    public string $formStatus = Form::STATUS_DRAFT;

    public ?int $currentVersionNumber = null;

    public int $versionsCount = 0;

    public string $activeTab = 'builder';

    /**
     * Lazy-mounted section conditional logic panels keyed by section temp_key.
     *
     * @var array<string, bool>
     */
    public array $openSectionLogic = [];

    /**
     * Lazy-mounted field advanced settings panels keyed by field_uuid.
     *
     * @var array<string, bool>
     */
    public array $openAdvancedPanels = [];

    /**
     * @var array<int, array<string, mixed>>
     */
    public array $sections = [];

    /**
     * Active inspector target: 'section:0', '0.fields.1', or '0.fields.1.children.0'.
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
     * Quick bulk options input (comma or newline separated) for select/radio/checkbox fields.
     */
    public string $bulkOptionsInput = '';

    /**
     * Per-field inline bulk options inputs keyed by md5($fieldPath).
     *
     * @var array<string, string>
     */
    public array $bulkOptionsMap = [];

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

    #[Locked]
    public ?int $inspectingVersionNumber = null;

    public function mount(
        ?int $formId = null,
        bool $canManage = false,
        bool $canPublish = false,
        bool $showVersions = true,
        bool $showMetadata = true,
        bool $showActionBar = true,
        bool $compact = false,
        string $context = 'studio',
        string $initialName = '',
        string $initialDescription = '',
        string $saveButtonLabel = 'Simpan Draft Skema',
    ): void {
        $this->formId = $formId;
        $this->context = $context;
        $this->authorizeView();
        $this->canManage = $canManage && $this->userCanManageContext($context);
        $this->canPublish = $canPublish && $this->userCanPublishContext($context);
        $this->showVersions = $showVersions;
        $this->showMetadata = $showMetadata;
        $this->showActionBar = $showActionBar;
        $this->compact = $compact;
        $this->saveButtonLabel = $saveButtonLabel;

        if ($this->formId !== null) {
            $this->loadFormFromDatabase();
        } else {
            $this->formName = trim($initialName) !== '' ? trim($initialName) : 'Formulir Baru';
            $this->formSlug = Str::slug($this->formName);
            $this->formDescription = trim($initialDescription);
            $this->formStatus = Form::STATUS_DRAFT;
            $this->currentVersionNumber = null;
            $this->sections = [];
            $this->addSectionInternal('Informasi Utama');
        }
    }

    public function setTab(string $tab): void
    {
        $allowed = $this->showVersions ? ['builder', 'preview', 'versions'] : ['builder', 'preview'];
        $this->activeTab = in_array($tab, $allowed, true) ? $tab : 'builder';

        if ($this->activeTab === 'preview') {
            $this->reconcileDeferredFieldChanges();
            $this->initializePreviewData();
            $this->dispatch('select2:sync-values');
        }
    }

    public function toggleSectionLogic(string $secKey): void
    {
        if (! empty($this->openSectionLogic[$secKey])) {
            unset($this->openSectionLogic[$secKey]);
        } else {
            $this->openSectionLogic[$secKey] = true;
        }
    }

    public function toggleAdvancedPanel(string $nodeId): void
    {
        if (! empty($this->openAdvancedPanels[$nodeId])) {
            unset($this->openAdvancedPanels[$nodeId]);
        } else {
            $this->openAdvancedPanels[$nodeId] = true;
        }
    }

    public function loadFormFromDatabase(): void
    {
        $this->authorizeView();

        if ($this->formId === null) {
            return;
        }

        $form = Form::with([
            'publishedVersion:id,form_id,version_number',
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ])->withCount('versions')->findOrFail($this->formId);

        $this->formName = (string) $form->name;
        $this->formSlug = (string) $form->slug;
        $this->formDescription = (string) ($form->description ?? '');
        $this->formStatus = (string) ($form->status ?: Form::STATUS_DRAFT);
        $this->currentVersionNumber = $form->publishedVersion?->version_number;
        $this->versionsCount = (int) ($form->versions_count ?? 0);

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
            $this->addSectionInternal('Bagian Utama');
        } elseif ($this->selectedTargetPath === null || ! $this->targetPathExists($this->selectedTargetPath)) {
            $this->selectedTargetPath = ! empty($this->sections[0]['fields'])
                ? '0.fields.0'
                : 'section:0';
        }

        $this->syncValidationEditorFromSelected();
    }

    public function addSection(string $title = 'Bagian Baru'): void
    {
        $this->authorizeManage();
        $this->addSectionInternal($title);
    }

    public function duplicateSection(int $sectionIndex): void
    {
        $this->authorizeManage();

        if (! isset($this->sections[$sectionIndex])) {
            return;
        }

        $original = $this->sections[$sectionIndex];
        $clone = [
            'id' => null,
            'temp_key' => 'sec_'.Str::random(8),
            'title' => trim((string) ($original['title'] ?? 'Bagian')).' (Salinan)',
            'description' => (string) ($original['description'] ?? ''),
            'ordering' => count($this->sections) + 1,
            'is_repeatable' => (bool) ($original['is_repeatable'] ?? false),
            'custom_conditions' => is_array($original['custom_conditions'] ?? null) ? $original['custom_conditions'] : [],
            'fields' => $this->cloneFieldsPayload($original['fields'] ?? []),
        ];

        array_splice($this->sections, $sectionIndex + 1, 0, [$clone]);
        $this->reindexOrdering();
        $this->selectedTargetPath = 'section:'.($sectionIndex + 1);
        $this->syncValidationEditorFromSelected();

        $this->alertMessage('success', 'Bagian Diduplikasi', 'Bagian beserta seluruh kolom di dalamnya berhasil disalin.');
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
        $this->alertMessage('info', 'Bagian Dihapus', 'Bagian telah dihapus dari kanvas. Klik Simpan untuk menerapkan perubahan.');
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
            if ($this->sections === []) {
                $this->addSectionInternal('Bagian Utama');
                $sectionIndex = 0;
            } else {
                return;
            }
        }

        $normalizedType = $this->normalizeInputType($inputType);
        $fields = $this->sections[$sectionIndex]['fields'] ?? [];
        $nextIdx = count($fields) + 1;

        $this->sections[$sectionIndex]['fields'][] = $this->createNewFieldArray($normalizedType, $nextIdx, false);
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

        $normalizedType = $this->normalizeInputType($inputType);
        $children = is_array($target['children'] ?? null) ? $target['children'] : [];
        $nextIdx = count($children) + 1;

        $children[] = $this->createNewFieldArray($normalizedType, $nextIdx, true);

        $parentType = (string) ($target['input_type'] ?? 'repeater');
        if (! in_array($parentType, ['repeater', 'json'], true)) {
            data_set($this->sections, "{$parentPath}.input_type", 'repeater');
            data_set($this->sections, "{$parentPath}.field_type", 'json');
        }
        data_set($this->sections, "{$parentPath}.is_repeatable", true);
        data_set($this->sections, "{$parentPath}.children", $children);

        $childIdx = count($children) - 1;
        $this->selectTarget("{$parentPath}.children.{$childIdx}");
    }

    public function duplicateFieldByPath(string $fieldPath): void
    {
        $this->authorizeManage();

        $parts = explode('.', $fieldPath);
        $indexToClone = (int) array_pop($parts);
        $parentPath = implode('.', $parts);

        $list = data_get($this->sections, $parentPath);
        if (! is_array($list) || ! isset($list[$indexToClone]) || ! is_array($list[$indexToClone])) {
            return;
        }

        $cloned = $this->cloneSingleField($list[$indexToClone]);
        array_splice($list, $indexToClone + 1, 0, [$cloned]);
        data_set($this->sections, $parentPath, array_values($list));
        $this->reindexOrdering();

        $this->selectTarget("{$parentPath}.".($indexToClone + 1));
        $this->alertMessage('success', 'Field Diduplikasi', 'Salinan kolom berhasil dibuat dengan UUID unik baru.');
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

        if ($this->selectedTargetPath === $fieldPath || str_starts_with((string) $this->selectedTargetPath, "{$fieldPath}.")) {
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
        $this->bulkOptionsInput = '';
        $this->syncValidationEditorFromSelected();
        $this->dispatch('select2:sync-values');
    }

    public function updatedSelectedTargetPath(): void
    {
        $this->bulkOptionsInput = '';
        $this->syncValidationEditorFromSelected();
        $this->dispatch('select2:sync-values');
    }

    public function updated(string $propertyName): void
    {
        if (
            str_starts_with($propertyName, 'validationEditor.')
            || str_starts_with($propertyName, 'sections.')
            || in_array($propertyName, ['formName', 'formSlug', 'formDescription'], true)
        ) {
            $this->authorizeManage();
        }

        if (str_starts_with($propertyName, 'validationEditor.')) {
            $this->applyValidationEditorToSelectedField();

            return;
        }

        if (! str_starts_with($propertyName, 'sections.')) {
            return;
        }

        $relative = substr($propertyName, 9);

        if (preg_match('/^(.+)\.validation\.[^.]+$/', $relative, $m) === 1) {
            $fieldPath = $m[1];
            $this->compileFieldValidationToRules($fieldPath);

            return;
        }

        if (str_ends_with($relative, '.rules')) {
            $fieldPath = substr($relative, 0, -6);
            $field = data_get($this->sections, $fieldPath);
            if (is_array($field)) {
                data_set($this->sections, "{$fieldPath}.validation", $this->parseValidationArray($field['rules'] ?? null));
                if ($this->selectedTargetPath === $fieldPath) {
                    $this->syncValidationEditorFromSelected();
                }
            }

            return;
        }

        if (str_ends_with($relative, '.input_type')) {
            $fieldPath = substr($relative, 0, -11);
            $newType = $this->normalizeInputType((string) data_get($this->sections, "{$fieldPath}.input_type", 'text'));
            data_set($this->sections, "{$fieldPath}.input_type", $newType);
            data_set($this->sections, "{$fieldPath}.field_type", $this->inferStorageType($newType));
            data_set($this->sections, "{$fieldPath}.is_repeatable", in_array($newType, ['repeater', 'json'], true));

            if ($this->isOptionsType($newType)) {
                $existingOpts = data_get($this->sections, "{$fieldPath}.options", []);
                if (empty($existingOpts)) {
                    data_set($this->sections, "{$fieldPath}.options", [
                        ['label' => 'Opsi 1', 'value' => 'opsi_1'],
                        ['label' => 'Opsi 2', 'value' => 'opsi_2'],
                    ]);
                }
            }

            if ($this->isFileUploadType($newType) && empty(data_get($this->sections, "{$fieldPath}.layout_config.max_files"))) {
                data_set($this->sections, "{$fieldPath}.layout_config.max_files", 1);
            }

            return;
        }

        if (str_ends_with($relative, '.layout_config.width_percentage')) {
            $fieldPath = substr($relative, 0, -31);
            $pct = (int) data_get($this->sections, "{$fieldPath}.layout_config.width_percentage", 100);
            data_set($this->sections, "{$fieldPath}.layout_config.class", $this->percentageToColClass($pct));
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

    public function importBulkOptions(string $fieldPath): void
    {
        $this->authorizeManage();

        $mapKey = md5($fieldPath);
        $raw = trim((string) ($this->bulkOptionsMap[$mapKey] ?? $this->bulkOptionsInput));
        if ($raw === '') {
            return;
        }

        $tokens = preg_split('/[\r\n,]+/', $raw) ?: [];
        $parsed = [];
        foreach ($tokens as $token) {
            $label = trim($token);
            if ($label === '') {
                continue;
            }
            $parsed[] = [
                'label' => $label,
                'value' => Str::snake($label) ?: strtolower($label),
            ];
        }

        if ($parsed === []) {
            return;
        }

        $existing = data_get($this->sections, "{$fieldPath}.options", []);
        if (! is_array($existing)) {
            $existing = [];
        }

        data_set($this->sections, "{$fieldPath}.options", array_values(array_merge($existing, $parsed)));
        $this->bulkOptionsInput = '';
        $this->bulkOptionsMap[$mapKey] = '';
        $this->alertMessage('success', 'Opsi Ditambahkan', count($parsed).' opsi pilihan berhasil ditambahkan.');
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

    #[On('form-builder-trigger-save')]
    public function saveDraftSchema(FormSchemaService $schemaService): void
    {
        $this->authorizeManage();

        $this->validate([
            'formName' => ['required', 'string', 'min:3', 'max:200'],
            'formDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $actorId = auth()->id();
        $form = $this->resolveOrCreateForm($actorId);

        $this->reconcileDeferredFieldChanges();
        $this->reindexOrdering();
        $payload = $this->prepareSectionsForPersistence($this->sections);
        $this->validateSectionFieldRules($payload);
        $schemaService->upsertStructure($form, $payload, $actorId);

        if ($form->statuses()->count() === 0) {
            StatusHelper::seedDefaultStatusesForForm((int) $form->id);
        }

        $this->formId = (int) $form->id;
        $this->loadFormFromDatabase();

        $this->alertMessage('success', 'Draft Skema Disimpan', 'Struktur formulir disimpan secara non-destruktif (UUID aman).');
        $this->dispatch('form-builder-saved', formId: (int) $form->id, formName: $this->formName, action: 'draft', versionNumber: $this->currentVersionNumber);
    }

    #[On('form-builder-trigger-publish')]
    public function publishNewVersion(FormSchemaService $schemaService): void
    {
        $this->authorizePublish();

        $this->validate([
            'formName' => ['required', 'string', 'min:3', 'max:200'],
            'formDescription' => ['nullable', 'string', 'max:2000'],
        ]);

        $actorId = auth()->id();
        $form = $this->resolveOrCreateForm($actorId);

        $this->reconcileDeferredFieldChanges();
        $this->reindexOrdering();
        $payload = $this->prepareSectionsForPersistence($this->sections);
        $this->validateSectionFieldRules($payload);
        $updatedForm = $schemaService->upsertStructure($form, $payload, $actorId);

        if ($updatedForm->statuses()->count() === 0) {
            StatusHelper::seedDefaultStatusesForForm((int) $updatedForm->id);
        }

        $version = $schemaService->publishVersion($updatedForm, $actorId);

        $this->formId = (int) $updatedForm->id;
        $this->loadFormFromDatabase();

        $this->alertMessage('success', 'Versi Dipublikasikan', "Versi v{$version->version_number} berhasil dipublikasikan secara immutable.");
        $this->dispatch('form-builder-saved', formId: (int) $updatedForm->id, formName: $this->formName, action: 'publish', versionNumber: (int) $version->version_number);
    }

    public function inspectVersion(int $versionId): void
    {
        $this->authorizeView();

        if ($this->formId === null) {
            return;
        }

        $version = FormVersion::query()
            ->where('form_id', $this->formId)
            ->findOrFail($versionId);

        $this->inspectingVersionNumber = (int) $version->version_number;
        $this->inspectingVersionSnapshot = is_array($version->schema_snapshot) ? $version->schema_snapshot : [];
        $this->dispatch('open-version-snapshot-modal');
    }

    /**
     * Live Preview repeater & repeatable section interactive controls.
     */
    public function addRepeaterRow(string $path): void
    {
        $cleanPath = str_replace('formdata.', '', $path);
        $rows = data_get($this->formdata, $cleanPath);
        if (! is_array($rows)) {
            $rows = [];
        }
        $rows[] = [];
        data_set($this->formdata, $cleanPath, array_values($rows));
        $this->dispatch('select2:sync-values');
    }

    public function removeRepeaterRow(string $path, int $index): void
    {
        $cleanPath = str_replace('formdata.', '', $path);
        $rows = data_get($this->formdata, $cleanPath, []);
        if (is_array($rows) && isset($rows[$index])) {
            unset($rows[$index]);
            data_set($this->formdata, $cleanPath, array_values($rows));
            $this->dispatch('select2:sync-values');
        }
    }

    public function copyRepeaterRow(string $path, int $index): void
    {
        $cleanPath = str_replace('formdata.', '', $path);
        $rows = data_get($this->formdata, $cleanPath, []);
        if (is_array($rows) && isset($rows[$index])) {
            $clone = $rows[$index];
            array_splice($rows, $index + 1, 0, [$clone]);
            data_set($this->formdata, $cleanPath, array_values($rows));
            $this->dispatch('select2:sync-values');
        }
    }

    public function addSectionRow(string $sectionSlug): void
    {
        $rows = data_get($this->formdata, $sectionSlug, []);
        if (! is_array($rows)) {
            $rows = [];
        }
        $rows[] = [];
        data_set($this->formdata, $sectionSlug, array_values($rows));
        $this->dispatch('select2:sync-values');
    }

    public function removeSectionRow(string $sectionSlug, int $index): void
    {
        $rows = data_get($this->formdata, $sectionSlug, []);
        if (is_array($rows) && isset($rows[$index])) {
            unset($rows[$index]);
            data_set($this->formdata, $sectionSlug, array_values($rows));
            $this->dispatch('select2:sync-values');
        }
    }

    #[Computed]
    public function availableFieldTypes(): array
    {
        $registry = app(CustomFieldTypeRegistry::class);
        $all = $registry->all();
        $list = [];

        foreach ($all as $type => $handler) {
            $typeStr = (string) $type;
            $meta = $this->fieldTypeUiMeta($typeStr);
            $list[] = [
                'type' => $typeStr,
                'label' => $handler->label(),
                'category' => $meta['category'],
                'icon' => $meta['icon'],
                'hint' => $meta['hint'],
                'is_layout' => CoreFieldCatalog::isLayoutType($typeStr),
            ];
        }

        return $list;
    }

    /**
     * @return array<string, array<int, array<string, mixed>>>
     */
    #[Computed]
    public function categorizedFieldTypes(): array
    {
        $order = [
            'Teks & Angka',
            'Pilihan & Opsi',
            'Tanggal & Waktu',
            'Media & Lokasi',
            'Struktur & Tata Letak',
            'Kustom Lainnya',
        ];

        $grouped = [];
        foreach ($order as $cat) {
            $grouped[$cat] = [];
        }

        foreach ($this->availableFieldTypes as $ft) {
            $cat = $ft['category'] ?? 'Kustom Lainnya';
            $grouped[$cat][] = $ft;
        }

        return array_filter($grouped, static fn (array $items): bool => $items !== []);
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
    #[Computed]
    public function fieldTypeSelectOptions(): array
    {
        return array_map(
            static fn (array $ft): array => [
                'value' => $ft['type'],
                'label' => $ft['label'].' ('.$ft['type'].')',
            ],
            $this->availableFieldTypes
        );
    }

    /**
     * @return array<int, array{value: string, label: string}>
     */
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

    /**
     * @return Collection<int, FormVersion>
     */
    #[Computed]
    public function versions(): Collection
    {
        if ($this->formId === null) {
            return collect();
        }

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

    /**
     * @return array<string, mixed>
     */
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
        $this->authorizeView();

        $totalFields = 0;
        $countFields = function (array $fields) use (&$countFields, &$totalFields): void {
            foreach ($fields as $f) {
                $totalFields++;
                if (! empty($f['children']) && is_array($f['children'])) {
                    $countFields($f['children']);
                }
            }
        };
        foreach ($this->sections as $sec) {
            $countFields($sec['fields'] ?? []);
        }

        return view('livewire.components.form-builder-editor', [
            'previewData' => $this->activeTab === 'preview' ? $this->getPreviewData() : null,
            'totalFields' => $totalFields,
        ]);
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user || ! $this->userCanViewContext($this->context)) {
            abort(403, 'Anda tidak memiliki izin untuk melihat penyusun formulir.');
        }
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user || ! $this->canManage || ! $this->userCanManageContext($this->context)) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah struktur formulir.');
        }
    }

    protected function authorizePublish(): void
    {
        $user = auth()->user();
        if (! $user || ! $this->canPublish || ! $this->userCanPublishContext($this->context)) {
            abort(403, 'Anda tidak memiliki izin untuk mempublikasikan versi formulir.');
        }
    }

    private function userCanViewContext(string $context): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($context === 'service') {
            return Gate::forUser($user)->any(['services.view', 'services.manage', 'forms.view', 'forms.manage', 'forms.publish']);
        }

        return Gate::forUser($user)->any(['forms.view', 'forms.manage', 'forms.publish']);
    }

    private function userCanManageContext(string $context): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($context === 'service') {
            return Gate::forUser($user)->any(['services.manage', 'forms.manage']);
        }

        return Gate::forUser($user)->allows('forms.manage');
    }

    private function userCanPublishContext(string $context): bool
    {
        $user = auth()->user();
        if (! $user) {
            return false;
        }
        if ($user->hasRole('SUPER-ADMIN')) {
            return true;
        }

        if ($context === 'service') {
            return Gate::forUser($user)->any(['services.manage', 'forms.publish', 'forms.manage']);
        }

        return Gate::forUser($user)->any(['forms.publish', 'forms.manage']);
    }

    /**
     * Validate custom field rules (including regex syntax and ReDoS guards) before persistence.
     *
     * @param  array<int, array<string, mixed>>  $sections
     *
     * @throws ValidationException
     */
    private function validateSectionFieldRules(array $sections): void
    {
        $inspectFields = function (array $fields) use (&$inspectFields): void {
            foreach ($fields as $field) {
                if (! is_array($field)) {
                    continue;
                }

                $fieldLabel = trim((string) ($field['input_name'] ?? $field['field_key'] ?? 'Field'));
                $tokens = DynamicFormRuleParser::tokenize($field['rules'] ?? null);

                foreach ($tokens as $token) {
                    if (str_starts_with($token, 'regex:')) {
                        $pattern = substr($token, 6);
                        $this->validateSafeRegexPattern($pattern, $fieldLabel);
                    }
                }

                if (! empty($field['children']) && is_array($field['children'])) {
                    $inspectFields($field['children']);
                }
            }
        };

        foreach ($sections as $section) {
            if (is_array($section)) {
                $inspectFields($section['fields'] ?? []);
            }
        }
    }

    /**
     * @throws ValidationException
     */
    private function validateSafeRegexPattern(string $pattern, string $fieldLabel): void
    {
        if ($pattern === '' || strlen($pattern) > 255) {
            throw ValidationException::withMessages([
                'sections' => "Pola regex pada field [{$fieldLabel}] kosong atau melebihi batas maksimal 255 karakter.",
            ]);
        }

        // Reject catastrophic backtracking / nested quantifier patterns (ReDoS protection)
        $withoutCharClasses = (string) preg_replace('/\[(?:\\\\.|[^\]])*\]/', '[]', $pattern);
        if (
            preg_match('/\([^)]*(?:\+|\*|\{\d+,\d*\})[^)]*\)\s*(?:\+|\*|\{\d+,\d*\})/', $withoutCharClasses) === 1
            || preg_match('/\([^()]*(?<!\\\\)\|[^()]*\)\s*(?:[+*?]|\{\d)/', $withoutCharClasses) === 1
            || preg_match('/(?<!\\\\)(?:\+|\*)\s*(?:\+|\*)/', $withoutCharClasses) === 1
        ) {
            throw ValidationException::withMessages([
                'sections' => "Pola regex pada field [{$fieldLabel}] mengandung nested quantifier yang berisiko ReDoS.",
            ]);
        }

        $isValid = false;
        set_error_handler(static fn (): bool => true);
        try {
            $isValid = preg_match($pattern, '') !== false;
        } finally {
            restore_error_handler();
        }

        if (! $isValid) {
            throw ValidationException::withMessages([
                'sections' => "Pola regex pada field [{$fieldLabel}] tidak valid menurut sintaks PCRE PHP.",
            ]);
        }
    }

    private function resolveOrCreateForm(?int $actorId): Form
    {
        if ($this->formId !== null) {
            $form = Form::query()->findOrFail($this->formId);
            $form->forceFill([
                'name' => trim($this->formName),
                'description' => trim($this->formDescription) !== '' ? trim($this->formDescription) : null,
                'updated_by' => $actorId,
            ])->save();

            return $form;
        }

        $baseSlug = Str::slug(trim($this->formName)) ?: 'formulir';
        $slug = $baseSlug;
        if (Form::query()->where('slug', $slug)->exists()) {
            $slug = $baseSlug.'-'.Str::lower(Str::random(5));
        }

        return Form::query()->create([
            'name' => trim($this->formName),
            'slug' => $slug,
            'description' => trim($this->formDescription) !== '' ? trim($this->formDescription) : null,
            'status' => Form::STATUS_DRAFT,
            'is_active' => true,
            'created_by' => $actorId,
            'updated_by' => $actorId,
        ]);
    }

    private function addSectionInternal(string $title): void
    {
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

    /**
     * @return array<string, mixed>
     */
    private function createNewFieldArray(string $inputType, int $nextIdx, bool $isChild): array
    {
        $catalog = app(CustomFieldTypeRegistry::class);
        $typeObj = $catalog->get($inputType);
        $baseLabel = $typeObj ? $typeObj->label() : Str::headline($inputType);

        $prefix = $isChild ? 'sub_' : '';
        $keyBase = $prefix.(Str::snake($baseLabel) ?: 'field');
        $fieldKey = $this->ensureUniqueFieldKey("{$keyBase}_{$nextIdx}");
        $defaultWidth = $isChild ? 50 : 100;

        $layoutConfig = [
            'width_percentage' => $defaultWidth,
            'class' => $this->percentageToColClass($defaultWidth),
        ];
        if ($this->isFileUploadType($inputType)) {
            $layoutConfig['max_files'] = 1;
        }

        return [
            'id' => null,
            'field_uuid' => (string) Str::uuid(),
            'field_key' => $fieldKey,
            'field_type' => $this->inferStorageType($inputType),
            'input_name' => "{$baseLabel} {$nextIdx}",
            'input_type' => $inputType,
            'input_desc' => '',
            'placeholder' => '',
            'rules' => CoreFieldCatalog::isLayoutType($inputType) ? null : 'nullable',
            'rules_initial' => CoreFieldCatalog::isLayoutType($inputType) ? null : 'nullable',
            'validation' => $this->defaultValidationEditor(),
            'validation_initial' => $this->defaultValidationEditor(),
            'is_repeatable' => in_array($inputType, ['repeater', 'json'], true),
            'min_rows' => null,
            'max_rows' => $this->isFileUploadType($inputType) ? 1 : null,
            'is_searchable' => false,
            'is_sensitive' => false,
            'options' => $this->isOptionsType($inputType)
                ? [
                    ['label' => 'Opsi 1', 'value' => 'opsi_1'],
                    ['label' => 'Opsi 2', 'value' => 'opsi_2'],
                ]
                : [],
            'layout_config' => $layoutConfig,
            'custom_conditions' => [],
            'action_buttons' => [],
            'depends_on' => '',
            'ordering' => $nextIdx,
            'children' => [],
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function cloneFieldsPayload(array $fields): array
    {
        $cloned = [];
        foreach ($fields as $field) {
            if (is_array($field)) {
                $cloned[] = $this->cloneSingleField($field);
            }
        }

        return $cloned;
    }

    /**
     * @param  array<string, mixed>  $field
     * @return array<string, mixed>
     */
    private function cloneSingleField(array $field): array
    {
        $clone = $field;
        $clone['id'] = null;
        $clone['field_uuid'] = (string) Str::uuid();
        $baseKey = (string) ($field['field_key'] ?? 'field');
        $clone['field_key'] = $this->ensureUniqueFieldKey($baseKey.'_copy');
        $clone['input_name'] = trim((string) ($field['input_name'] ?? 'Field')).' (Salinan)';

        if (! empty($field['children']) && is_array($field['children'])) {
            $clone['children'] = $this->cloneFieldsPayload($field['children']);
        }

        return $clone;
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

        $options = $this->normalizeOptionsArray($field->options);

        $layoutConfig = is_array($field->layout_config) ? $field->layout_config : [];
        if (! isset($layoutConfig['width_percentage'])) {
            $layoutConfig['width_percentage'] = $this->colClassToPercentage((string) ($layoutConfig['class'] ?? ''));
        }
        if (! isset($layoutConfig['class'])) {
            $layoutConfig['class'] = $this->percentageToColClass((int) $layoutConfig['width_percentage']);
        }

        $inputType = $this->normalizeInputType((string) ($field->input_type ?: 'text'));
        if ($this->isFileUploadType($inputType) && ! isset($layoutConfig['max_files'])) {
            $layoutConfig['max_files'] = max(1, (int) ($field->max_rows ?? 1));
        }

        $parsedValidation = $this->parseValidationArray($field->rules);

        return [
            'id' => (int) $field->id,
            'field_uuid' => (string) ($field->field_uuid ?: Str::uuid()),
            'field_key' => (string) $field->field_key,
            'field_type' => (string) ($field->field_type ?: 'string'),
            'input_name' => (string) $field->input_name,
            'input_type' => $inputType,
            'input_desc' => (string) ($field->input_desc ?? ''),
            'placeholder' => (string) ($field->placeholder ?? ''),
            'rules' => $field->rules,
            'rules_initial' => $field->rules,
            'validation' => $parsedValidation,
            'validation_initial' => $parsedValidation,
            'is_repeatable' => (bool) $field->is_repeatable || in_array($inputType, ['repeater', 'json'], true),
            'min_rows' => $field->min_rows,
            'max_rows' => $field->max_rows,
            'is_searchable' => (bool) $field->is_searchable,
            'is_sensitive' => (bool) $field->is_sensitive,
            'options' => $options,
            'layout_config' => $layoutConfig,
            'custom_conditions' => is_array($field->custom_conditions) ? $field->custom_conditions : [],
            'action_buttons' => is_array($field->action_buttons) ? $field->action_buttons : [],
            'depends_on' => (string) ($field->depends_on ?? ''),
            'ordering' => (int) $field->ordering,
            'children' => $children,
        ];
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @return array<int, array<string, mixed>>
     */
    private function prepareSectionsForPersistence(array $sections): array
    {
        $prepared = [];
        foreach (array_values($sections) as $sIdx => $sec) {
            if (! is_array($sec)) {
                continue;
            }
            $sec['ordering'] = $sIdx + 1;
            $sec['fields'] = $this->prepareFieldsForPersistence($sec['fields'] ?? []);
            $prepared[] = $sec;
        }

        return $prepared;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function prepareFieldsForPersistence(array $fields): array
    {
        $prepared = [];
        foreach (array_values($fields) as $fIdx => $field) {
            if (! is_array($field)) {
                continue;
            }

            $inputType = $this->normalizeInputType((string) ($field['input_type'] ?? 'text'));
            $field['input_type'] = $inputType;
            $field['ordering'] = $fIdx + 1;

            $layout = is_array($field['layout_config'] ?? null) ? $field['layout_config'] : [];
            $pct = (int) ($layout['width_percentage'] ?? 100);
            $layout['width_percentage'] = $pct;
            $layout['class'] = $this->percentageToColClass($pct);

            if ($this->isFileUploadType($inputType)) {
                $maxFiles = max(1, (int) ($layout['max_files'] ?? ($field['max_rows'] ?? 1)));
                $layout['max_files'] = $maxFiles;
                $field['max_rows'] = $maxFiles;
            }

            $field['layout_config'] = $layout;
            unset($field['validation'], $field['validation_initial'], $field['rules_initial']);

            if (! empty($field['children']) && is_array($field['children'])) {
                $field['is_repeatable'] = true;
                $field['children'] = $this->prepareFieldsForPersistence($field['children']);
            }

            $prepared[] = $field;
        }

        return $prepared;
    }

    /**
     * @return array<int, array{label: string, value: string}>
     */
    private function normalizeOptionsArray(mixed $options): array
    {
        if (empty($options)) {
            return [];
        }

        if (is_string($options)) {
            $parts = array_values(array_filter(array_map('trim', explode(',', $options)), static fn ($v) => $v !== ''));

            return array_map(static fn (string $opt): array => [
                'label' => $opt,
                'value' => $opt,
            ], $parts);
        }

        if (! is_array($options)) {
            return [];
        }

        $normalized = [];
        foreach ($options as $key => $opt) {
            if (is_array($opt)) {
                $val = (string) ($opt['value'] ?? $opt['id'] ?? $opt['label'] ?? $key);
                $lbl = (string) ($opt['label'] ?? $opt['text'] ?? $opt['name'] ?? $val);
                $normalized[] = ['label' => $lbl, 'value' => $val];
            } else {
                $str = trim((string) $opt);
                if ($str !== '') {
                    $normalized[] = [
                        'label' => $str,
                        'value' => is_numeric($key) ? $str : (string) $key,
                    ];
                }
            }
        }

        return $normalized;
    }

    private function normalizeInputType(string $rawType): string
    {
        $clean = strtolower(trim($rawType));

        return match ($clean) {
            'select2' => 'select',
            'select2_multiple' => 'multi_select',
            'photo', 'camera' => 'image',
            'map' => 'coordinate',
            'json' => 'repeater',
            default => $clean !== '' ? $clean : 'text',
        };
    }

    private function isOptionsType(string $type): bool
    {
        return in_array($type, ['select', 'select2', 'multi_select', 'radio', 'checkbox'], true);
    }

    private function isFileUploadType(string $type): bool
    {
        return in_array($type, ['file', 'image', 'photo', 'camera'], true);
    }

    private function percentageToColClass(int $pct): string
    {
        return match (true) {
            $pct <= 25 => 'col-md-3 mb-3',
            $pct <= 34 => 'col-md-4 mb-3',
            $pct <= 50 => 'col-md-6 mb-3',
            $pct <= 75 => 'col-md-9 mb-3',
            default => 'col-md-12 mb-3',
        };
    }

    private function colClassToPercentage(string $colClass): int
    {
        if (str_contains($colClass, 'col-md-3')) {
            return 25;
        }
        if (str_contains($colClass, 'col-md-4')) {
            return 33;
        }
        if (str_contains($colClass, 'col-md-6')) {
            return 50;
        }
        if (str_contains($colClass, 'col-md-9')) {
            return 75;
        }

        return 100;
    }

    /**
     * @return array{category: string, icon: string, hint: string}
     */
    private function fieldTypeUiMeta(string $type): array
    {
        return match ($type) {
            'text' => ['category' => 'Teks & Angka', 'icon' => 'ni-text', 'hint' => 'Input satu baris (nama, alamat singkat)'],
            'textarea' => ['category' => 'Teks & Angka', 'icon' => 'ni-align-left', 'hint' => 'Paragraf / keterangan panjang'],
            'number' => ['category' => 'Teks & Angka', 'icon' => 'ni-hash', 'hint' => 'Nilai angka, jumlah, atau nominal'],
            'email' => ['category' => 'Teks & Angka', 'icon' => 'ni-mail', 'hint' => 'Alamat email dengan format valid'],
            'phone' => ['category' => 'Teks & Angka', 'icon' => 'ni-call', 'hint' => 'Nomor telepon / WhatsApp'],
            'url' => ['category' => 'Teks & Angka', 'icon' => 'ni-link', 'hint' => 'Tautan situs web (https://...)'],
            'select' => ['category' => 'Pilihan & Opsi', 'icon' => 'ni-chevron-down-c', 'hint' => 'Dropdown searchable pilih satu'],
            'multi_select' => ['category' => 'Pilihan & Opsi', 'icon' => 'ni-list-check', 'hint' => 'Dropdown pilih lebih dari satu'],
            'radio' => ['category' => 'Pilihan & Opsi', 'icon' => 'ni-dot', 'hint' => 'Pilihan tunggal tampil sejajar'],
            'checkbox' => ['category' => 'Pilihan & Opsi', 'icon' => 'ni-check-round', 'hint' => 'Daftar centang banyak pilihan'],
            'toggle' => ['category' => 'Pilihan & Opsi', 'icon' => 'ni-toggle-on', 'hint' => 'Sakelar Ya / Tidak'],
            'date' => ['category' => 'Tanggal & Waktu', 'icon' => 'ni-calendar', 'hint' => 'Pemilih tanggal kalender'],
            'time' => ['category' => 'Tanggal & Waktu', 'icon' => 'ni-clock', 'hint' => 'Pemilih jam / waktu'],
            'datetime' => ['category' => 'Tanggal & Waktu', 'icon' => 'ni-calendar-booking', 'hint' => 'Gabungan tanggal dan jam'],
            'file' => ['category' => 'Media & Lokasi', 'icon' => 'ni-clip-v', 'hint' => 'Unggah dokumen PDF / berkas'],
            'image' => ['category' => 'Media & Lokasi', 'icon' => 'ni-img', 'hint' => 'Unggah foto / kamera bukti'],
            'signature' => ['category' => 'Media & Lokasi', 'icon' => 'ni-pen2', 'hint' => 'Kanvas tanda tangan digital'],
            'coordinate' => ['category' => 'Media & Lokasi', 'icon' => 'ni-map-pin', 'hint' => 'Titik koordinat peta interaktif'],
            'repeater' => ['category' => 'Struktur & Tata Letak', 'icon' => 'ni-layers', 'hint' => 'Sub-formulir berulang (nested)'],
            'heading' => ['category' => 'Struktur & Tata Letak', 'icon' => 'ni-bold', 'hint' => 'Sub-judul pemisah kelompok'],
            'description_block' => ['category' => 'Struktur & Tata Letak', 'icon' => 'ni-info', 'hint' => 'Blok teks petunjuk / informasi'],
            default => ['category' => 'Kustom Lainnya', 'icon' => 'ni-puzzle', 'hint' => 'Tipe field kustom ekstensi'],
        };
    }

    private function targetPathExists(string $path): bool
    {
        if (str_starts_with($path, 'section:')) {
            $idx = (int) substr($path, 8);

            return isset($this->sections[$idx]);
        }

        return is_array(data_get($this->sections, $path));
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

    /**
     * @return array<string, mixed>
     */
    private function parseValidationArray(mixed $rules): array
    {
        $parsed = DynamicFormRuleParser::parse($rules);

        return [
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

        $this->validationEditor = $this->parseValidationArray($field['rules'] ?? null);
    }

    private function applyValidationEditorToSelectedField(): void
    {
        if ($this->selectedTargetPath === null || str_starts_with($this->selectedTargetPath, 'section:')) {
            return;
        }

        data_set($this->sections, "{$this->selectedTargetPath}.validation", $this->validationEditor);
        $this->compileFieldValidationToRules($this->selectedTargetPath);
    }

    private function reconcileDeferredFieldChanges(): void
    {
        foreach ($this->sections as $sIdx => $section) {
            if (! is_array($section)) {
                continue;
            }
            $this->reconcileFieldsRecursive("{$sIdx}.fields");
        }
    }

    private function reconcileFieldsRecursive(string $listPath): void
    {
        $fields = data_get($this->sections, $listPath, []);
        if (! is_array($fields)) {
            return;
        }

        foreach (array_keys($fields) as $fIdx) {
            $fieldPath = "{$listPath}.{$fIdx}";
            $field = data_get($this->sections, $fieldPath);
            if (! is_array($field)) {
                continue;
            }

            $pct = (int) ($field['layout_config']['width_percentage'] ?? 100);
            data_set($this->sections, "{$fieldPath}.layout_config.class", $this->percentageToColClass($pct));

            $currentRules = (string) ($field['rules'] ?? '');
            $initialRules = (string) ($field['rules_initial'] ?? $currentRules);
            $currentVal = is_array($field['validation'] ?? null) ? $field['validation'] : null;
            $initialVal = is_array($field['validation_initial'] ?? null) ? $field['validation_initial'] : $currentVal;

            if ($currentRules !== $initialRules) {
                data_set($this->sections, "{$fieldPath}.validation", $this->parseValidationArray($currentRules));
                data_set($this->sections, "{$fieldPath}.validation_initial", $this->parseValidationArray($currentRules));
                data_set($this->sections, "{$fieldPath}.rules_initial", $currentRules);
            } elseif ($currentVal !== null && $currentVal !== $initialVal) {
                $this->compileFieldValidationToRules($fieldPath);
                $updatedRules = (string) (data_get($this->sections, "{$fieldPath}.rules") ?? '');
                data_set($this->sections, "{$fieldPath}.rules_initial", $updatedRules);
                data_set($this->sections, "{$fieldPath}.validation_initial", $currentVal);
            }

            if (! empty($field['children']) && is_array($field['children'])) {
                $this->reconcileFieldsRecursive("{$fieldPath}.children");
            }
        }
    }

    private function compileFieldValidationToRules(string $fieldPath): void
    {
        $field = data_get($this->sections, $fieldPath);
        if (! is_array($field)) {
            return;
        }

        $ed = is_array($field['validation'] ?? null)
            ? $field['validation']
            : $this->defaultValidationEditor();

        $managedNames = [
            'required', 'nullable', 'numeric', 'integer', 'decimal',
            'email', 'url', 'min', 'max', 'digits', 'regex',
            'date_before', 'before', 'date_after', 'after',
            'mimes', 'max_size', 'in', 'unique_in_form',
        ];

        $preservedTokens = [];
        foreach (DynamicFormRuleParser::tokenize($field['rules'] ?? null) as $existingToken) {
            $baseName = strtolower(trim(explode(':', $existingToken, 2)[0]));
            if ($baseName !== '' && ! in_array($baseName, $managedNames, true)) {
                $preservedTokens[] = $existingToken;
            }
        }

        $tokens = [];
        $tokens[] = ! empty($ed['required']) ? 'required' : 'nullable';

        if (! empty($ed['integer'])) {
            $tokens[] = 'integer';
        } elseif (! empty($ed['decimal'])) {
            $precision = trim((string) ($ed['decimal_precision'] ?? '0,2')) ?: '0,2';
            $tokens[] = "decimal:{$precision}";
            data_set($this->sections, "{$fieldPath}.field_type", 'decimal');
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
        data_set($this->sections, "{$fieldPath}.rules", implode('|', $mergedTokens));

        if ($this->selectedTargetPath === $fieldPath) {
            $this->validationEditor = $ed;
        }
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
        $colClass = $this->percentageToColClass($pct);
        $maxFiles = max(1, (int) ($field['layout_config']['max_files'] ?? ($field['max_rows'] ?? 1)));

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
            'required' => (bool) (DynamicFormRuleParser::parse($field['rules'] ?? null)['is_required'] ?? false),
            'custom_conditions' => $field['custom_conditions'] ?? [],
            'depends_on' => $field['depends_on'] ?? null,
            'min_rows' => $field['min_rows'] ?? null,
            'max_rows' => $field['max_rows'] ?? null,
            'max_files' => $maxFiles,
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
