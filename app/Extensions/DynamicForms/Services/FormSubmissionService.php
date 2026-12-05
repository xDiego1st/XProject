<?php

declare(strict_types=1);

namespace App\Extensions\DynamicForms\Services;

use App\Extensions\DynamicForms\FieldTypes\CoreFieldCatalog;
use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormSubmissionValue;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\Workflow\Models\WorkflowDefinition;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Models\DinamisForm\Form;
use App\Models\User;
use App\Platform\Security\EncryptedFieldService;
use App\Services\StatusRegistry;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class FormSubmissionService
{
    private ?bool $workflowTablesReady = null;

    public function __construct(
        private readonly FormValidationCompiler $validationCompiler,
        private readonly EncryptedFieldService $encryptedFieldService,
    ) {}

    /**
     * Save or update a draft submission without enforcing final `required` constraints.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function saveDraft(
        Form $form,
        array $payload,
        ?User $actor = null,
        ?FormSubmission $existing = null,
    ): FormSubmission {
        $version = $existing?->version ?? $this->resolveTargetVersion($form);

        return DB::transaction(function () use ($form, $version, $payload, $actor, $existing): FormSubmission {
            if ($existing !== null) {
                $existing->forceFill([
                    'answers' => $payload,
                    'is_draft' => true,
                    'submitted_at' => null,
                ])->save();

                $existing->setRelation('version', $version);

                return $existing;
            }

            return FormSubmission::query()->create([
                'reference_number' => $this->generateReferenceNumber($form),
                'form_id' => $form->id,
                'form_version_id' => $version->id,
                'submitted_by' => $actor?->id,
                'is_draft' => true,
                'answers' => $payload,
                'submitted_at' => null,
            ]);
        });
    }

    /**
     * Validate payload against the pinned FormVersion (published version for new submissions,
     * or draft/historical version for existing submissions), store answers JSON, and project
     * searchable fields into `form_submission_values`.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function submit(
        Form $form,
        array $payload,
        ?User $actor = null,
        ?FormSubmission $draft = null,
        bool $encryptSensitive = true,
    ): FormSubmission {
        $version = $this->resolveSubmissionVersion($form, $draft);

        $validated = $this->validationCompiler->compileAndValidate(
            schemaSource: $version,
            payload: $payload,
            formId: (int) $form->id,
            ignoreSubmissionId: $draft?->id,
        );

        $snapshot = is_array($version->schema_snapshot) ? $version->schema_snapshot : [];
        $storedAnswers = $encryptSensitive
            ? $this->encryptSensitiveValues($snapshot, $validated, $form)
            : $validated;

        $submission = DB::transaction(function () use ($form, $version, $actor, $draft, $storedAnswers, $validated, $snapshot): FormSubmission {
            if ($draft !== null) {
                $draft->forceFill([
                    'form_version_id' => $version->id,
                    'submitted_by' => $draft->submitted_by ?? $actor?->id,
                    'is_draft' => false,
                    'answers' => $storedAnswers,
                    'submitted_at' => $draft->submitted_at ?? now(),
                ])->save();

                $submission = $draft;
            } else {
                $submission = FormSubmission::query()->create([
                    'reference_number' => $this->generateReferenceNumber($form),
                    'form_id' => $form->id,
                    'form_version_id' => $version->id,
                    'submitted_by' => $actor?->id,
                    'is_draft' => false,
                    'answers' => $storedAnswers,
                    'submitted_at' => now(),
                ]);
            }

            $insertedCount = $this->syncIndexedValuesInternal($submission, $snapshot, $validated, $draft !== null);
            $submission->setRelation('version', $version);
            $submission->setRelation('form', $form);

            if ($insertedCount > 0) {
                $submission->load('values');
            } else {
                $submission->setRelation('values', new EloquentCollection);
            }

            return $submission;
        });

        // Automatically initialize SOP workflow state if this form has configured Service SOP statuses
        if (! $submission->is_draft && class_exists(WorkflowEngineService::class) && app()->bound(WorkflowEngineService::class)) {
            $statusRegistry = app(StatusRegistry::class);
            if ($statusRegistry->hasFormStatuses((int) $form->id)) {
                $engine = app(WorkflowEngineService::class);
                if ($engine->isEnabled($actor) && $this->hasWorkflowTables($engine)) {
                    $def = $this->ensureSyncedSopDefinition((int) $form->id, $actor, $engine, $statusRegistry);
                    if ($def !== null) {
                        $engine->initialize($submission, $def, $actor, 'Pengajuan baru diterima sesuai Alur SOP Layanan.');
                    }
                }
            }
        }

        return $submission;
    }

    /**
     * Validate a payload strictly against a historical submission's pinned FormVersion snapshot.
     *
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validateAgainstHistoricalVersion(FormSubmission $submission, array $payload): array
    {
        $version = $submission->version ?? FormVersion::query()->findOrFail($submission->form_version_id);

        return $this->validationCompiler->compileAndValidate(
            schemaSource: $version,
            payload: $payload,
            formId: (int) $submission->form_id,
            ignoreSubmissionId: (int) $submission->id,
        );
    }

    /**
     * Resubmit / update an existing submission against its pinned historical FormVersion.
     *
     * @param  array<string, mixed>  $payload
     *
     * @throws ValidationException
     */
    public function resubmit(
        FormSubmission $submission,
        array $payload,
        bool $encryptSensitive = true,
    ): FormSubmission {
        $version = $submission->version ?? FormVersion::query()->findOrFail($submission->form_version_id);
        $submission->setRelation('version', $version);
        $validated = $this->validationCompiler->compileAndValidate(
            schemaSource: $version,
            payload: $payload,
            formId: (int) $submission->form_id,
            ignoreSubmissionId: (int) $submission->id,
        );
        $snapshot = is_array($version->schema_snapshot) ? $version->schema_snapshot : [];
        $storedAnswers = ($encryptSensitive && $this->hasSensitiveFields($snapshot))
            ? $this->encryptSensitiveValues($snapshot, $validated, $submission->form)
            : $validated;

        $updated = DB::transaction(function () use ($submission, $version, $storedAnswers, $validated, $snapshot): FormSubmission {
            $submission->forceFill([
                'is_draft' => false,
                'answers' => $storedAnswers,
                'submitted_at' => $submission->submitted_at ?? now(),
            ])->save();

            $insertedCount = $this->syncIndexedValuesInternal($submission, $snapshot, $validated, true);
            $submission->setRelation('version', $version);

            if ($insertedCount > 0) {
                $submission->load('values');
            } else {
                $submission->setRelation('values', new EloquentCollection);
            }

            return $submission;
        });

        // When resubmitting from a revision-enabled SOP status, automatically return into active processing
        if (class_exists(WorkflowEngineService::class) && app()->bound(WorkflowEngineService::class)) {
            $engine = app(WorkflowEngineService::class);
            $state = $updated->workflowState();
            $currentStatus = $state?->currentStatus;

            if ($state !== null && $currentStatus !== null && (bool) ($currentStatus->allow_revision ?? false)) {
                $actor = auth()->user();
                if (! $actor instanceof User && $updated->submitted_by !== null) {
                    $actor = User::query()->find($updated->submitted_by);
                }

                if ($actor instanceof User && $engine->isEnabled($actor)) {
                    $nextTransition = $currentStatus->outgoingTransitions()
                        ->with('toStatus')
                        ->where('is_rejection', false)
                        ->get()
                        ->sortBy(static fn ($t): array => [
                            (bool) ($t->toStatus?->is_initial ?? false) ? 0 : 1,
                            (int) ($t->toStatus?->sort_order ?? 999),
                            (int) $t->sort_order,
                        ])
                        ->first();

                    if ($nextTransition !== null) {
                        try {
                            $engine->transition(
                                $updated,
                                $nextTransition,
                                $actor,
                                'Berkas diperbaiki dan diajukan ulang oleh pemohon.'
                            );
                        } catch (\Throwable) {
                            // Keep resubmitted payload persisted even if workflow guard declines
                        }
                    }
                }
            }
        }

        return $updated;
    }

    /**
     * Reveal an encrypted sensitive field value for an authorized user (with audit trail).
     *
     * @throws AuthorizationException
     */
    public function revealSensitiveField(FormSubmission $submission, string $fieldKey, User $actor): mixed
    {
        $rawValue = $this->extractFirstFieldValue($submission->answers ?? [], $fieldKey);
        if (! is_string($rawValue) || ! $this->encryptedFieldService->isEncrypted($rawValue)) {
            if (! $this->encryptedFieldService->canReveal($actor)) {
                throw new AuthorizationException('Anda tidak memiliki izin security.sensitive.reveal untuk membuka data sensitif.');
            }

            return $rawValue;
        }

        return $this->encryptedFieldService->revealForUser(
            user: $actor,
            ciphertext: $rawValue,
            domain: 'form_'.$submission->form_id,
            context: [
                'subject_type' => FormSubmission::class,
                'subject_id' => (string) $submission->id,
                'field' => $fieldKey,
            ],
        );
    }

    /**
     * Project searchable fields from validated answers into `form_submission_values`.
     *
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $answers
     */
    public function syncIndexedValues(FormSubmission $submission, array $snapshot, array $answers): void
    {
        $this->syncIndexedValuesInternal($submission, $snapshot, $answers, true);
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $answers
     */
    private function syncIndexedValuesInternal(
        FormSubmission $submission,
        array $snapshot,
        array $answers,
        bool $deleteExisting,
    ): int {
        if ($deleteExisting) {
            FormSubmissionValue::query()->where('submission_id', $submission->id)->delete();
        }

        $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        $usesSectionNesting = $this->detectSectionNesting($sections, $answers);
        $rowsToInsert = [];
        $now = now();

        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $sectionKey = (string) ($section['key'] ?? Str::snake((string) ($section['title'] ?? '')));
            $isRepeatableSection = (bool) ($section['is_repeatable'] ?? false);
            $fields = is_array($section['fields'] ?? null) ? $section['fields'] : [];

            if ($usesSectionNesting && $isRepeatableSection) {
                $sectionRows = is_array($answers[$sectionKey] ?? null) ? $answers[$sectionKey] : [];
                foreach ($sectionRows as $rowData) {
                    if (is_array($rowData)) {
                        $this->collectIndexedRows($fields, $rowData, (int) $submission->id, (int) $submission->form_id, $rowsToInsert, $now);
                    }
                }
            } elseif ($usesSectionNesting) {
                $sectionData = is_array($answers[$sectionKey] ?? null) ? $answers[$sectionKey] : [];
                $this->collectIndexedRows($fields, $sectionData, (int) $submission->id, (int) $submission->form_id, $rowsToInsert, $now);
            } else {
                $this->collectIndexedRows($fields, $answers, (int) $submission->id, (int) $submission->form_id, $rowsToInsert, $now);
            }
        }

        if ($rowsToInsert !== []) {
            FormSubmissionValue::query()->insert($rowsToInsert);
        }

        return count($rowsToInsert);
    }

    private function hasWorkflowTables(WorkflowEngineService $engine): bool
    {
        if ($this->workflowTablesReady !== null) {
            return $this->workflowTablesReady;
        }

        $this->workflowTablesReady = $engine->hasTables();

        return $this->workflowTablesReady;
    }

    public function ensureSyncedSopDefinition(
        int $formId,
        ?User $actor = null,
        ?WorkflowEngineService $engine = null,
        ?StatusRegistry $statusRegistry = null,
    ): ?WorkflowDefinition {
        $engine ??= app(WorkflowEngineService::class);
        $statusRegistry ??= app(StatusRegistry::class);

        $defKey = 'sop_form_'.$formId;
        $registryVersion = $statusRegistry->getVersion();
        $syncCacheKey = "sop_def_synced_ver:{$formId}";

        $existing = WorkflowDefinition::query()
            ->where('key', $defKey)
            ->where('is_active', true)
            ->first();

        if ($existing instanceof WorkflowDefinition && (int) Cache::get($syncCacheKey, 0) === $registryVersion) {
            return $existing;
        }

        $synced = $engine->syncFormSopDefinition($formId, $actor);
        if ($synced !== null) {
            Cache::put($syncCacheKey, $registryVersion, 3600);
        }

        return $synced;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     */
    private function hasSensitiveFields(array $snapshot): bool
    {
        $sensitiveKeys = [];
        $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        foreach ($sections as $section) {
            $this->collectSensitiveKeys($section['fields'] ?? [], $sensitiveKeys);
            if ($sensitiveKeys !== []) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $rowsToInsert
     */
    private function collectIndexedRows(
        array $fields,
        array $data,
        int $submissionId,
        int $formId,
        array &$rowsToInsert,
        mixed $now,
    ): void {
        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            $fieldKey = (string) ($field['field_key'] ?? '');
            if ($fieldKey === '') {
                continue;
            }

            $inputType = (string) ($field['input_type'] ?? 'text');
            if (CoreFieldCatalog::isLayoutType($inputType)) {
                continue;
            }

            $children = is_array($field['children'] ?? null) ? $field['children'] : [];
            $isRepeater = in_array($inputType, ['repeater', 'json', 'nested_repeater', 'table_repeater'], true)
                || (bool) ($field['is_repeatable'] ?? false)
                || $children !== [];

            $value = $data[$fieldKey] ?? null;

            if ($isRepeater) {
                if (is_array($value)) {
                    foreach ($value as $childRow) {
                        if (is_array($childRow)) {
                            $this->collectIndexedRows($children, $childRow, $submissionId, $formId, $rowsToInsert, $now);
                        }
                    }
                }

                continue;
            }

            if (empty($field['is_searchable'])) {
                continue;
            }

            // Do not index sensitive plaintext values in searchable table
            if (! empty($field['is_sensitive'])) {
                continue;
            }

            if ($value === null || $value === '' || $value === []) {
                continue;
            }

            if (is_array($value)) {
                foreach ($value as $item) {
                    if ($item === null || $item === '') {
                        continue;
                    }
                    $rowsToInsert[] = $this->buildProjectedRow($submissionId, $formId, $fieldKey, $inputType, $item, $now);
                }

                continue;
            }

            $rowsToInsert[] = $this->buildProjectedRow($submissionId, $formId, $fieldKey, $inputType, $value, $now);
        }
    }

    /**
     * @return array<string, mixed>
     */
    private function buildProjectedRow(
        int $submissionId,
        int $formId,
        string $fieldKey,
        string $inputType,
        mixed $value,
        mixed $now,
    ): array {
        $valueString = null;
        $valueNumber = null;
        $valueDate = null;
        $valueBoolean = null;

        if ($inputType === 'toggle' || is_bool($value)) {
            $boolVal = is_bool($value)
                ? $value
                : (filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) ?? (bool) $value);
            $valueBoolean = $boolVal;
            $valueString = $boolVal ? '1' : '0';
        } elseif (in_array($inputType, ['date', 'datetime'], true)) {
            try {
                $parsedDate = Carbon::parse((string) $value);
                $valueDate = $parsedDate->format('Y-m-d');
                $valueString = Str::limit((string) $value, 500, '');
            } catch (\Throwable) {
                $valueString = Str::limit((string) $value, 500, '');
            }
        } elseif ($inputType === 'number' && is_numeric($value)) {
            $valueNumber = (float) $value;
            $valueString = Str::limit((string) $value, 500, '');
        } else {
            $valueString = Str::limit(trim((string) $value), 500, '');
            if (is_numeric($value) && strlen((string) $value) <= 14 && ! str_starts_with((string) $value, '0')) {
                $valueNumber = (float) $value;
            }
        }

        return [
            'submission_id' => $submissionId,
            'form_id' => $formId,
            'field_key' => Str::limit($fieldKey, 120, ''),
            'value_string' => $valueString,
            'value_number' => $valueNumber,
            'value_date' => $valueDate,
            'value_boolean' => $valueBoolean,
            'created_at' => $now,
            'updated_at' => $now,
        ];
    }

    private function resolveTargetVersion(Form $form): FormVersion
    {
        if ($form->current_published_version_id) {
            $published = FormVersion::query()->find($form->current_published_version_id);
            if ($published !== null) {
                return $published;
            }
        }

        $latest = FormVersion::query()
            ->where('form_id', $form->id)
            ->orderByDesc('version_number')
            ->first();

        if ($latest !== null) {
            return $latest;
        }

        throw ValidationException::withMessages([
            'form' => ['Formulir belum memiliki versi yang dipublikasikan.'],
        ]);
    }

    private function resolveSubmissionVersion(Form $form, ?FormSubmission $draft): FormVersion
    {
        if ($draft !== null && $draft->exists) {
            if (! $draft->is_draft && $draft->version !== null) {
                return $draft->version;
            }

            if ($draft->version !== null && $form->current_published_version_id === null) {
                return $draft->version;
            }

            if ($draft->form_version_id) {
                $draftVersion = FormVersion::query()->find($draft->form_version_id);
                if ($draftVersion !== null && ! $draft->is_draft) {
                    return $draftVersion;
                }
            }
        }

        return $this->resolveTargetVersion($form);
    }

    private function generateReferenceNumber(Form $form): string
    {
        $prefix = Str::upper(Str::limit(preg_replace('/[^A-Za-z0-9]/', '', (string) $form->slug) ?: 'FRM', 8, ''));

        do {
            $ref = $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(6));
        } while (FormSubmission::withTrashed()->where('reference_number', $ref)->exists());

        return $ref;
    }

    /**
     * @param  array<string, mixed>  $snapshot
     * @param  array<string, mixed>  $answers
     * @return array<string, mixed>
     */
    private function encryptSensitiveValues(array $snapshot, array $answers, ?Form $form): array
    {
        $sensitiveKeys = [];
        $sections = is_array($snapshot['sections'] ?? null) ? $snapshot['sections'] : [];
        foreach ($sections as $section) {
            $this->collectSensitiveKeys($section['fields'] ?? [], $sensitiveKeys);
        }

        if ($sensitiveKeys === []) {
            return $answers;
        }

        $domain = 'form_'.($form?->id ?? '0');

        return $this->encryptRecursive($answers, $sensitiveKeys, $domain);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, bool>  $sensitiveKeys
     */
    private function collectSensitiveKeys(array $fields, array &$sensitiveKeys): void
    {
        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }

            if (! empty($field['is_sensitive']) && ! empty($field['field_key'])) {
                $sensitiveKeys[(string) $field['field_key']] = true;
            }

            if (! empty($field['children']) && is_array($field['children'])) {
                $this->collectSensitiveKeys($field['children'], $sensitiveKeys);
            }
        }
    }

    /**
     * @param  array<string, mixed>  $data
     * @param  array<string, bool>  $sensitiveKeys
     * @return array<string, mixed>
     */
    private function encryptRecursive(array $data, array $sensitiveKeys, string $domain): array
    {
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $data[$key] = $this->encryptRecursive($value, $sensitiveKeys, $domain);

                continue;
            }

            if (is_string($key) && isset($sensitiveKeys[$key]) && is_scalar($value) && (string) $value !== '') {
                $data[$key] = $this->encryptedFieldService->encryptIfNeeded((string) $value, $domain);
            }
        }

        return $data;
    }

    /**
     * @param  array<int, array<string, mixed>>  $sections
     * @param  array<string, mixed>  $answers
     */
    private function detectSectionNesting(array $sections, array $answers): bool
    {
        foreach ($sections as $section) {
            if (! is_array($section)) {
                continue;
            }

            $sectionKey = (string) ($section['key'] ?? Str::snake((string) ($section['title'] ?? '')));
            if ($sectionKey !== '' && isset($answers[$sectionKey]) && is_array($answers[$sectionKey])) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $answers
     */
    private function extractFirstFieldValue(array $answers, string $fieldKey): mixed
    {
        if (array_key_exists($fieldKey, $answers)) {
            return $answers[$fieldKey];
        }

        foreach ($answers as $value) {
            if (is_array($value)) {
                $found = $this->extractFirstFieldValue($value, $fieldKey);
                if ($found !== null) {
                    return $found;
                }
            }
        }

        return null;
    }
}
