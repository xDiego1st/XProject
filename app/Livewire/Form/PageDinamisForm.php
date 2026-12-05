<?php

declare(strict_types=1);

namespace App\Livewire\Form;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\ConditionalLogicEvaluator;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Extensions\DynamicForms\Services\FormValidationCompiler;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormAnswer;
use App\Platform\Security\UrlSafetyValidator;
use App\Traits\DinamisForm\FormHelper;
use App\Traits\DinamisForm\WithDraftFormData;
use App\Traits\DinamisForm\WithFormDinamis;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class PageDinamisForm extends Component
{
    use FormHelper;
    use WithDraftFormData;
    use WithFormDinamis;

    #[Locked]
    public $slug;

    #[Locked]
    public ?int $editingSubmissionId = null;

    #[Locked]
    public ?int $draftSubmissionId = null;

    #[Locked]
    public ?int $pinnedVersionId = null;

    public array $scopeRoleMap = [];

    public array $scopeLockMap = [];

    public function render()
    {
        return view('livewire.form.page-dinamis-form', [
            'fields' => $this->fields,
            'field_details' => $this->field_details,
        ])->layout('layouts.base', [
            'title' => $this->schemaForm()->name ?? 'Formulir Dinamis',
        ]);
    }

    public function mount($slug, $id = null, $ids = null): void
    {
        $this->uniqueId = $this->id();
        $this->slug = $slug;
        $this->ids = $id ?? $ids;

        $form = $this->schemaForm();
        $this->setScopeField();

        if ($this->ids) {
            $submission = FormSubmission::query()
                ->with('version')
                ->where('form_id', $form->id)
                ->find($this->ids);

            if ($submission !== null) {
                if (auth()->check()) {
                    Gate::authorize('view', $submission);
                }

                $this->editingSubmissionId = (int) $submission->id;
                $this->pinnedVersionId = (int) $submission->form_version_id;
                $this->setFieldsData();

                $answers = is_array($submission->answers) ? $submission->answers : [];
                $this->formdata = $this->normalizeAnswersBySchema($answers, $form);
            } else {
                $formAnswer = FormAnswer::query()
                    ->where('form_id', $form->id)
                    ->findOrFail($this->ids);

                if (auth()->check()) {
                    Gate::authorize('view', $formAnswer);
                }

                $this->setFieldsData();
                $rawAnswers = is_array($formAnswer->answers)
                    ? $formAnswer->answers
                    : (json_decode((string) $formAnswer->answers, true) ?: []);
                $this->formdata = $this->decodeNestedJson($rawAnswers);
            }

            return;
        }

        $this->setFieldsData();

        // 1. Normalize formdata sesuai schema (init empty structure)
        $this->formdata = $this->normalizeAnswersBySchema(
            $this->formdata,
            $form
        );

        // 2. Restore DB draft if user has an existing draft submission for this form
        if (auth()->check()) {
            $dbDraft = FormSubmission::query()
                ->where('form_id', $form->id)
                ->where('submitted_by', auth()->id())
                ->where('is_draft', true)
                ->latest('id')
                ->first();

            if ($dbDraft !== null) {
                $this->draftSubmissionId = (int) $dbDraft->id;
                if (is_array($dbDraft->answers) && $dbDraft->answers !== []) {
                    $this->formdata = $this->deepMergeDraft($this->formdata, $dbDraft->answers);
                }
            }
        }

        // 3. Load cache draft (deep merge ke formdata yang sudah ada structure-nya)
        $this->loadDraft();

        // 4. Auto-fill data dari profile user (hanya isi field yang masih kosong)
        $this->formdata = $this->applyAutoFillLivewire($this->formdata, $form);
    }

    private function decodeNestedJson($data)
    {
        if (is_string($data)) {
            $decoded = json_decode($data, true);
            if (json_last_error() === JSON_ERROR_NONE) {
                return $this->decodeNestedJson($decoded);
            }

            return $data;
        }

        if (is_array($data)) {
            foreach ($data as $key => $value) {
                $data[$key] = $this->decodeNestedJson($value);
            }

            return $data;
        }

        return $data;
    }

    /*
     * ===============================================================
     *  Helper Livewire
     * ===============================================================
     */

    #[Computed]
    public function schemaForm()
    {
        return $this->schema_form((string) $this->slug);
    }

    private function setFieldsData(): void
    {
        $this->fields = [];
        $this->field_details = [];

        if ($this->pinnedVersionId !== null) {
            $version = FormVersion::query()->find($this->pinnedVersionId);
            if ($version !== null && is_array($version->schema_snapshot)) {
                $this->hydrateFieldsFromSnapshot($version->schema_snapshot);

                return;
            }
        }

        $schemaArr = $this->schemaForm()->toArray();
        foreach ($schemaArr['sections'] ?? [] as $section) {
            $sectionKey = Str::snake((string) ($section['title'] ?? ''));
            $sectionFields = [];

            foreach ($section['fields'] ?? [] as $field) {
                if (! is_null($field['parent_field_id'] ?? null)) {
                    continue;
                }

                $sectionFields[$field['field_key']] = $field['rules'];

                $detail = [
                    'field_key' => $field['field_key'],
                    'name' => $field['field_key'],
                    'label' => $field['input_name'],
                    'desc' => $field['input_desc'],
                    'placeholder' => $field['placeholder'] ?? null,
                    'type' => $field['input_type'],
                    'field_type' => $field['field_type'] ?? 'string',
                    'data_select' => $field['options'],
                    'class' => $this->parseLayoutConfig($field['layout_config'] ?? []),
                    'repeatable' => $field['is_repeatable'],
                    'rules' => $field['rules'] ?? null,
                    'display_conditions' => $field['display_conditions'] ?? null,
                    'custom_conditions' => $field['custom_conditions'] ?? null,
                    'section_key' => $sectionKey,
                    'depends_on' => $field['depends_on'] ?? null,
                    'minlength' => $field['minlength'] ?? null,
                    'maxlength' => $field['maxlength'] ?? null,
                    'min_rows' => $field['min_rows'] ?? null,
                    'max_rows' => $field['max_rows'] ?? null,
                    'is_sensitive' => (bool) ($field['is_sensitive'] ?? false),
                    'action_buttons' => $field['action_buttons'] ?? [],
                ];

                if (! empty($field['attributes'])) {
                    $detail = array_merge($detail, $field['attributes']);
                }

                if (! empty($field['children_recursive'])) {
                    $detail['children'] = $this->mapChildren($field['children_recursive'], $sectionKey);
                }

                $this->field_details[$field['field_key']] = $detail;
            }

            $this->fields[$section['title']] = [
                'description' => $section['description'],
                'fields' => $sectionFields,
                'repeatable' => $section['is_repeatable'] ?? false,
                'custom_conditions' => $section['custom_conditions'] ?? null,
            ];
        }
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function hydrateFieldsFromSnapshot(array $snapshot): void
    {
        foreach ((array) ($snapshot['sections'] ?? []) as $section) {
            if (! is_array($section)) {
                continue;
            }
            $title = (string) ($section['title'] ?? 'Bagian');
            $sectionKey = (string) ($section['key'] ?? Str::snake($title));
            $sectionFields = [];

            foreach ((array) ($section['fields'] ?? []) as $field) {
                if (! is_array($field) || empty($field['field_key'])) {
                    continue;
                }

                $key = (string) $field['field_key'];
                $sectionFields[$key] = $field['rules'] ?? null;

                $detail = [
                    'field_key' => $key,
                    'name' => $key,
                    'label' => $field['input_name'] ?? $key,
                    'desc' => $field['input_desc'] ?? null,
                    'placeholder' => $field['placeholder'] ?? null,
                    'type' => $field['input_type'] ?? 'text',
                    'field_type' => $field['field_type'] ?? 'string',
                    'data_select' => $field['options'] ?? [],
                    'class' => $this->parseLayoutConfig($field['layout_config'] ?? []),
                    'repeatable' => (bool) ($field['is_repeatable'] ?? false),
                    'rules' => $field['rules'] ?? null,
                    'custom_conditions' => $field['custom_conditions'] ?? null,
                    'section_key' => $sectionKey,
                    'depends_on' => $field['depends_on'] ?? null,
                    'min_rows' => $field['min_rows'] ?? null,
                    'max_rows' => $field['max_rows'] ?? null,
                    'is_sensitive' => (bool) ($field['is_sensitive'] ?? false),
                    'action_buttons' => $field['action_buttons'] ?? [],
                ];

                if (! empty($field['children']) && is_array($field['children'])) {
                    $detail['children'] = $this->mapSnapshotChildren($field['children'], $sectionKey);
                }

                $this->field_details[$key] = $detail;
            }

            $this->fields[$title] = [
                'description' => $section['description'] ?? '',
                'fields' => $sectionFields,
                'repeatable' => (bool) ($section['is_repeatable'] ?? false),
                'custom_conditions' => $section['custom_conditions'] ?? null,
            ];
        }
    }

    /**
     * @param  array<int, array<string, mixed>>  $children
     * @return array<string, array<string, mixed>>
     */
    private function mapSnapshotChildren(array $children, string $sectionKey): array
    {
        $result = [];
        foreach ($children as $child) {
            if (! is_array($child) || empty($child['field_key'])) {
                continue;
            }
            $key = (string) $child['field_key'];
            $item = [
                'field_key' => $key,
                'name' => $key,
                'label' => $child['input_name'] ?? $key,
                'desc' => $child['input_desc'] ?? null,
                'placeholder' => $child['placeholder'] ?? null,
                'type' => $child['input_type'] ?? 'text',
                'field_type' => $child['field_type'] ?? 'string',
                'data_select' => $child['options'] ?? [],
                'class' => $this->parseLayoutConfig($child['layout_config'] ?? []),
                'repeatable' => (bool) ($child['is_repeatable'] ?? false),
                'rules' => $child['rules'] ?? null,
                'custom_conditions' => $child['custom_conditions'] ?? null,
                'section_key' => $sectionKey,
                'depends_on' => $child['depends_on'] ?? null,
                'min_rows' => $child['min_rows'] ?? null,
                'max_rows' => $child['max_rows'] ?? null,
                'action_buttons' => $child['action_buttons'] ?? [],
            ];

            if (! empty($child['children']) && is_array($child['children'])) {
                $item['children'] = $this->mapSnapshotChildren($child['children'], $sectionKey);
            }

            $this->field_details[$key] = $item;
            $result[$key] = $item;
        }

        return $result;
    }

    protected function rules(): array
    {
        return $this->buildSchemaRules();
    }

    private function mapChildren(array $children, string $sectionKey): array
    {
        $result = [];

        foreach ($children as $child) {
            $item = [
                'field_key' => $child['field_key'],
                'name' => $child['field_key'],
                'label' => $child['input_name'],
                'desc' => $child['input_desc'],
                'placeholder' => $child['placeholder'] ?? null,
                'type' => $child['input_type'],
                'field_type' => $child['field_type'] ?? 'string',
                'data_select' => $child['options'],
                'class' => $this->parseLayoutConfig($child['layout_config'] ?? []),
                'repeatable' => $child['is_repeatable'],
                'rules' => $child['rules'],
                'display_conditions' => $child['display_conditions'] ?? null,
                'section_key' => $sectionKey,
                'depends_on' => $child['depends_on'] ?? null,
                'minlength' => $child['minlength'] ?? null,
                'maxlength' => $child['maxlength'] ?? null,
                'min_rows' => $child['min_rows'] ?? null,
                'max_rows' => $child['max_rows'] ?? null,
                'custom_conditions' => $child['custom_conditions'] ?? null,
                'action_buttons' => $child['action_buttons'] ?? [],
            ];

            if (! empty($child['attributes'])) {
                $item = array_merge($item, $child['attributes']);
            }

            if (! empty($child['children_recursive'])) {
                $item['children'] = $this->mapChildren($child['children_recursive'], $sectionKey);
            }

            $this->field_details[$child['field_key']] = $item;
            $result[$child['field_key']] = $item;
        }

        return $result;
    }

    private function prefixFormDataRules(array $rules): array
    {
        $prefixed = [];

        foreach ($rules as $key => $rule) {
            $key = str_starts_with($key, 'formdata.')
                ? $key
                : "formdata.{$key}";

            $ruleArray = is_array($rule)
                ? $rule
                : explode('|', (string) $rule);

            $value = data_get($this, $key);
            if (is_string($value) && (str_starts_with($value, 'data:image') || filter_var($value, FILTER_VALIDATE_URL) || str_starts_with($value, '/'))) {
                $ruleArray = array_filter($ruleArray, function ($r) {
                    return ! str_starts_with((string) $r, 'mimes:')
                        && ! str_starts_with((string) $r, 'max:')
                        && $r !== 'image'
                        && $r !== 'file';
                });
                if (! in_array('string', $ruleArray, true)) {
                    $ruleArray[] = 'string';
                }
            }

            $ruleArray = array_map(function ($r) {
                return $this->prefixDependentRule((string) $r);
            }, $ruleArray);

            $prefixed[$key] = $ruleArray;
        }

        return $prefixed;
    }

    private function prefixDependentRule(string $rule): string
    {
        $patterns = [
            'required_if',
            'required_with',
            'required_without',
            'required_unless',
        ];

        foreach ($patterns as $pattern) {
            if (str_starts_with($rule, $pattern.':')) {
                $parts = explode(':', $rule, 2);
                $params = explode(',', $parts[1]);

                if (! str_starts_with($params[0], 'formdata.')) {
                    $params[0] = 'formdata.'.$params[0];
                }

                return $pattern.':'.implode(',', $params);
            }
        }

        return $rule;
    }

    #[Computed]
    private function buildSchemaRules(): array
    {
        $isUpdate = ! empty($this->ids);
        $payload = $this->formdata ?? [];
        [$rules, $photoFields] = $this->buildDynamicRules($this->schemaForm(), $payload, request(), $isUpdate);

        $rules = $this->removeHiddenRulesAndPayload($rules, $payload);

        return $this->prefixFormDataRules($rules);
    }

    public function saveSubmissionDraft(): void
    {
        $this->saveDraft();

        $form = $this->schemaForm();
        $hasVersion = $form->current_published_version_id !== null
            || FormVersion::query()->where('form_id', $form->id)->exists();

        if (! $hasVersion) {
            $this->dispatch('toastMagic', status: 'info', title: 'Draft Disimpan Lokal', message: 'Draft tersimpan di cache sesi.');

            return;
        }

        $existing = $this->draftSubmissionId !== null
            ? FormSubmission::query()->where('form_id', $form->id)->find($this->draftSubmissionId)
            : null;

        if ($existing !== null && auth()->check()) {
            Gate::authorize('update', $existing);
        }

        $saved = app(FormSubmissionService::class)->saveDraft(
            $form,
            $this->formdata,
            auth()->user(),
            $existing
        );
        $this->draftSubmissionId = (int) $saved->id;

        $this->dispatch('toastMagic', status: 'success', title: 'Draft Tersimpan', message: "Draft ({$saved->reference_number}) berhasil disimpan ke basis data.");
    }

    public function submitAnswer(array $data, array $photoFields)
    {
        $user = auth()->user();
        $form = $this->schemaForm();

        $hasVersion = $this->editingSubmissionId !== null
            || $form->current_published_version_id !== null
            || FormVersion::query()->where('form_id', $form->id)->exists();

        if ($hasVersion) {
            return $this->submitToFormSubmission($form, $data, $photoFields, $user);
        }

        return DB::transaction(function () use ($form, $user, $data, $photoFields) {
            foreach ($photoFields as $f) {
                Arr::forget($data, $f);
            }

            foreach ($form->sections as $section) {
                $sectionKey = $section->slug ?? Str::snake((string) $section->title);
                if ($section->is_repeatable && empty($data[$sectionKey])) {
                    unset($data[$sectionKey]);
                }
            }

            if ($this->ids) {
                $answer = FormAnswer::query()->findOrFail($this->ids);
                if ($user !== null) {
                    Gate::authorize('update', $answer);
                }

                $updatedAnswers = $this->processLivewireUploads($answer, $data, $photoFields);

                $answer->update([
                    'answers' => json_encode($updatedAnswers, JSON_UNESCAPED_UNICODE),
                ]);
                $this->dispatch($this->slug.'-saved');

                return;
            }

            $answer = FormAnswer::query()->create([
                'form_id' => $form->id,
                'answers' => json_encode($data, JSON_UNESCAPED_UNICODE),
                'created_by' => $user?->id,
            ]);

            $updatedAnswers = $this->processLivewireUploads($answer, $data, $photoFields);

            $answer->update([
                'answers' => json_encode($updatedAnswers, JSON_UNESCAPED_UNICODE),
            ]);

            $this->reset('formdata');
            $this->dispatch('clear-select2');
            $this->clearDraft();
            $this->dispatch('refresh-table');
            $this->dispatch($this->slug.'-saved', $answer->refresh());
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: 'Data berhasil disimpan.');
        });
    }

    private function submitToFormSubmission(Form $form, array $data, array $photoFields, mixed $user): void
    {
        $submissionService = app(FormSubmissionService::class);

        foreach ($photoFields as $f) {
            $current = data_get($data, $f);
            if ($current instanceof TemporaryUploadedFile) {
                Arr::forget($data, $f);
            }
        }

        if ($this->editingSubmissionId !== null) {
            $existing = FormSubmission::query()
                ->where('form_id', $form->id)
                ->findOrFail($this->editingSubmissionId);

            if ($user !== null) {
                Gate::authorize('update', $existing);
            }

            $submission = $submissionService->resubmit($existing, $data);
            $updatedAnswers = $this->processLivewireUploads($submission, $submission->answers ?? $data, $photoFields, 'submission_uploads');
            if ($updatedAnswers !== ($submission->answers ?? [])) {
                $submission->forceFill(['answers' => $updatedAnswers])->save();
            }

            $this->dispatch($this->slug.'-saved', $submission->refresh());
            $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: "Pengajuan {$submission->reference_number} berhasil diperbarui.");

            return;
        }

        $draft = $this->draftSubmissionId !== null
            ? FormSubmission::query()->where('form_id', $form->id)->find($this->draftSubmissionId)
            : null;

        if ($user !== null) {
            Gate::authorize('create', FormSubmission::class);
        }

        $submission = $submissionService->submit($form, $data, $user, $draft);
        $updatedAnswers = $this->processLivewireUploads($submission, $submission->answers ?? $data, $photoFields, 'submission_uploads');
        if ($updatedAnswers !== ($submission->answers ?? [])) {
            $submission->forceFill(['answers' => $updatedAnswers])->save();
        }

        $this->draftSubmissionId = null;
        $this->reset('formdata');
        $this->dispatch('clear-select2');
        $this->clearDraft();
        $this->dispatch('refresh-table');
        $this->dispatch($this->slug.'-saved', $submission->refresh());
        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: "Pengajuan berhasil dikirim ({$submission->reference_number}).");
    }

    private function processLivewireUploads($model, array $answers, array $photoFields, string $collection = 'form_uploads'): array
    {
        foreach ($photoFields as $path) {
            $val = data_get($this->formdata, $path);
            if (! $val) {
                continue;
            }

            $urls = [];
            $files = is_array($val) ? $val : [$val];

            foreach ($files as $fileData) {
                $file = null;
                if (is_string($fileData) && str_starts_with($fileData, 'data:')) {
                    $file = $this->convertBase64ToUploadedFile($fileData);
                } elseif ($fileData instanceof TemporaryUploadedFile) {
                    $file = $fileData;
                }

                if ($file) {
                    $filename = Str::slug(str_replace('.', '_', $path))
                        .'_'.now()->timestamp
                        .'.'.$file->getClientOriginalExtension();

                    $media = $model
                        ->addMedia($file)
                        ->usingName($filename)
                        ->usingFileName($filename)
                        ->withCustomProperties([
                            'field' => $path,
                        ])
                        ->toMediaCollection($collection);

                    $urls[] = $media->getFullUrl();
                } elseif (is_string($fileData) && filter_var($fileData, FILTER_VALIDATE_URL)) {
                    $urls[] = $fileData;
                }
            }

            if (count($urls) > 0) {
                Arr::set($answers, $path, count($urls) === 1 ? $urls[0] : $urls);
            }
        }

        return $answers;
    }

    /*
     * ===============================================================
     *  Dinamis Form Helper
     * ===============================================================
     */

    protected function fieldLockPolicy(): array
    {
        return [
            'create' => [
                'disable' => [],
                'hide' => [],
            ],
            'edit' => [
                'disable' => [],
                'hide' => [],
            ],
        ];
    }

    private function setScopeField(): void
    {
        $this->scopeRoleMap = [];
        $this->scopeLockMap = [];
    }

    public function customUpdatedTrigger($field): void
    {
        $this->saveDraft();
    }

    private function removeHiddenRulesAndPayload(array $rules, array &$payload): array
    {
        $filteredRules = [];
        foreach ($rules as $key => $rule) {
            $parts = explode('.', $key);
            $sectionSlug = $parts[0];
            $isHidden = false;

            if (method_exists($this, 'shouldDisplaySection') && ! $this->shouldDisplaySection($sectionSlug)) {
                $isHidden = true;
            } else {
                $fieldName = end($parts);
                $modelPath = 'formdata.'.$key;
                if (method_exists($this, 'shouldDisplayField') && ! $this->shouldDisplayField($fieldName, $modelPath)) {
                    $isHidden = true;
                }
            }

            if (! $isHidden) {
                $filteredRules[$key] = $rule;
            } else {
                Arr::forget($payload, $key);
            }
        }

        return $filteredRules;
    }

    protected function refreshDinamisSelectBox($targetField, $optionsField): void
    {
        $value = data_get($this->formdata, $targetField);
        $options = data_get($this->field_details, "{$optionsField}.{$value}", []);

        $this->dispatch(
            'refreshDynamicSelectbox2',
            model: $targetField,
            options: $options,
            selectedValue: null
        );
    }

    protected function applyAutoFillLivewire(array $payload, $form): array
    {
        $user = auth()->user();
        if (! $user) {
            return $payload;
        }

        $fieldSectionMap = [];
        foreach ($form->sections as $section) {
            $sectionKey = $section->slug ?? Str::snake((string) $section->title);
            foreach ($section->fields as $field) {
                $fieldSectionMap[$field->field_key] = $sectionKey;
            }
        }

        $map = $this->getUserAutoFillMapForForm($form);
        if (! empty($map)) {
            foreach ($map as $payloadKey => $userKey) {
                $sectionKey = $fieldSectionMap[$payloadKey] ?? null;
                if (! $sectionKey) {
                    continue;
                }

                $path = "{$sectionKey}.{$payloadKey}";
                $currentVal = data_get($payload, $path);

                if ($currentVal === null || $currentVal === '') {
                    $val = data_get($user, $userKey);
                    if (! is_null($val) && $val !== '') {
                        data_set($payload, $path, $val);
                    }
                }
            }
        }

        return $payload;
    }

    public function submit(): void
    {
        try {
            $form = $this->schemaForm();
            $hasVersion = $this->editingSubmissionId !== null
                || $form->current_published_version_id !== null
                || FormVersion::query()->where('form_id', $form->id)->exists();

            if ($hasVersion) {
                $version = $this->pinnedVersionId
                    ? FormVersion::query()->findOrFail($this->pinnedVersionId)
                    : ($form->publishedVersion ?? FormVersion::query()->where('form_id', $form->id)->orderByDesc('version_number')->firstOrFail());

                app(FormValidationCompiler::class)->compileAndValidate(
                    schemaSource: $version,
                    payload: $this->formdata,
                    formId: (int) $form->id,
                    ignoreSubmissionId: $this->editingSubmissionId,
                );
            } else {
                $this->validate();
            }
        } catch (ValidationException $e) {
            $this->handleValidationFailure($e);
            throw $e;
        }

        $this->alertEvent(
            'warning',
            'Konfirmasi Data',
            'Apakah kamu yakin data yang kamu masukkan sudah benar dan siap untuk disimpan? Pastikan semua informasi sudah lengkap dan valid.',
            'confirmedActionFormAnswer',
            []
        );
    }

    #[On('confirmedActionFormAnswer')]
    public function onSave()
    {
        $form = $this->schemaForm();
        $req = request();

        $payload = $this->applyAutoFillLivewire($this->formdata, $form);
        $this->formdata = $payload;

        $payload = $this->normalizeAnswersBySchema($payload, $form);

        $hasVersion = $this->editingSubmissionId !== null
            || $form->current_published_version_id !== null
            || FormVersion::query()->where('form_id', $form->id)->exists();

        if ($hasVersion) {
            $version = $this->pinnedVersionId
                ? FormVersion::query()->findOrFail($this->pinnedVersionId)
                : ($form->publishedVersion ?? FormVersion::query()->where('form_id', $form->id)->orderByDesc('version_number')->firstOrFail());

            try {
                $validated = app(FormValidationCompiler::class)->compileAndValidate(
                    schemaSource: $version,
                    payload: $payload,
                    formId: (int) $form->id,
                    ignoreSubmissionId: $this->editingSubmissionId,
                );
            } catch (ValidationException $e) {
                $this->setErrorBag($e->validator->errors());
                $this->handleValidationFailure($e);

                return null;
            }

            $photoFields = $this->collectFileFieldPaths($version->schema_snapshot ?? [], $validated);

            return $this->submitAnswer($validated, $photoFields);
        }

        $isUpdate = ! empty($this->ids);
        [$rules, $photoFields] = $this->buildDynamicRules($form, $payload, $req, $isUpdate);

        foreach ($photoFields as $f) {
            $val = data_get($payload, $f);
            if (is_string($val) && (str_starts_with($val, 'data:image') || filter_var($val, FILTER_VALIDATE_URL))) {
                if (isset($rules[$f])) {
                    $ruleArray = is_array($rules[$f]) ? $rules[$f] : explode('|', (string) $rules[$f]);
                    $ruleArray = array_filter($ruleArray, function ($r) {
                        return ! str_starts_with((string) $r, 'mimes:')
                            && ! str_starts_with((string) $r, 'max:')
                            && $r !== 'image'
                            && $r !== 'file';
                    });
                    if (! in_array('string', $ruleArray, true)) {
                        $ruleArray[] = 'string';
                    }
                    $rules[$f] = array_values($ruleArray);
                }
            }
        }

        $rules = $this->removeHiddenRulesAndPayload($rules, $payload);

        $validator = Validator::make($payload, $rules);

        if ($validator->fails()) {
            $errors = $this->applyPrettyConditionalMessages(
                $validator->errors()->toArray(),
                $form
            );
            $flatErrors = collect($errors)
                ->flatten()
                ->filter()
                ->values()
                ->map(function ($err) {
                    $cleaned = preg_replace('/^[a-zA-Z0-9_\s]+\./', '', (string) $err);
                    $cleaned = str_ireplace(['formdata.', 'formdata '], '', (string) $cleaned);
                    $cleaned = str_replace('_', ' ', $cleaned);

                    return ucfirst(trim($cleaned));
                })->unique()->values();

            $maxShow = 5;
            $message = $flatErrors
                ->take($maxShow)
                ->map(fn ($err) => '• '.$err)
                ->implode("\n");

            if ($flatErrors->count() > $maxShow) {
                $message .= "\n• ... dan ".($flatErrors->count() - $maxShow).' kolom lainnya';
            }

            $this->setErrorBag($validator->errors());

            $this->dispatch(
                'toastMagic',
                status: 'error',
                title: 'Validasi Gagal',
                message: $message,
                options: [
                    'showCloseBtn' => true,
                ],
            );
            $this->dispatch('scroll-to-validation-error', errors: array_keys($validator->errors()->toArray()));

            return null;
        }

        $data = $validator->validated();

        foreach ($form->sections as $section) {
            $sectionKey = $section->slug ?? Str::snake((string) $section->title);
            if ($section->is_repeatable && empty($data[$sectionKey])) {
                unset($data[$sectionKey]);
            }
        }

        return $this->submitAnswer($data, $photoFields);
    }

    /**
     * Collect all action buttons explicitly configured in the persisted form schema.
     *
     * @return array<int, array<string, mixed>>
     */
    protected function registeredSchemaActionButtons(): array
    {
        $form = $this->schemaForm();
        $buttons = [];

        foreach ($form->sections ?? [] as $section) {
            foreach ($section->fields ?? [] as $field) {
                if (is_array($field->action_buttons)) {
                    foreach ($field->action_buttons as $btn) {
                        if (is_array($btn)) {
                            $buttons[] = $btn;
                        }
                    }
                }
                foreach ($field->children ?? [] as $child) {
                    if (is_array($child->action_buttons)) {
                        foreach ($child->action_buttons as $btn) {
                            if (is_array($btn)) {
                                $buttons[] = $btn;
                            }
                        }
                    }
                }
            }
        }

        return $buttons;
    }

    /**
     * Generic Method for Dynamic API-driven Field Actions.
     * Enforces strict schema allowlisting and SSRF validation (never leaks session cookies to external hosts).
     */
    public function executeFieldAction(string $url, string $method, string $actionType, string $targetField, array $params = [], string $model = '')
    {
        $slug = (string) ($this->slug ?: ($this->schemaForm()->slug ?? ''));
        $normalizedMethod = strtoupper(trim($method));
        if (! in_array($normalizedMethod, ['GET', 'POST'], true)) {
            abort(403, 'Metode aksi field tidak diizinkan.');
        }

        // Strict allowlist: action MUST be defined in the persisted form schema (prevents client-controlled SSRF)
        $matchedAction = null;
        foreach ($this->registeredSchemaActionButtons() as $configured) {
            $configuredUrl = (string) ($configured['url'] ?? '');
            $configuredMethod = strtoupper((string) ($configured['method'] ?? 'GET'));
            $configuredType = (string) ($configured['action_type'] ?? 'fill_input');

            $resolvedConfigured = str_replace('{slug}', $slug, $configuredUrl);
            $resolvedIncoming = str_replace('{slug}', $slug, $url);

            if ($configuredUrl !== ''
                && ($url === $configuredUrl || $resolvedIncoming === $resolvedConfigured)
                && $normalizedMethod === $configuredMethod
                && $actionType === $configuredType
            ) {
                $matchedAction = $configured;
                break;
            }
        }

        if ($matchedAction === null) {
            abort(403, 'Aksi field tidak terdaftar dalam skema formulir.');
        }

        // Use authoritative URL, method, action_type, and params from the persisted schema
        $authoritativeUrl = str_replace('{slug}', $slug, (string) ($matchedAction['url'] ?? ''));
        $authoritativeMethod = strtoupper((string) ($matchedAction['method'] ?? 'GET'));
        $authoritativeType = (string) ($matchedAction['action_type'] ?? 'fill_input');
        $authoritativeParams = is_array($matchedAction['params'] ?? null) ? $matchedAction['params'] : [];
        $authoritativeTarget = (string) ($matchedAction['target_field'] ?? $targetField);

        $isInternal = false;
        if (str_starts_with($authoritativeUrl, '/') && ! str_starts_with($authoritativeUrl, '//')) {
            $resolvedUrl = url($authoritativeUrl);
            if (! UrlSafetyValidator::isInternalSafeUrl($resolvedUrl)) {
                abort(403, 'URL aksi internal tidak valid.');
            }
            $isInternal = true;
        } elseif (UrlSafetyValidator::isInternalSafeUrl($authoritativeUrl)) {
            $resolvedUrl = $authoritativeUrl;
            $isInternal = true;
        } else {
            if (! UrlSafetyValidator::isSafeExternalUrl($authoritativeUrl)) {
                abort(403, 'URL aksi eksternal diblokir oleh kebijakan keamanan SSRF.');
            }
            $resolvedUrl = $authoritativeUrl;
        }

        $payload = [];
        foreach ($authoritativeParams as $param) {
            $key = $param['key'] ?? null;
            $sourceField = $param['source_field'] ?? null;
            if (is_string($key) && $key !== '' && is_string($sourceField) && $sourceField !== '') {
                $cleanPath = str_replace('formdata.', '', $sourceField);
                $payload[$key] = data_get($this->formdata, $cleanPath);
            }
        }

        try {
            $http = Http::timeout(10)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders([
                    'Accept' => 'application/json',
                ]);

            // Attach session cookies ONLY to strictly validated same-origin internal endpoints
            if ($isInternal) {
                $http = $http->withCookies(request()->cookies->all(), request()->getHost());
            }

            $response = $authoritativeMethod === 'POST'
                ? $http->post($resolvedUrl, $payload)
                : $http->get($resolvedUrl, $payload);

            $result = $response->json();

            if ($response->successful()) {
                if ($authoritativeType === 'fill_input') {
                    $value = is_array($result) ? ($result['data'] ?? $result['value'] ?? null) : null;

                    if ($value !== null) {
                        $keyPath = trim(str_replace('formdata.', '', $model));
                        if ($keyPath === '' && $authoritativeTarget !== '') {
                            $keyPath = trim(str_replace('formdata.', '', $authoritativeTarget));
                        }

                        if ($keyPath === '' || ! preg_match('/^[a-zA-Z0-9_.\-]+$/', $keyPath) || str_contains($keyPath, '..')) {
                            $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: 'Target field tidak valid.');

                            return;
                        }

                        data_set($this, 'formdata.'.$keyPath, $value);
                        $this->saveDraft();

                        $this->dispatch('toastMagic', status: 'success', title: 'Berhasil', message: $result['message'] ?? 'Data berhasil diproses.');
                    } else {
                        $this->dispatch('toastMagic', status: 'warning', title: 'Perhatian', message: 'API tidak mengembalikan format data (value) yang sesuai.');
                    }
                } elseif ($authoritativeType === 'show_alert') {
                    $this->dispatch('toastMagic', status: 'success', title: 'Informasi', message: $result['message'] ?? 'Berhasil diproses.');
                }
            } else {
                $this->dispatch('toastMagic', status: 'error', title: 'Gagal', message: (is_array($result) ? ($result['message'] ?? null) : null) ?? 'Terjadi kesalahan pada API.');
            }
        } catch (\Throwable $e) {
            report($e);
            $msg = config('app.debug') ? 'Koneksi API gagal: '.$e->getMessage() : 'Koneksi API gagal. Silakan coba lagi nanti.';
            $this->dispatch('toastMagic', status: 'error', title: 'Error', message: $msg);
        }
    }

    /**
     * Override `isFieldDisabled` to also evaluate `enable`/`disable` ConditionalLogicEvaluator rules.
     */
    public function isFieldDisabled(string $fieldName): bool
    {
        if (in_array($fieldName, $this->lockedFields('disable'), true)) {
            return true;
        }

        $conditions = data_get($this->field_details, "{$fieldName}.custom_conditions");
        if (! empty($conditions) && is_array($conditions)) {
            $state = app(ConditionalLogicEvaluator::class)->evaluate($conditions, $this->formdata);

            return ! $state['enabled'];
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $validated
     * @return array<int, string>
     */
    private function collectFileFieldPaths(array $snapshot, array $validated): array
    {
        $paths = [];
        foreach ((array) ($snapshot['sections'] ?? []) as $sec) {
            $sectionKey = (string) ($sec['key'] ?? Str::snake((string) ($sec['title'] ?? '')));
            foreach ((array) ($sec['fields'] ?? []) as $fld) {
                $type = (string) ($fld['input_type'] ?? 'text');
                $key = (string) ($fld['field_key'] ?? '');
                if ($key !== '' && CoreFieldCatalog::isFileType($type)) {
                    if ($sectionKey !== '' && array_key_exists($sectionKey, $validated)) {
                        $paths[] = "{$sectionKey}.{$key}";
                    } else {
                        $paths[] = $key;
                    }
                }
            }
        }

        return $paths;
    }
}
