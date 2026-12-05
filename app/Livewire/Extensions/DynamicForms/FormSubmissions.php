<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\DynamicForms;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\DynamicForms\Models\FormVersion;
use App\Extensions\DynamicForms\Services\FormSubmissionService;
use App\Extensions\Workflow\Models\WorkflowHistory;
use App\Extensions\Workflow\Models\WorkflowState;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Livewire\Extensions\DynamicForms\Jobs\ExportFormSubmissionsJob;
use App\Models\DinamisForm\Form;
use App\Models\User;
use App\Platform\Security\EncryptedFieldService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Services\StatusRegistry;
use App\Traits\WithSweetAlert;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Component;

class FormSubmissions extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;
    use WithTableFilter;

    #[Locked]
    public int $formId;

    public string $formName = '';

    public string $formSlug = '';

    #[Locked]
    public ?int $inspectingSubmissionId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $inspectingDetail = null;

    /**
     * Revealed sensitive field plaintexts for the currently inspected submission (session-transient).
     *
     * @var array<string, string>
     */
    public array $revealedFields = [];

    public string $selectedTransitionId = '';

    public string $transitionNote = '';

    // Filter Properties (explicit for PHP 8.5)
    public string $filter_status = '';

    public string $filter_version = '';

    public string $filter_date_from = '';

    public string $filter_date_to = '';

    public array $statusOptions = [];

    public array $versionOptions = [];

    private ?bool $hasWorkflowStatesTable = null;

    public function mount(int $id): void
    {
        $this->authorizeView();
        $this->mountWithProgressiveDeferredLoad();

        $this->formId = $id;
        $this->bulkModel = FormSubmission::class;
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';

        $form = Form::query()->findOrFail($this->formId, ['id', 'name', 'slug']);
        $this->formName = (string) $form->name;
        $this->formSlug = (string) $form->slug;

        $this->statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'submitted', 'label' => 'Final (Submitted)'],
            ['value' => 'draft', 'label' => 'Draft'],
        ];

        $versions = FormVersion::query()
            ->where('form_id', $this->formId)
            ->orderByDesc('version_number')
            ->get(['id', 'version_number']);

        $this->versionOptions = array_merge(
            [['value' => '', 'label' => 'Semua Versi']],
            $versions->map(static fn (FormVersion $v): array => [
                'value' => (string) $v->id,
                'label' => "Versi v{$v->version_number}",
            ])->all()
        );
    }

    protected function authorizeView(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.submissions.view', 'forms.submissions.manage', 'forms.view']),
            403,
            'Anda tidak memiliki akses untuk melihat daftar pengajuan formulir.'
        );
    }

    protected function authorizeExport(): void
    {
        $user = auth()->user();
        if (! $user) {
            abort(403);
        }

        abort_unless(
            Gate::forUser($user)->any(['forms.submissions.export', 'forms.submissions.manage']),
            403,
            'Anda tidak memiliki izin untuk mengekspor data pengajuan formulir.'
        );
    }

    /**
     * @return array<string, string>
     */
    public function bulkActionLabels(): array
    {
        return [
            'delete' => 'Pindah ke Sampah',
        ];
    }

    protected function authorizeBulkAction(string $action, mixed $target): bool
    {
        $user = auth()->user();
        if (! $user instanceof User || ! $target instanceof FormSubmission) {
            return false;
        }

        if ((int) $target->form_id !== $this->formId) {
            return false;
        }

        return match ($action) {
            'delete', 'restore', 'force_delete' => Gate::forUser($user)->allows('delete', $target),
            default => false,
        };
    }

    public function filterDefinitions(): array
    {
        return [
            'filter_status' => [],
            'filter_version' => [],
            'filter_date_from' => [],
            'filter_date_to' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status Pengajuan',
                'type' => 'select2',
                'options' => 'statusOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_version',
                'label' => 'Versi Skema',
                'type' => 'select2',
                'options' => 'versionOptions',
                'optionValue' => 'value',
                'optionLabel' => 'label',
                'placeholder' => 'Semua Versi',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_from',
                'label' => 'Dari Tanggal',
                'type' => 'date',
                'placeholder' => 'YYYY-MM-DD',
                'col' => 'col-md-3 col-sm-6',
            ],
            [
                'key' => 'filter_date_to',
                'label' => 'Sampai Tanggal',
                'type' => 'date',
                'placeholder' => 'YYYY-MM-DD',
                'col' => 'col-md-3 col-sm-6',
            ],
        ];
    }

    public function search(): Builder
    {
        $query = FormSubmission::query()
            ->with(['version:id,form_id,version_number', 'submitter:id,name,email'])
            ->where('form_id', $this->formId);

        if (! empty($this->textSearch)) {
            $likeOp = DB::connection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.trim((string) $this->textSearch).'%';

            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('reference_number', $likeOp, $term)
                    ->orWhereHas('submitter', function (Builder $sq) use ($likeOp, $term): void {
                        $sq->where('name', $likeOp, $term)
                            ->orWhere('email', $likeOp, $term);
                    })
                    ->orWhereHas('values', function (Builder $vq) use ($likeOp, $term): void {
                        $vq->where('value_string', $likeOp, $term);
                    });
            });
        }

        if ($this->filter_status === 'draft') {
            $query->where('is_draft', true);
        } elseif ($this->filter_status === 'submitted') {
            $query->where('is_draft', false);
        }

        if ($this->filter_version !== '') {
            $query->where('form_version_id', (int) $this->filter_version);
        }

        if ($this->filter_date_from !== '') {
            try {
                $query->where('created_at', '>=', Carbon::parse($this->filter_date_from)->startOfDay());
            } catch (\Throwable) {
            }
        }

        if ($this->filter_date_to !== '') {
            try {
                $query->where('created_at', '<=', Carbon::parse($this->filter_date_to)->endOfDay());
            } catch (\Throwable) {
            }
        }

        $allowedSorts = ['id', 'reference_number', 'is_draft', 'submitted_at', 'created_at'];
        $sortCol = in_array($this->sortColumn, $allowedSorts, true) ? $this->sortColumn : 'created_at';
        $sortDir = strtolower((string) $this->order) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy($sortCol, $sortDir);
    }

    public function inspectSubmission(int $submissionId, EncryptedFieldService $crypto): void
    {
        $submission = FormSubmission::query()
            ->with(['version', 'submitter:id,name,email'])
            ->where('form_id', $this->formId)
            ->findOrFail($submissionId);

        Gate::authorize('view', $submission);

        $this->inspectingSubmissionId = (int) $submission->id;
        $this->revealedFields = [];

        $snapshot = is_array($submission->version?->schema_snapshot)
            ? $submission->version->schema_snapshot
            : [];
        $answers = is_array($submission->answers) ? $submission->answers : [];

        $sectionsOut = [];
        $domain = 'form_'.$this->formId;

        foreach ((array) ($snapshot['sections'] ?? []) as $sec) {
            if (! is_array($sec)) {
                continue;
            }
            $sectionKey = (string) ($sec['key'] ?? Str::snake((string) ($sec['title'] ?? '')));
            $secAnswers = isset($answers[$sectionKey]) && is_array($answers[$sectionKey])
                ? $answers[$sectionKey]
                : $answers;

            $rows = [];
            if (! empty($sec['is_repeatable']) && isset($answers[$sectionKey]) && is_array($answers[$sectionKey])) {
                foreach ($answers[$sectionKey] as $rowIdx => $rowData) {
                    if (is_array($rowData)) {
                        $rows[] = [
                            'row_label' => ($sec['title'] ?? 'Baris').' #'.((int) $rowIdx + 1),
                            'fields' => $this->mapSnapshotFieldsForDisplay((array) ($sec['fields'] ?? []), $rowData, $crypto, $domain),
                        ];
                    }
                }
            } else {
                $rows[] = [
                    'row_label' => null,
                    'fields' => $this->mapSnapshotFieldsForDisplay((array) ($sec['fields'] ?? []), $secAnswers, $crypto, $domain),
                ];
            }

            $sectionsOut[] = [
                'title' => (string) ($sec['title'] ?? 'Bagian'),
                'rows' => $rows,
            ];
        }

        $workflowState = $submission->workflowState();
        $actor = auth()->user();
        $engine = app()->bound(WorkflowEngineService::class) ? app(WorkflowEngineService::class) : null;

        if (
            ! $submission->is_draft
            && $workflowState === null
            && $engine !== null
            && app(StatusRegistry::class)->hasFormStatuses($this->formId)
            && $engine->isEnabled($actor instanceof User ? $actor : null)
            && $engine->hasTables()
        ) {
            $def = app(FormSubmissionService::class)->ensureSyncedSopDefinition(
                $this->formId,
                $actor instanceof User ? $actor : null,
                $engine,
            );
            if ($def !== null) {
                $workflowState = $engine->initialize($submission, $def, $actor instanceof User ? $actor : null, 'Diinisialisasi otomatis dari Alur SOP Layanan.');
            }
        }

        $isOwner = $actor instanceof User
            && $submission->submitted_by !== null
            && (int) $submission->submitted_by === (int) $actor->id;

        $canTransitionSop = $actor instanceof User
            && (
                $actor->hasRole('SUPER-ADMIN')
                || Gate::forUser($actor)->any(['forms.submissions.manage', 'services.manage', 'workflow.transition'])
                || $isOwner
            );

        $availableTransitions = [];
        $workflowHistories = [];

        if ($workflowState !== null && $engine !== null && $actor instanceof User) {
            if ($canTransitionSop) {
                $availableTransitions = $engine->availableTransitions($workflowState, $actor)
                    ->map(static fn ($t): array => [
                        'value' => (string) $t->id,
                        'label' => $t->name.($t->requires_note ? ' (Wajib Catatan)' : ''),
                    ])
                    ->values()
                    ->all();
            }

            $workflowHistories = WorkflowHistory::query()
                ->with(['fromStatus:id,label', 'toStatus:id,label', 'actor:id,name'])
                ->where('workflow_state_id', $workflowState->id)
                ->latest('id')
                ->limit(10)
                ->get()
                ->map(static fn (WorkflowHistory $h): array => [
                    'from' => $h->fromStatus?->label ?? 'Awal',
                    'to' => $h->toStatus?->label ?? '-',
                    'actor' => $h->actor?->name ?? 'Sistem',
                    'note' => (string) ($h->note ?? ''),
                    'at' => $h->transitioned_at?->format('d M Y H:i') ?? '-',
                ])
                ->all();
        }

        $this->reset(['selectedTransitionId', 'transitionNote']);
        $this->resetValidation(['selectedTransitionId', 'transitionNote']);

        $this->inspectingDetail = [
            'id' => (int) $submission->id,
            'reference_number' => (string) $submission->reference_number,
            'version_number' => (int) ($submission->version?->version_number ?? 1),
            'is_draft' => (bool) $submission->is_draft,
            'submitter_name' => (string) ($submission->submitter?->name ?? 'Tamu / Sistem'),
            'submitter_email' => (string) ($submission->submitter?->email ?? '-'),
            'submitted_at' => ($submission->submitted_at ?? $submission->created_at)?->format('d M Y H:i') ?? '-',
            'workflow_status' => $workflowState?->currentStatus?->label,
            'workflow_category' => $workflowState?->currentStatus?->category,
            'workflow_sla_due_at' => $workflowState?->sla_due_at?->format('d M Y H:i'),
            'workflow_is_overdue' => $workflowState?->isOverdue() ?? false,
            'can_transition_sop' => $canTransitionSop && $availableTransitions !== [],
            'available_transitions' => $availableTransitions,
            'workflow_histories' => $workflowHistories,
            'sections' => $sectionsOut,
        ];

        $this->dispatch('open-submission-detail-modal');
    }

    public function executeSopTransition(WorkflowEngineService $engine, EncryptedFieldService $crypto): void
    {
        if ($this->inspectingSubmissionId === null) {
            return;
        }

        $actor = auth()->user();
        if (! $actor instanceof User) {
            abort(403);
        }

        $this->validate([
            'selectedTransitionId' => ['required', 'integer', 'min:1'],
            'transitionNote' => ['nullable', 'string', 'max:1000'],
        ], [
            'selectedTransitionId.required' => 'Pilih tahapan SOP tujuan terlebih dahulu.',
        ]);

        $submission = FormSubmission::query()
            ->where('form_id', $this->formId)
            ->findOrFail($this->inspectingSubmissionId);

        $isOwner = $submission->submitted_by !== null && (int) $submission->submitted_by === (int) $actor->id;
        $canManage = $actor->hasRole('SUPER-ADMIN')
            || Gate::forUser($actor)->any(['forms.submissions.manage', 'services.manage', 'workflow.transition']);

        if (! $canManage && ! $isOwner) {
            abort(403, 'Anda tidak memiliki izin untuk mengubah tahap SOP pengajuan.');
        }

        try {
            $engine->transition($submission, (int) $this->selectedTransitionId, $actor, $this->transitionNote);
            $this->alertMessageSuccess('Status SOP Diperbarui', 'Tahapan berkas pengajuan berhasil diperbarui.');
            $this->inspectSubmission((int) $submission->id, $crypto);
        } catch (ValidationException $e) {
            $msg = $e->errors()['note'][0] ?? $e->errors()['transition'][0] ?? 'Validasi perubahan status SOP gagal.';
            $this->addError('transitionNote', (string) $msg);
        } catch (AuthorizationException $e) {
            $this->alertMessageError('Akses Ditolak', $e->getMessage());
        }
    }

    public function revealSensitiveField(string $fieldKey, FormSubmissionService $submissionService): void
    {
        if ($this->inspectingSubmissionId === null) {
            return;
        }

        $submission = FormSubmission::query()
            ->where('form_id', $this->formId)
            ->findOrFail($this->inspectingSubmissionId);

        Gate::authorize('view', $submission);

        $actor = auth()->user();
        if (! $actor) {
            abort(403);
        }

        try {
            $revealed = $submissionService->revealSensitiveField($submission, $fieldKey, $actor);
            $this->revealedFields[$fieldKey] = is_array($revealed)
                ? (string) json_encode($revealed, JSON_UNESCAPED_UNICODE)
                : (string) ($revealed ?? '');
        } catch (AuthorizationException $e) {
            $this->dispatch('toastMagic', status: 'error', title: 'Akses Ditolak', message: $e->getMessage());
        }
    }

    public function closeDetailModal(): void
    {
        $this->inspectingSubmissionId = null;
        $this->inspectingDetail = null;
        $this->revealedFields = [];
        $this->reset(['selectedTransitionId', 'transitionNote']);
        $this->resetValidation(['selectedTransitionId', 'transitionNote']);
        $this->dispatch('close-submission-detail-modal');
    }

    public function exportSubmissions(string $format = 'csv'): void
    {
        $this->authorizeExport();

        $user = auth()->user();
        $canExportSensitive = $user ? app(EncryptedFieldService::class)->canExport($user) : false;

        $filters = [
            'textSearch' => $this->textSearch,
            'filter_status' => $this->filter_status,
            'filter_version' => $this->filter_version,
            'filter_date_from' => $this->filter_date_from,
            'filter_date_to' => $this->filter_date_to,
        ];

        if ($this->selectAllMatching) {
            $filters['excluded_ids'] = $this->excludedIds;
        } elseif (! empty($this->selected)) {
            $filters['selected_ids'] = array_map('intval', (array) $this->selected);
        }

        $fmt = strtolower($format) === 'xlsx' ? 'xlsx' : 'csv';

        $this->startJob(
            ExportFormSubmissionsJob::class,
            [
                $this->formId,
                $filters,
                $fmt,
                $canExportSensitive,
            ],
            [
                'title' => "Ekspor Submission ({$this->formName})",
                'message' => 'Menyiapkan berkas ekspor...',
                'tick_every' => 25,
            ],
            'exports'
        );

        $this->dispatch('toastMagic', status: 'success', title: 'Ekspor Dijadwalkan', message: 'Berkas sedang diproses di latar belakang.');
    }

    public function render()
    {
        $stats = [
            'total' => 0,
            'submitted' => 0,
            'drafts' => 0,
            'versions' => 0,
        ];

        $submissions = null;
        $workflowStatusesBySubmissionId = [];

        if ($this->readyToLoad) {
            $agg = FormSubmission::query()
                ->where('form_id', $this->formId)
                ->toBase()
                ->selectRaw('
                    COUNT(*) as total_count,
                    COALESCE(SUM(CASE WHEN NOT is_draft THEN 1 ELSE 0 END), 0) as submitted_count,
                    COALESCE(SUM(CASE WHEN is_draft THEN 1 ELSE 0 END), 0) as draft_count
                ')
                ->first();

            $stats = [
                'total' => (int) ($agg->total_count ?? 0),
                'submitted' => (int) ($agg->submitted_count ?? 0),
                'drafts' => (int) ($agg->draft_count ?? 0),
                'versions' => count($this->versionOptions) > 0 ? count($this->versionOptions) - 1 : 0,
            ];

            $perPage = max(1, (int) ($this->perPage ?: 10));
            $hasActiveSearchOrFilter = trim((string) $this->textSearch) !== ''
                || $this->filter_status !== ''
                || $this->filter_version !== ''
                || $this->filter_date_from !== ''
                || $this->filter_date_to !== '';

            if ($hasActiveSearchOrFilter) {
                $submissions = $this->search()->paginate($perPage);
            } else {
                $currentPage = max(1, (int) $this->getPage('page'));
                $items = $this->search()->forPage($currentPage, $perPage)->get();
                $submissions = new LengthAwarePaginator(
                    $items,
                    $stats['total'],
                    $perPage,
                    $currentPage,
                    [
                        'path' => Paginator::resolveCurrentPath(),
                        'pageName' => 'page',
                    ]
                );
            }

            $this->totalData = $submissions->total();

            // Batch load workflow states without N+1
            $submissionIds = collect($submissions->items())->pluck('id')->map(static fn ($id): string => (string) $id)->all();
            if ($submissionIds !== [] && class_exists(WorkflowState::class) && $this->workflowStatesTableExists()) {
                $workflowStatusesBySubmissionId = WorkflowState::query()
                    ->with('currentStatus:id,key,label,category')
                    ->where('subject_type', FormSubmission::class)
                    ->whereIn('subject_id', $submissionIds)
                    ->get()
                    ->keyBy('subject_id')
                    ->all();
            }
        }

        $user = auth()->user();
        $canExport = $user ? Gate::forUser($user)->any(['forms.submissions.export', 'forms.submissions.manage']) : false;
        $canRevealSensitive = $user ? app(EncryptedFieldService::class)->canReveal($user) : false;

        return view('livewire.extensions.dynamic-forms.form-submissions', [
            'submissions' => $submissions,
            'workflowStatuses' => $workflowStatusesBySubmissionId,
            'stats' => $stats,
            'canExport' => $canExport,
            'canRevealSensitive' => $canRevealSensitive,
        ])->layout('layouts.base')->layoutData(['title' => "Submissions: {$this->formName}"]);
    }

    /**
     * @param  array<int, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $data
     * @return array<int, array<string, mixed>>
     */
    private function mapSnapshotFieldsForDisplay(array $fields, array $data, EncryptedFieldService $crypto, string $domain): array
    {
        $mapped = [];

        foreach ($fields as $field) {
            if (! is_array($field)) {
                continue;
            }
            $key = (string) ($field['field_key'] ?? '');
            if ($key === '') {
                continue;
            }

            $rawValue = $data[$key] ?? null;
            $isSensitive = ! empty($field['is_sensitive']);
            $displayValue = $rawValue;

            if ($isSensitive && $rawValue !== null && $rawValue !== '') {
                $displayValue = is_array($rawValue)
                    ? '[DATA SENSITIF]'
                    : ($crypto->mask((string) $rawValue, $domain) ?? '********');
            } elseif (is_array($rawValue)) {
                $childrenSchema = is_array($field['children'] ?? null) ? $field['children'] : [];
                $sanitizedValue = $childrenSchema !== []
                    ? $this->maskNestedSensitiveValues($rawValue, $childrenSchema, $crypto, $domain)
                    : $rawValue;
                $displayValue = json_encode($sanitizedValue, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
            } elseif (is_bool($rawValue)) {
                $displayValue = $rawValue ? 'Ya' : 'Tidak';
            }

            $mapped[] = [
                'field_key' => $key,
                'label' => (string) ($field['input_name'] ?? $key),
                'input_type' => (string) ($field['input_type'] ?? 'text'),
                'is_sensitive' => $isSensitive,
                'has_value' => $rawValue !== null && $rawValue !== '' && $rawValue !== [],
                'display_value' => $displayValue ?? '-',
            ];
        }

        return $mapped;
    }

    /**
     * Recursively mask `is_sensitive` child fields inside repeater / nested arrays.
     *
     * @param  array<int|string, mixed>  $data
     * @param  array<int, array<string, mixed>>  $fieldsSchema
     * @return array<int|string, mixed>
     */
    private function maskNestedSensitiveValues(
        array $data,
        array $fieldsSchema,
        EncryptedFieldService $crypto,
        string $domain,
    ): array {
        if ($data === [] || $fieldsSchema === []) {
            return $data;
        }

        if (array_is_list($data)) {
            return array_map(
                fn (mixed $item): mixed => is_array($item)
                    ? $this->maskNestedSensitiveValues($item, $fieldsSchema, $crypto, $domain)
                    : $item,
                $data
            );
        }

        $schemaByKey = [];
        foreach ($fieldsSchema as $schemaField) {
            if (is_array($schemaField) && ! empty($schemaField['field_key'])) {
                $schemaByKey[(string) $schemaField['field_key']] = $schemaField;
            }
        }

        foreach ($data as $key => $value) {
            $cfg = $schemaByKey[(string) $key] ?? null;

            if ($cfg !== null && ! empty($cfg['is_sensitive'])) {
                if ($value !== null && $value !== '' && $value !== []) {
                    $data[$key] = is_array($value)
                        ? '[DATA SENSITIF]'
                        : ($crypto->mask((string) $value, $domain) ?? '********');
                }

                continue;
            }

            if (is_array($value)) {
                $childSchema = is_array($cfg['children'] ?? null) && $cfg['children'] !== []
                    ? $cfg['children']
                    : $fieldsSchema;
                $data[$key] = $this->maskNestedSensitiveValues($value, $childSchema, $crypto, $domain);
            }
        }

        return $data;
    }

    private function workflowStatesTableExists(): bool
    {
        if ($this->hasWorkflowStatesTable === null) {
            $this->hasWorkflowStatesTable = Schema::hasTable('workflow_states');
        }

        return $this->hasWorkflowStatesTable;
    }
}
