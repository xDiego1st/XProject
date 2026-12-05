<?php

namespace App\Traits\DinamisForm;

use App\Extensions\DynamicForms\Services\ConditionalLogicEvaluator;
use App\Services\DinamisForm\DynamicFormAutoFillService;
use App\Traits\WithCustomTraits;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\WithFileUploads;
use Spatie\Permission\Models\Role;

trait WithFormDinamis
{
    use WithCustomTraits;
    use WithDynamicConfiguration;
    use WithFileUploads;
    use WithFormDinamisAutoFill;

    protected array $fields = [];

    protected array $field_details = [];

    public function hydrateWithFormDinamis()
    {
        if (method_exists($this, 'setFieldsData')) {
            $this->setFieldsData();
        }
    }

    public array $formdata = [];

    #[Locked]
    public bool $isAutoFilling = false;

    #[Locked]
    public array $virtualFields = ['role_name'];

    #[Locked]
    public $ids;

    #[Locked]
    public $modals;

    /**
     * Wajib ada di komponen yang pakai trait ini:
     * - public ?int $ids
     * - public string $uniqueId
     * - protected function fieldLockPolicy(): array
     */
    public function mount(): void
    {
        $this->uniqueId = $this->id();
    }

    /*
     * ===========================================================
     * Helpers: Lock Policy
     * ===========================================================
     */
    protected function lockedFields(string $purpose): array
    {
        $isEdit = ! empty($this->ids);
        $mode = $isEdit ? 'edit' : 'create';

        $policy = method_exists($this, 'fieldLockPolicy') ? $this->fieldLockPolicy() : [];

        return $policy[$mode][$purpose] ?? [];
    }

    public function isFieldDisabled(string $fieldName): bool
    {
        return in_array($fieldName, $this->lockedFields('disable'), true);
    }

    /*
     * ===========================================================
     * Helpers: Init Formdata
     * ===========================================================
     */
    protected function initializeFormData(): void
    {
        foreach ($this->fields as $section) {
            foreach (($section['fields'] ?? []) as $fieldName => $rules) {
                if (! array_key_exists($fieldName, $this->formdata)) {
                    $this->formdata[$fieldName] = null;
                }
            }
        }
    }

    /*
     * ===========================================================
     * UI: tampil/required field
     * ===========================================================
     */

    protected function getFieldValue(string $targetField)
    {
        // Cari di level 1 (jika form tidak nested)
        if (array_key_exists($targetField, $this->formdata)) {
            return $this->formdata[$targetField];
        }

        // Cari di nested section (misal: formdata.informasi_bangunan.jenis_bangunan)
        foreach ($this->formdata as $sectionSlug => $sectionData) {
            if (is_array($sectionData)) {
                if (array_key_exists($targetField, $sectionData)) {
                    return $sectionData[$targetField];
                }
                // Cek repeatable fallback (ambil baris pertama)
                if (isset($sectionData[0]) && is_array($sectionData[0]) && array_key_exists($targetField, $sectionData[0])) {
                    return $sectionData[0][$targetField];
                }
            }
        }

        return null;
    }

    public function shouldDisplayField($fieldName, ?string $modelPath = null): bool
    {
        $name = is_object($fieldName)
            ? ($fieldName->field_key ?? $fieldName->name ?? '')
            : (is_array($fieldName) ? ($fieldName['field_key'] ?? $fieldName['name'] ?? '') : (string) $fieldName);

        // Jika punya roleVisibilityMap, cek dulu berdasarkan role
        $role = (string) data_get($this->formdata, 'role_name', '');

        if ($role !== '' && method_exists($this, 'roleVisibilityMap')) {
            $map = $this->roleVisibilityMap();
            if ($name !== '' && isset($map[$role]['hide']) && in_array($name, $map[$role]['hide'], true)) {
                return false;
            }
        }

        // Dynamic condition from database
        $conditions = is_object($fieldName)
            ? ($fieldName->custom_conditions ?? null)
            : (is_array($fieldName) ? ($fieldName['custom_conditions'] ?? null) : null);

        if (empty($conditions) && $name !== '') {
            $conditions = data_get($this->field_details, "{$name}.custom_conditions");
        }

        if (! empty($conditions)) {
            $rowContext = null;
            if ($modelPath && str_starts_with($modelPath, 'formdata.')) {
                $parts = explode('.', substr($modelPath, 9));
                array_pop($parts);
                $parentData = $parts !== [] ? data_get($this->formdata, implode('.', $parts)) : $this->formdata;
                if (is_array($parentData)) {
                    $rowContext = $parentData;
                }
            }

            $state = app(ConditionalLogicEvaluator::class)
                ->evaluate($conditions, $this->formdata, '', $rowContext);

            if (! $state['visible']) {
                return false;
            }
        }

        return true;
    }

    public function shouldDisplaySection(string $sectionName): bool
    {
        // Dynamic condition from database for sections
        $conditions = data_get($this->fields, "{$sectionName}.custom_conditions");
        if (empty($conditions)) {
            $slug = Str::slug($sectionName, '_');
            $conditions = data_get($this->fields, "{$slug}.custom_conditions");
            if (empty($conditions)) {
                $snake = Str::snake($sectionName);
                $conditions = data_get($this->fields, "{$snake}.custom_conditions");
            }
        }
        if (! empty($conditions)) {
            $state = app(ConditionalLogicEvaluator::class)
                ->evaluate($conditions, $this->formdata, Str::snake($sectionName));

            if (! $state['visible']) {
                return false;
            }
        }

        return true;
    }

    public function isFieldRequired(string $fieldName): bool
    {
        $conditions = data_get($this->field_details, "{$fieldName}.custom_conditions");
        if (! empty($conditions) && is_array($conditions)) {
            $state = app(ConditionalLogicEvaluator::class)
                ->evaluate($conditions, $this->formdata);
            if ($state['required']) {
                return true;
            }
        }

        $rules = data_get($this->field_details, "{$fieldName}.rules");
        if (! $rules) {
            return false;
        }

        $rules = is_string($rules) ? explode('|', $rules) : (array) $rules;

        foreach ($rules as $rule) {
            if ($rule === 'required' || $rule === 'required_with_siblings' || (is_string($rule) && Str::startsWith($rule, 'required_with:'))) {
                return true;
            }

            if (is_string($rule) && Str::startsWith($rule, 'required_if:')) {
                $params = explode(',', str_replace('required_if:', '', $rule));
                $targetField = $params[0] ?? null;
                $expectedValue = $params[1] ?? null;

                if ($targetField && $expectedValue) {
                    if ((string) $this->getFieldValue($targetField) === (string) $expectedValue) {
                        return true;
                    }
                }
            }
        }

        return false;
    }

    public function isReactiveField(string $fieldName): bool
    {
        $field = data_get($this->field_details, $fieldName);
        if ($field) {
            $isReactive = is_object($field)
                ? ($field->is_reactive ?? ($field->layout_config['is_reactive'] ?? false))
                : ($field['is_reactive'] ?? ($field['layout_config']['is_reactive'] ?? false));
            if ($isReactive) {
                return true;
            }
        }

        $studlyName = Str::studly(str_replace('.', '_', $fieldName));
        if (method_exists($this, "updatedFormdata{$studlyName}") || method_exists($this, "updated{$studlyName}")) {
            return true;
        }

        if (is_array($this->field_details) || is_iterable($this->field_details)) {
            foreach ($this->field_details as $item) {
                $conditions = is_object($item) ? ($item->custom_conditions ?? []) : ($item['custom_conditions'] ?? []);
                if (! empty($conditions)) {
                    foreach ($conditions as $cond) {
                        foreach ($cond['rules'] ?? [] as $rule) {
                            if (($rule['target_field'] ?? '') === $fieldName) {
                                return true;
                            }
                        }
                    }
                }
                $dependsOn = is_object($item) ? ($item->depends_on ?? null) : ($item['depends_on'] ?? null);
                if ($dependsOn && str_contains($dependsOn, $fieldName)) {
                    return true;
                }
            }
        }

        return false;
    }

    /*
     * ===========================================================
     * Validation rules & attributes
     * ===========================================================
     */
    protected function handleValidationFailure(ValidationException $e): void
    {
        $errors = $e->validator->errors()->toArray();
        $survey = method_exists($this, 'schemaSurvey') ? $this->schemaSurvey : null;

        if ($survey && method_exists($this, 'applyPrettyConditionalMessages')) {
            $errors = $this->applyPrettyConditionalMessages($errors, $survey);
        }
        $flatErrors = collect($errors)->flatten()->filter()->values()->map(function ($err) {
            $cleaned = preg_replace('/^[a-zA-Z0-9_\s]+\./', '', $err);
            $cleaned = str_ireplace(['formdata.', 'formdata '], '', $cleaned);
            $cleaned = str_replace('_', ' ', $cleaned);

            return ucfirst(trim($cleaned));
        })->unique()->values();

        $maxErrorsToShow = 5;
        $message = $flatErrors->take($maxErrorsToShow)->map(fn ($err) => '• '.$err)->implode("\n");

        if ($flatErrors->count() > $maxErrorsToShow) {
            $message .= "\n• ... dan ".($flatErrors->count() - $maxErrorsToShow).' pesan error lainnya.';
        }

        $this->dispatch(
            'toastMagic',
            status: 'error',
            title: 'Validasi Gagal',
            message: $message,
            options: [
                'showCloseBtn' => true,
            ],
        );
        $this->dispatch('scroll-to-validation-error', errors: array_keys($errors));
    }

    protected function rules(): array
    {
        return $this->buildRules();
    }

    protected function validationAttributes(): array
    {
        return $this->buildAttributes();
    }

    protected function buildRules(): array
    {
        $rules = [];

        foreach ($this->fields as $section) {
            $sectionFields = $section['fields'] ?? [];

            $rules = array_merge(
                $rules,
                $this->buildNestedRules($sectionFields)
            );
        }

        return $rules;
    }

    #[Computed]
    public function buildAttributes(): array
    {
        $attributes = [];
        foreach ($this->field_details as $name => $detail) {
            $attributes["formdata.{$name}"] = $detail['label'] ?? $name;
        }

        return $attributes;
    }

    protected function isFileField(array $fieldRules): bool
    {
        foreach ($fieldRules as $rule) {
            if (! is_string($rule)) {
                continue;
            }

            if (Str::contains($rule, 'file') || Str::contains($rule, 'mimes')) {
                return true;
            }
        }

        return false;
    }

    /*
     * ===========================================================
     * Payload builder
     * ===========================================================
     */
    protected function allDynamicFieldNames(): array
    {
        $names = [];
        foreach ($this->fields as $section) {
            foreach (($section['fields'] ?? []) as $field => $r) {
                $names[] = $field;
            }
        }

        return array_values(array_unique($names));
    }

    protected function buildPayloadFromDynamicFields(): array
    {
        $payload = [];
        $allowed = $this->allDynamicFieldNames();

        foreach ($allowed as $field) {
            // virtualFields boleh dipakai di komponen (mis: role_name)
            if (property_exists($this, 'virtualFields') && in_array($field, (array) $this->virtualFields, true)) {
                continue;
            }

            if (array_key_exists($field, $this->formdata)) {
                $payload[$field] = $this->formdata[$field];
            }
        }
        $this->normalizeEmptyStringToNull($payload);

        return $payload;
    }

    protected function normalizeEmptyStringToNull(array &$payload): void
    {
        foreach ($payload as $k => $v) {
            if ($v === '') {
                $payload[$k] = null;
            }
        }
    }

    protected function applyCreatorForcedFieldsToPayload(array &$payload): void
    {
        $u = auth()->user();
        if (! $u) {
            return;
        }

        $force = $this->lockedFields('force_from_creator');

        foreach ($force as $f) {
            // timpa payload apapun (anti bypass)
            $payload[$f] = data_get($u, $f);
        }
    }

    protected function applyCreatorForcedFieldsToFormdata(): void
    {
        $this->applyCreatorForcedFieldsToPayload($this->formdata);
    }

    public function updated($propertyName): void
    {
        if (! str_starts_with($propertyName, 'formdata.')) {
            return;
        }
        $field = str_replace('formdata.', '', $propertyName);
        $this->customUpdatedTrigger($field);
        $this->autoRefreshDependentSelects($propertyName);
        $this->validateOnly($propertyName);
    }

    /**
     * Automatically detect and refresh dependent select2 dropdowns
     * based on depends_on configuration.
     */
    protected function autoRefreshDependentSelects(string $propertyName): void
    {
        $allFields = $this->flattenFieldDetails($this->field_details);

        foreach ($allFields as $fieldKey => $fieldConfig) {
            if (! in_array($fieldConfig['type'] ?? '', ['select', 'select2'], true) || empty($fieldConfig['depends_on'])) {
                continue;
            }

            $targetParentPath = $fieldConfig['depends_on'];  // e.g., 'informasi_bangunan.jenis_bangunan'
            $sectionKey = $fieldConfig['section_key'] ?? '';

            $isMatch = ("formdata.{$targetParentPath}" === $propertyName)
                || ($sectionKey && "formdata.{$sectionKey}.{$targetParentPath}" === $propertyName)
                || ($sectionKey && "formdata.{$sectionKey}.".basename(str_replace('.', '/', $targetParentPath)) === $propertyName);

            // ONLY refresh and wipe if the field that JUST changed is exactly the parent!
            if ($isMatch) {
                $options = $fieldConfig['data_select'] ?? ($fieldConfig['options'] ?? []);
                $parentValue = data_get($this, $propertyName);
                $newOptions = method_exists($this, 'resolveDependentFieldOptions')
                    ? $this->resolveDependentFieldOptions($options, $parentValue)
                    : ($parentValue ? ($options[$parentValue] ?? []) : []);

                // Build the dependent model path
                $dependentModelPath = $sectionKey ? "formdata.{$sectionKey}.{$fieldKey}" : "formdata.{$fieldKey}";

                $this->dispatch('refreshDynamicSelectbox2', model: $dependentModelPath, options: $newOptions, selectedValue: null);
                data_set($this, $dependentModelPath, null);
            }
        }
    }

    /**
     * Flatten nested field details recursively.
     */
    protected function flattenFieldDetails(array $fields): array
    {
        $flat = [];
        foreach ($fields as $key => $field) {
            $flat[$key] = $field;
            if (! empty($field['children'])) {
                $flat = array_merge($flat, $this->flattenFieldDetails($field['children']));
            }
        }

        return $flat;
    }

    /*
     * ===========================================================
     * Base64 to UploadedFile
     * ===========================================================
     */
    protected function convertBase64ToUploadedFile(string $base64): UploadedFile
    {
        if (! preg_match('/^data:(.*);base64,(.*)$/', $base64, $m)) {
            throw new \Exception('Format base64 tidak valid.');
        }

        $mimeType = $m[1];
        $base64Data = $m[2];

        $fileContent = base64_decode($base64Data);
        $extension = explode('/', $mimeType)[1] ?? 'tmp';
        $tempName = 'upload-'.time().'.'.$extension;

        Storage::disk('local')->put($tempName, $fileContent);
        $path = Storage::disk('local')->path($tempName);

        return new UploadedFile($path, $tempName, $mimeType, null, true);
    }

    /*
     * ===========================================================
     * Required by your flow: reset modal state
     * ===========================================================
     */

    #[On('openModal')]
    public function openModal($id = null, $id_modal = ''): void
    {
        if ($id_modal == '') {
            $this->alertMessageError('ID MODAL TIDAK DITEMUKAN');
        } else {
            $this->modals = $id_modal;
        }
        if (! $id) {
            // CREATE
            $this->ids = null;
            $this->formdata = [];
            $this->setFieldsData();
            $this->initializeFormData();
            $this->applyCreatorForcedFieldsToFormdata();
            $this->dispatch('select2:sync-values');
            if ($this->modals) {
                $this->dispatch('open-modal', targetId: $this->modals);
            }

            return;
        }
        // EDIT
        try {
            $this->ids = decrypt($id);
            $this->setFieldsData();
            $this->initializeFormData();
            $this->syncFormData();
            $this->applyCreatorForcedFieldsToFormdata();
            $this->dispatch('select2:sync-values');
            if ($this->modals) {
                $this->dispatch('open-modal', targetId: $this->modals);
            }
        } catch (\Throwable $th) {
            $this->alertMessageError('Payload Invalid / Tidak Cocok');
        }
    }

    #[On('TriggerWhenClosedModals')]
    public function TriggerWhenClosedModals(): void
    {
        $this->resetErrorBag();
        $this->resetValidation();

        $this->reset('formdata', 'ids', 'data');
    }

    private function currentUserRoleNames(): array
    {
        return auth()->user()?->getRoleNames()?->toArray() ?? [];
    }

    private function allowedTargetRoles(): array
    {
        $roles = $this->currentUserRoleNames();
        $map = $this->assignableRolesMap();

        // jika punya SUPER-ADMIN/ADMIN atau map berisi '*', langsung semua
        foreach ($roles as $r) {
            $allowed = $map[$r] ?? [];
            if (in_array('*', $allowed, true)) {
                return ['*'];
            }
        }

        // union
        $allowedAll = [];
        foreach ($roles as $r) {
            $allowedAll = array_merge($allowedAll, $map[$r] ?? []);
        }

        return array_values(array_unique($allowedAll));
    }

    #[Computed]
    public function assignableRoleOptions(): array
    {
        $allowed = $this->allowedTargetRoles();

        $q = Role::query()->where('guard_name', 'web')->orderBy('name');

        if (! in_array('*', $allowed, true)) {
            $q->whereIn('name', $allowed);
        }

        return $q
            ->get()
            ->map(fn ($r) => ['label' => $r->name, 'value' => $r->name])
            ->values()
            ->all();
    }

    private function assertRoleAssignable(string $roleName): void
    {
        $allowed = $this->allowedTargetRoles();

        if (in_array('*', $allowed, true)) {
            return;
        }

        if (! in_array($roleName, $allowed, true)) {
            abort(403, 'Role yang dipilih tidak diizinkan untuk role Anda.');
        }
    }

    /*
     * ===========================================================
     * Lock Policy
     * ===========================================================
     */

    protected function fieldLockPolicy(): array
    {
        $user = auth()->user();
        if (! $user) {
            return [
                'create' => [
                    'disable' => [],
                    'force_from_creator' => [],
                    'skip_validation' => [],
                    'unset_payload' => [],
                ],
                'edit' => [
                    'disable' => [],
                    'force_from_creator' => [],
                    'skip_validation' => [],
                    'unset_payload' => [],
                ],
            ];
        }
        $creatorRoles = $user->getRoleNames()->toArray();

        // SUPER-ADMIN / ADMIN → bebas
        $isPrivileged = count(array_intersect($creatorRoles, ['SUPER-ADMIN', 'ADMIN'])) > 0;

        $this->setScopeField();
        $scopeFields = [];
        if (! $isPrivileged) {
            foreach ($creatorRoles as $role) {
                if (isset($this->scopeRoleMap[$role])) {
                    $scopeFields = array_merge($scopeFields, $this->scopeRoleMap[$role]);
                }
            }
        }

        $scopeFields = array_values(array_unique($scopeFields));
        $editLockedAccount = $isPrivileged ? [] : $this->scopeLockMap;
        $editDisable = array_values(array_unique(
            array_merge($scopeFields, $editLockedAccount)
        ));

        return [
            'create' => [
                'disable' => $scopeFields,
                'force_from_creator' => $scopeFields,
                'skip_validation' => $scopeFields,
                'unset_payload' => [],
            ],
            'edit' => [
                'disable' => $editDisable,
                'force_from_creator' => $scopeFields,
                'skip_validation' => $editDisable,
                'unset_payload' => $editLockedAccount,
            ],
        ];
    }

    // autoFillSection, autoFillAll, and autoFillAndSubmit are provided by WithFormDinamisAutoFill trait.
    // Legacy helper fallback if needed:
    public function fakeValueForField(string $fieldName, ?string $type, $faker = null)
    {
        $faker = $faker ?: DynamicFormAutoFillService::getFaker();
        $detail = $this->field_details[$fieldName] ?? ['type' => $type, 'label' => $fieldName];

        return DynamicFormAutoFillService::generateValueForField($fieldName, $detail, $faker);
    }

    public function addRow($path)
    {
        $this->addRepeaterRow($path);
    }

    //
    public function addRepeaterRow($path)
    {
        $rows = data_get($this->formdata, $path);

        // 🔥 FIX: normalisasi awal
        if (! is_array($rows)) {
            $rows = [];
        }

        // 🔥 FIX: kalau kosong, jangan anggap sudah ada UI row
        if (empty($rows)) {
            $rows[] = [];
        } else {
            $rows[] = [];
        }

        data_set($this->formdata, $path, array_values($rows));

        $this->dispatch('reinitSelect2');

        // Auto-save draft setelah add row
        if (method_exists($this, 'saveDraft')) {
            $this->saveDraft();
        }
    }

    public function removeRepeaterRow($path, $index)
    {
        $rows = data_get($this->formdata, $path, []);

        if (! is_array($rows)) {
            return;
        }

        unset($rows[$index]);

        data_set($this->formdata, $path, array_values($rows));

        $this->dispatch('reinitSelect2');

        // Auto-save draft setelah remove row
        if (method_exists($this, 'saveDraft')) {
            $this->saveDraft();
        }
    }

    public function copyRepeaterRow($path, $index)
    {
        $rows = data_get($this->formdata, $path, []);

        if (! isset($rows[$index])) {
            return;
        }

        // 🔥 deep clone (hindari reference bug)
        $newRow = json_decode(json_encode($rows[$index]), true);

        $rows[] = $newRow;

        data_set($this->formdata, $path, array_values($rows));

        $this->dispatch('reinitSelect2');

        // Auto-save draft setelah copy row
        if (method_exists($this, 'saveDraft')) {
            $this->saveDraft();
        }
    }

    protected function buildNestedRules(array $fields, string $prefix = 'formdata'): array
    {
        $rules = [];

        foreach ($fields as $fieldName => $config) {
            $fieldPath = "{$prefix}.{$fieldName}";

            // jika repeater
            if (($config['type'] ?? null) === 'repeater') {
                $rules[$fieldPath] = ['array'];

                if (! empty($config['fields'])) {
                    $childPrefix = "{$fieldPath}.*";

                    $rules = array_merge(
                        $rules,
                        $this->buildNestedRules($config['fields'], $childPrefix)
                    );
                }

                continue;
            }

            $validationRules = $config['rules'] ?? [];

            if (is_string($validationRules)) {
                $validationRules = explode('|', $validationRules);
            }

            $rules[$fieldPath] = $validationRules;
        }

        return $rules;
    }

    public function addSectionRow($sectionName)
    {
        $this->formdata[$sectionName][] = [];

        if (method_exists($this, 'schemaSurvey')) {
            $this->formdata = $this->normalizeAnswersBySchema($this->formdata, $this->schemaSurvey());
        } elseif (method_exists($this, 'schemaForm')) {
            $this->formdata = $this->normalizeAnswersBySchema($this->formdata, $this->schemaForm());
        }

        $this->dispatch('reinitSelect2');

        // Auto-save draft setelah add section row
        if (method_exists($this, 'saveDraft')) {
            $this->saveDraft();
        }
    }

    public function removeSectionRow($sectionSlug, $index)
    {
        $rows = data_get($this->formdata, $sectionSlug, []);

        if (is_array($rows) && isset($rows[$index])) {
            unset($rows[$index]);
            data_set($this->formdata, $sectionSlug, array_values($rows));
        }

        $this->dispatch('reinitSelect2');

        // Auto-save draft setelah remove section row
        if (method_exists($this, 'saveDraft')) {
            $this->saveDraft();
        }
    }
}
