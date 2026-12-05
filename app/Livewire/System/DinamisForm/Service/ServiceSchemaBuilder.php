<?php

declare(strict_types=1);

namespace App\Livewire\System\DinamisForm\Service;

use App\Extensions\DynamicForms\Services\FormSchemaService;
use App\Helpers\StatusHelper;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormField;
use App\Models\ServiceCatalog;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Services\DinamisForm\DynamicFormRuleParser;
use App\Traits\DinamisForm\WithFormDinamisAutoFill;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;
use Livewire\Component;

class ServiceSchemaBuilder extends Component
{
    use WithFormDinamisAutoFill;
    use WithProgressiveDeferredLoad;

    public $layout = 'layouts.base';

    public $title = 'Manajemen Form Layanan';

    public $service;

    // Available Forms & Selected Form
    public $allForms = [];

    public $selectedFormId = null;

    // Form Model Attributes
    public $formTitle = '';

    public $formDescription = '';

    // UI State
    public $sections = [];

    public $formdata = [];

    public $isInherited = false;

    public bool $isUnlinked = false;

    public $parentName = '';

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.view') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk melihat Form Builder Layanan.');
        }
    }

    protected function authorizeManage(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403, 'Unauthorized.');
        }

        if (! app(FeatureFlagService::class)->isEnabled('module.service_catalog', $user)) {
            abort(403, 'Modul Katalog Layanan sedang dinonaktifkan.');
        }

        if (! $user->hasRole('SUPER-ADMIN') && ! $user->can('services.manage')) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah skema Form Layanan.');
        }
    }

    public function mount($id): void
    {
        $this->authorizeView();

        $this->service = ServiceCatalog::with('parent')->findOrFail($id);
        $this->mountWithProgressiveDeferredLoad();

        if ($this->readyToLoad) {
            $this->hydrateServiceSchema();
        }
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->hydrateServiceSchema();
    }

    private function hydrateServiceSchema(): void
    {
        if (! empty($this->allForms) && count($this->allForms) > 0) {
            return;
        }

        $this->allForms = Form::where('is_active', true)->orderBy('name')->get();

        if (empty($this->service->form_id) && $this->service->parent && ! empty($this->service->parent->form_id)) {
            $this->isInherited = true;
            $this->selectedFormId = $this->service->parent->form_id;
            $this->parentName = $this->service->parent->name;
        } else {
            $this->isInherited = false;
            $this->selectedFormId = $this->service->form_id;
        }

        if ($this->selectedFormId) {
            $this->loadFormStructure($this->selectedFormId);
        } else {
            $this->formTitle = 'Formulir '.$this->service->name;
            $this->formDescription = 'Formulir pengajuan layanan '.$this->service->name;
            $this->addSection('Informasi Layanan');
        }
    }

    public function updatedSelectedFormId($value): void
    {
        if ($value !== null && $value !== '') {
            $this->selectedFormId = is_numeric($value) ? (int) $value : $value;
            $this->isUnlinked = false;
            $this->isInherited = false;
            $this->formdata = [];
            $this->loadFormStructure($this->selectedFormId);

            return;
        }

        // User cleared the linked template (× button): reset Live Preview & Form Builder Editor cleanly
        $this->selectedFormId = null;
        $this->isUnlinked = true;
        $this->isInherited = false;
        $this->formTitle = '';
        $this->formDescription = '';
        $this->sections = [];
        $this->formdata = [];
    }

    public function loadFormStructure($formId): void
    {
        $form = Form::with([
            'sections' => fn ($q) => $q->orderBy('ordering'),
            'sections.fields' => fn ($q) => $q->whereNull('parent_field_id')->orderBy('ordering')->with('childrenRecursive'),
        ])->find($formId);

        if (! $form) {
            return;
        }

        $this->formTitle = $form->name;
        $this->formDescription = $form->description ?? '';
        $this->sections = [];

        foreach ($form->sections as $sec) {
            $fields = [];
            foreach ($sec->fields as $f) {
                $fields[] = $this->mapFieldRecursive($f);
            }

            $this->sections[] = [
                'id' => $sec->id ?? uniqid('sec_'),
                'title' => $sec->title,
                'description' => $sec->description ?? '',
                'is_repeatable' => (bool) $sec->is_repeatable,
                'fields' => $fields,
            ];
        }

        if (empty($this->sections)) {
            $this->addSection('Informasi Layanan');
        }
    }

    private function mapFieldRecursive(FormField $formField): array
    {
        $children = [];
        $childRelation = $formField->relationLoaded('childrenRecursive')
            ? $formField->childrenRecursive
            : ($formField->relationLoaded('children') ? $formField->children : $formField->childrenRecursive);

        if ($childRelation) {
            foreach ($childRelation as $child) {
                $children[] = $this->mapFieldRecursive($child);
            }
        }

        $type = (string) ($formField->input_type ?: 'text');

        $layoutConfig = $formField->layout_config ?? [];
        if (is_string($layoutConfig)) {
            $layoutConfig = json_decode($layoutConfig, true) ?: [];
        }
        $maxFiles = (int) ($layoutConfig['max_files'] ?? ($formField->max_rows ?? 1));
        if ($maxFiles < 1) {
            $maxFiles = 1;
        }

        $isRequired = (bool) (DynamicFormRuleParser::parse($formField->rules)['is_required'] ?? false);
        $formattedOptions = $this->formatOptionsToString($formField->options);
        $resolvedClass = $layoutConfig['class'] ?? ($formField->parent_field_id ? 'col-md-6 mb-3' : 'col-md-12 mb-3');

        return [
            'id' => $formField->id ?? uniqid('fld_'),
            'field_uuid' => (string) ($formField->field_uuid ?? ''),
            'name' => $formField->field_key,
            'label' => $formField->input_name,
            'type' => $type,
            'initial_type' => $type,
            'class' => $resolvedClass,
            'initial_class' => $resolvedClass,
            'required' => $isRequired,
            'initial_required' => $isRequired,
            'original_rules' => $formField->rules,
            'options' => $formattedOptions,
            'initial_options' => $formattedOptions,
            'original_layout_config' => is_array($layoutConfig) ? $layoutConfig : [],
            'max_files' => $maxFiles,
            'initial_max_files' => $maxFiles,
            'children' => $children,
        ];
    }

    private function formatOptionsToString($options): string
    {
        if (empty($options)) {
            return '';
        }
        if (is_array($options)) {
            return implode(',', array_map(static function ($opt) {
                return is_array($opt) ? ($opt['value'] ?? ($opt['label'] ?? '')) : $opt;
            }, $options));
        }

        return (string) $options;
    }

    public function resetInheritance()
    {
        $this->authorizeManage();

        $this->service->update([
            'form_id' => null,
            'updated_by' => auth()->id(),
        ]);
        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Form berhasil di-reset ke bawaan (pewarisan induk).');

        return redirect()->route('admin.forms.services.schema', $this->service->id);
    }

    public function addSection(string $title = 'Bagian Baru'): void
    {
        $this->sections[] = [
            'id' => uniqid('sec_'),
            'title' => $title,
            'description' => '',
            'is_repeatable' => false,
            'fields' => [],
        ];
    }

    public function removeSection($sectionIndex): void
    {
        unset($this->sections[$sectionIndex]);
        $this->sections = array_values($this->sections);
    }

    public function addField($sectionIndex): void
    {
        $this->sections[$sectionIndex]['fields'][] = [
            'id' => uniqid('fld_'),
            'field_uuid' => (string) Str::uuid(),
            'name' => '',
            'label' => '',
            'type' => 'text',
            'class' => 'col-md-12 mb-3',
            'required' => false,
            'options' => '',
            'max_files' => 1,
            'children' => [],
        ];
    }

    /**
     * Tambah sub-field bersarang pada path apa pun secara rekursif (Infinite Nested)
     * $parentPath e.g. "0.fields.0" atau "0.fields.0.children.1"
     */
    public function addChildField($parentPath): void
    {
        $target = data_get($this->sections, $parentPath);
        if (! $target || ! is_array($target)) {
            return;
        }

        // Set tipe parent ke json / repeater jika belum
        data_set($this->sections, "{$parentPath}.type", 'json');

        $children = data_get($this->sections, "{$parentPath}.children", []);
        if (! is_array($children)) {
            $children = [];
        }

        $children[] = [
            'id' => uniqid('fld_'),
            'field_uuid' => (string) Str::uuid(),
            'name' => '',
            'label' => '',
            'type' => 'text',
            'class' => 'col-md-6 mb-3',
            'required' => false,
            'options' => '',
            'max_files' => 1,
            'children' => [],
        ];

        data_set($this->sections, "{$parentPath}.children", $children);
    }

    /**
     * Hapus field pada path kedalaman apa pun (Infinite Nested)
     * $fieldPath e.g. "0.fields.1" atau "0.fields.0.children.2"
     */
    public function removeFieldByPath($fieldPath): void
    {
        $parts = explode('.', $fieldPath);
        $indexToRemove = (int) array_pop($parts);
        $parentPath = implode('.', $parts);

        $array = data_get($this->sections, $parentPath);
        if (is_array($array) && isset($array[$indexToRemove])) {
            unset($array[$indexToRemove]);
            data_set($this->sections, $parentPath, array_values($array));
        }
    }

    public function removeField($sectionIndex, $fieldIndex): void
    {
        $this->removeFieldByPath("{$sectionIndex}.fields.{$fieldIndex}");
    }

    public function removeChildField($sectionIndex, $fieldIndex, $childIndex): void
    {
        $this->removeFieldByPath("{$sectionIndex}.fields.{$fieldIndex}.children.{$childIndex}");
    }

    /**
     * @return array<string, mixed>
     */
    public function getPreviewData(): array
    {
        $previewFields = [];
        $previewFieldDetails = [];
        $previewFormData = [];

        foreach ($this->sections as $section) {
            $sectionTitle = $section['title'] ?? 'Informasi Layanan';
            if (empty(trim((string) $sectionTitle))) {
                $sectionTitle = 'Informasi Layanan';
            }
            $sectionKey = Str::snake($sectionTitle);
            $isRepeatable = (bool) ($section['is_repeatable'] ?? false);

            if (! isset($previewFields[$sectionTitle])) {
                $previewFields[$sectionTitle] = [
                    'description' => $section['description'] ?? '',
                    'repeatable' => $isRepeatable,
                    'fields' => [],
                ];
            }

            if ($isRepeatable && ! isset($previewFormData[$sectionKey])) {
                $previewFormData[$sectionKey] = [[]];
            }

            foreach ($section['fields'] as $field) {
                if (empty($field['name']) || empty($field['label'])) {
                    continue;
                }

                $key = Str::snake($field['name']);
                $rules = ! empty($field['required']) ? 'required' : 'nullable';
                $previewFields[$sectionTitle]['fields'][$key] = $rules;

                $fieldDetail = $this->buildPreviewDetailRecursive($field, $sectionKey);
                $previewFieldDetails[$key] = $fieldDetail;

                if (in_array($fieldDetail['type'], ['checkbox', 'select2_multiple'], true)) {
                    $fieldVal = [];
                } elseif ($fieldDetail['type'] === 'json') {
                    $dummyRow = $this->buildDummyRowRecursive($fieldDetail['children'] ?? []);
                    $fieldVal = [$dummyRow];
                } else {
                    $fieldVal = '';
                }

                if ($isRepeatable) {
                    $previewFormData[$sectionKey][0][$key] = $fieldVal;
                } else {
                    $previewFormData[$sectionKey][$key] = $fieldVal;
                }
            }
        }

        // Merge with existing formdata if available (populated by input or auto-fill)
        if (! empty($this->formdata) && is_array($this->formdata)) {
            $previewFormData = array_replace_recursive($previewFormData, $this->formdata);
        } else {
            $this->formdata = $previewFormData;
        }

        return [
            'fields' => $previewFields,
            'details' => $previewFieldDetails,
            'data' => $previewFormData,
        ];
    }

    private function buildPreviewDetailRecursive(array $field, string $sectionKey): array
    {
        $type = $field['type'] ?? 'text';
        if ($type === 'select') {
            $type = 'select2';
        }

        $options = [];
        if (! empty($field['options'])) {
            $rawOpts = $field['options'];
            if (is_string($rawOpts)) {
                $rawOpts = array_filter(array_map('trim', explode(',', $rawOpts)), static fn ($v) => $v !== '');
            }

            if (is_array($rawOpts)) {
                foreach ($rawOpts as $keyOrIdx => $opt) {
                    if (is_array($opt)) {
                        $val = $opt['value'] ?? $opt['id'] ?? $opt['name'] ?? $keyOrIdx;
                        $lbl = $opt['label'] ?? $opt['text'] ?? $opt['name'] ?? $val;
                    } else {
                        $val = is_numeric($keyOrIdx) ? trim((string) $opt) : $keyOrIdx;
                        $lbl = trim((string) $opt);
                    }
                    $options[] = [
                        'id' => (string) $val,
                        'text' => (string) $lbl,
                        'value' => (string) $val,
                        'label' => (string) $lbl,
                    ];
                }
            }
        }

        $childrenMapped = [];
        if (! empty($field['children']) && is_array($field['children'])) {
            foreach ($field['children'] as $child) {
                if (empty($child['name']) || empty($child['label'])) {
                    continue;
                }
                $cKey = Str::snake($child['name']);
                $childrenMapped[$cKey] = $this->buildPreviewDetailRecursive($child, $sectionKey);
            }
        }

        return [
            'label' => $field['label'],
            'desc' => '',
            'type' => $type,
            'data_select' => $options,
            'class' => $field['class'] ?? 'col-md-12 mb-3',
            'repeatable' => $type === 'json',
            'rules' => ! empty($field['required']) ? 'required' : 'nullable',
            'required' => ! empty($field['required']),
            'max_files' => max(1, (int) ($field['max_files'] ?? 1)),
            'section_key' => $sectionKey,
            'children' => $childrenMapped,
        ];
    }

    private function buildDummyRowRecursive(array $childrenMapped): array
    {
        $row = [];
        foreach ($childrenMapped as $cKey => $cDetail) {
            if ($cDetail['type'] === 'json') {
                $row[$cKey] = [$this->buildDummyRowRecursive($cDetail['children'] ?? [])];
            } elseif (in_array($cDetail['type'], ['checkbox', 'select2_multiple'], true)) {
                $row[$cKey] = [];
            } else {
                $row[$cKey] = '';
            }
        }

        return $row;
    }

    public function addRepeaterRow($path): void
    {
        $cleanPath = str_replace('formdata.', '', (string) $path);
        $rows = data_get($this->formdata, $cleanPath);
        if (! is_array($rows)) {
            $rows = [];
        }
        $rows[] = [];
        data_set($this->formdata, $cleanPath, array_values($rows));
        $this->dispatch('reinitSelect2');
    }

    public function removeRepeaterRow($path, $index): void
    {
        $cleanPath = str_replace('formdata.', '', (string) $path);
        $rows = data_get($this->formdata, $cleanPath, []);
        if (is_array($rows)) {
            unset($rows[$index]);
            data_set($this->formdata, $cleanPath, array_values($rows));
            $this->dispatch('reinitSelect2');
        }
    }

    public function addSectionRow($sectionSlug): void
    {
        $rows = data_get($this->formdata, $sectionSlug, []);
        if (! is_array($rows)) {
            $rows = [];
        }
        $rows[] = [];
        data_set($this->formdata, $sectionSlug, array_values($rows));
        $this->dispatch('reinitSelect2');
    }

    public function removeSectionRow($sectionSlug, $index): void
    {
        $rows = data_get($this->formdata, $sectionSlug, []);
        if (is_array($rows) && isset($rows[$index])) {
            unset($rows[$index]);
            data_set($this->formdata, $sectionSlug, array_values($rows));
        }
        $this->dispatch('reinitSelect2');
    }

    public function copyRepeaterRow($path, $index): void
    {
        $cleanPath = str_replace('formdata.', '', (string) $path);
        $rows = data_get($this->formdata, $cleanPath, []);
        if (is_array($rows) && isset($rows[$index])) {
            $clone = $rows[$index];
            array_splice($rows, $index + 1, 0, [$clone]);
            data_set($this->formdata, $cleanPath, array_values($rows));
            $this->dispatch('reinitSelect2');
        }
    }

    public function saveSchema()
    {
        $this->authorizeManage();

        DB::beginTransaction();
        try {
            $actorId = auth()->id();

            // Determine whether the builder has any valid fields configured
            $hasConfiguredFields = false;
            foreach ($this->sections as $sectionData) {
                if (! is_array($sectionData)) {
                    continue;
                }
                if ($this->buildFieldsUpsertPayload($sectionData['fields'] ?? [], false) !== []) {
                    $hasConfiguredFields = true;
                    break;
                }
            }

            // If user cleared the linked template and did not build new fields, unlink form_id from service
            if (empty($this->selectedFormId) && ! $hasConfiguredFields) {
                $this->service->update([
                    'form_id' => null,
                    'updated_by' => $actorId,
                ]);

                $this->selectedFormId = null;
                $this->isInherited = false;
                $this->isUnlinked = false;

                DB::commit();

                $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Tautan formulir pada layanan berhasil dilepas.');

                return redirect()->route('admin.forms.services.index');
            }

            // 1. Resolve target Form (selectedFormId, or create a brand-new Form when unlinked with custom fields)
            $form = null;
            $targetFormId = $this->selectedFormId ?: ($this->isUnlinked ? null : $this->service->form_id);
            if ($targetFormId) {
                $form = Form::find($targetFormId);
            }

            if (! $form) {
                $slug = Str::slug($this->service->name.'-'.Str::random(5));
                $form = Form::create([
                    'name' => $this->formTitle ?: 'Form '.$this->service->name,
                    'slug' => $slug,
                    'description' => $this->formDescription,
                    'status' => Form::STATUS_DRAFT,
                    'is_active' => true,
                    'created_by' => $actorId,
                    'updated_by' => $actorId,
                ]);
            } else {
                $form->update([
                    'name' => $this->formTitle ?: $form->name,
                    'description' => $this->formDescription,
                    'updated_by' => $actorId,
                ]);
            }

            // Pastikan form memiliki step status default pengajuan
            if ($form->statuses()->count() === 0) {
                StatusHelper::seedDefaultStatusesForForm((int) $form->id);
            }

            // 2. Non-destructive structure upsert via FormSchemaService::upsertStructure()
            $sectionsPayload = [];
            foreach (array_values($this->sections) as $sOrder => $sectionData) {
                if (! is_array($sectionData)) {
                    continue;
                }

                $title = trim((string) ($sectionData['title'] ?? '')) ?: 'Informasi Layanan';

                $sectionPayload = [
                    'title' => $title,
                    'description' => $sectionData['description'] ?? null,
                    'ordering' => $sOrder + 1,
                    'is_repeatable' => ! empty($sectionData['is_repeatable']),
                    'fields' => $this->buildFieldsUpsertPayload($sectionData['fields'] ?? [], false),
                ];

                if (isset($sectionData['id']) && is_numeric($sectionData['id'])) {
                    $sectionPayload['id'] = (int) $sectionData['id'];
                }

                // Intentionally omit 'custom_conditions' on section so FormSchemaService preserves existing conditional logic
                $sectionsPayload[] = $sectionPayload;
            }

            app(FormSchemaService::class)->upsertStructure($form, $sectionsPayload, $actorId);

            // 3. Link form_id to service
            $this->service->update([
                'form_id' => $form->id,
                'updated_by' => $actorId,
            ]);

            $this->selectedFormId = $form->id;
            $this->isInherited = false;

            DB::commit();

            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Form schema berhasil disimpan secara non-destruktif.');

            return redirect()->route('admin.forms.services.index');
        } catch (\Throwable $e) {
            DB::rollBack();
            $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: 'Terjadi kesalahan: '.$e->getMessage());
        }
    }

    /**
     * Build a non-destructive field payload array compatible with FormSchemaService::upsertStructure().
     * Preserves existing rules (when required toggle unchanged), options (when unchanged),
     * layout_config keys, custom_conditions, depends_on, action_buttons, and sensitivity flags.
     *
     * @param  array<int, array<string, mixed>>  $fields
     * @return array<int, array<string, mixed>>
     */
    private function buildFieldsUpsertPayload(array $fields, bool $isChild = false): array
    {
        $payload = [];

        foreach (array_values($fields) as $order => $fieldData) {
            if (! is_array($fieldData)) {
                continue;
            }

            $rawName = trim((string) ($fieldData['name'] ?? ''));
            $rawLabel = trim((string) ($fieldData['label'] ?? ''));
            if ($rawName === '' || $rawLabel === '') {
                continue;
            }

            $fieldKey = Str::snake($rawName);
            $type = (string) ($fieldData['type'] ?? 'text');

            $isExisting = ! empty($fieldData['field_uuid']) || (isset($fieldData['id']) && is_numeric($fieldData['id']));

            $item = [
                'field_key' => $fieldKey,
                'input_name' => $rawLabel,
                'input_type' => $type,
                'is_repeatable' => $type === 'json',
                'ordering' => $order + 1,
            ];

            if (! empty($fieldData['field_uuid']) && is_string($fieldData['field_uuid'])) {
                $item['field_uuid'] = $fieldData['field_uuid'];
            }

            if (isset($fieldData['id']) && is_numeric($fieldData['id'])) {
                $item['id'] = (int) $fieldData['id'];
            }

            // Preserve existing field_type unless this is a new field or the UI input_type changed
            if (! $isExisting || ($fieldData['initial_type'] ?? null) !== $type) {
                $item['field_type'] = $type === 'json' ? 'json' : 'string';
            }

            // Non-destructive rules handling: preserve compound rules like "required|min:3|max:120"
            $isRequired = ! empty($fieldData['required']);
            $hasOriginalRules = array_key_exists('original_rules', $fieldData);
            $requiredChanged = $hasOriginalRules && ((bool) ($fieldData['initial_required'] ?? false) !== $isRequired);

            if (! $isExisting || ! $hasOriginalRules) {
                $item['rules'] = $isRequired ? 'required' : 'nullable';
            } elseif ($requiredChanged) {
                $item['rules'] = $this->mergeRequiredFlagInRules((string) ($fieldData['original_rules'] ?? ''), $isRequired);
            }
            // Otherwise omit 'rules' so FormSchemaService retains $existing->rules verbatim!

            // Non-destructive options handling: omit if unchanged from initial_options
            $currentOptionsStr = trim((string) ($fieldData['options'] ?? ''));
            $hasInitialOptions = array_key_exists('initial_options', $fieldData);
            $optionsChanged = ! $hasInitialOptions || trim((string) ($fieldData['initial_options'] ?? '')) !== $currentOptionsStr;

            if ($optionsChanged) {
                if ($currentOptionsStr !== '') {
                    $item['options'] = array_values(array_filter(
                        array_map('trim', explode(',', $currentOptionsStr)),
                        static fn ($v) => $v !== ''
                    ));
                } else {
                    $item['options'] = null;
                }
            }

            // Non-destructive layout_config merging
            $maxFiles = isset($fieldData['max_files']) && is_numeric($fieldData['max_files']) && (int) $fieldData['max_files'] > 0
                ? (int) $fieldData['max_files']
                : 1;
            $isUploadType = in_array($type, ['file', 'photo', 'camera', 'image'], true);
            $classChanged = ! array_key_exists('initial_class', $fieldData)
                || ($fieldData['initial_class'] ?? '') !== ($fieldData['class'] ?? '');
            $maxFilesChanged = ! array_key_exists('initial_max_files', $fieldData)
                || (int) ($fieldData['initial_max_files'] ?? 1) !== $maxFiles;

            if (! $isExisting || $classChanged || ($isUploadType && $maxFilesChanged)) {
                $baseLayout = is_array($fieldData['original_layout_config'] ?? null)
                    ? $fieldData['original_layout_config']
                    : [];
                $baseLayout['class'] = $fieldData['class'] ?? ($isChild ? 'col-md-6 mb-3' : 'col-md-12 mb-3');
                if ($isUploadType) {
                    $baseLayout['max_files'] = $maxFiles;
                }
                $item['layout_config'] = $baseLayout;
            }

            if ($isUploadType && (! $isExisting || $maxFilesChanged)) {
                $item['max_rows'] = $maxFiles;
            }

            if (! empty($fieldData['children']) && is_array($fieldData['children'])) {
                $item['children'] = $this->buildFieldsUpsertPayload($fieldData['children'], true);
            }

            $payload[] = $item;
        }

        return $payload;
    }

    private function mergeRequiredFlagInRules(string $originalRules, bool $isRequired): string
    {
        $parts = DynamicFormRuleParser::tokenize($originalRules);

        $parts = array_values(array_filter(
            $parts,
            static fn (string $part): bool => ! in_array(strtolower($part), ['required', 'nullable'], true)
        ));

        array_unshift($parts, $isRequired ? 'required' : 'nullable');

        return implode('|', $parts);
    }

    public function render()
    {
        $this->authorizeView();

        $user = auth()->user();
        $canManage = $user !== null && ($user->hasRole('SUPER-ADMIN') || $user->can('services.manage'));

        $standaloneBuilderUrl = null;
        if ($this->selectedFormId) {
            if (Route::has('admin.forms.builder')) {
                $standaloneBuilderUrl = route('admin.forms.builder', $this->selectedFormId);
            } elseif (Route::has('admin.forms.index')) {
                $standaloneBuilderUrl = route('admin.forms.index');
            }
        } elseif (Route::has('admin.forms.index')) {
            $standaloneBuilderUrl = route('admin.forms.index');
        }

        return view('livewire.system.dinamis-form.service.service-schema-builder', [
            'canManage' => $canManage,
            'standaloneBuilderUrl' => $standaloneBuilderUrl,
        ])
            ->layout($this->layout)
            ->title($this->title);
    }
}
