<?php

declare(strict_types=1);

namespace App\Extensions\Workflow\Services;

use App\Extensions\DynamicForms\Models\FormSubmission;
use App\Extensions\Workflow\Events\WorkflowTransitioned;
use App\Extensions\Workflow\Models\WorkflowDefinition;
use App\Extensions\Workflow\Models\WorkflowHistory;
use App\Extensions\Workflow\Models\WorkflowState;
use App\Extensions\Workflow\Models\WorkflowStatus;
use App\Extensions\Workflow\Models\WorkflowTransition;
use App\Models\DinamisForm\Form;
use App\Models\DinamisForm\FormStatus;
use App\Models\User;
use App\Platform\Audit\SystemAuditLog;
use App\Platform\Audit\UnifiedAuditLogger;
use App\Platform\Contracts\WorkflowSubjectContract;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\Notification\NotificationOrchestrator;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class WorkflowEngineService
{
    public function isEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.workflow.enabled', true)) {
            return false;
        }

        return app(FeatureFlagService::class)->isEnabled('module.workflow', $user);
    }

    /**
     * @throws AuthorizationException
     */
    public function ensureEnabled(?User $user = null): void
    {
        if (! $this->isEnabled($user)) {
            throw new AuthorizationException('Ekstensi Workflow Engine sedang dinonaktifkan (module.workflow).');
        }
    }

    /**
     * Initialize a polymorphic subject into a workflow's initial status (idempotent).
     *
     * @throws AuthorizationException
     */
    public function initialize(
        WorkflowSubjectContract $subject,
        WorkflowDefinition|string $definition,
        ?User $actor = null,
        ?string $note = null
    ): WorkflowState {
        $this->ensureEnabled($actor);

        $def = $definition instanceof WorkflowDefinition
            ? $definition
            : WorkflowDefinition::query()->where('key', $definition)->where('is_active', true)->firstOrFail();

        $initialStatus = $def->initialStatus();
        if (! $initialStatus instanceof WorkflowStatus) {
            throw new InvalidArgumentException("Workflow [{$def->key}] tidak memiliki status awal.");
        }

        $subjectType = $subject->getWorkflowSubjectType();
        $subjectId = (string) $subject->getWorkflowSubjectId();

        return DB::transaction(function () use ($def, $initialStatus, $subject, $subjectType, $subjectId, $actor, $note): WorkflowState {
            $existing = WorkflowState::query()
                ->where('subject_type', $subjectType)
                ->where('subject_id', $subjectId)
                ->lockForUpdate()
                ->first();

            if ($existing instanceof WorkflowState) {
                return $existing->load(['definition', 'currentStatus']);
            }

            $slaDueAt = $initialStatus->sla_hours !== null && $initialStatus->sla_hours > 0
                ? now()->addHours((int) $initialStatus->sla_hours)
                : null;

            $state = WorkflowState::query()->create([
                'workflow_definition_id' => $def->id,
                'subject_type' => $subjectType,
                'subject_id' => $subjectId,
                'current_status_id' => $initialStatus->id,
                'is_rejected' => false,
                'rejection_note' => null,
                'sla_due_at' => $slaDueAt,
                'updated_by' => $actor?->id,
            ]);

            WorkflowHistory::query()->create([
                'workflow_state_id' => $state->id,
                'from_status_id' => null,
                'to_status_id' => $initialStatus->id,
                'actor_id' => $actor?->id,
                'note' => $note ?: 'Workflow diinisialisasi.',
                'metadata' => ['definition_key' => $def->key, 'event' => 'initialized'],
                'transitioned_at' => now(),
            ]);

            $subject->onWorkflowStateChanged(null, $initialStatus->key, [
                'workflow_state_id' => $state->id,
                'definition_key' => $def->key,
                'actor_id' => $actor?->id,
                'note' => $note,
            ]);

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_WORKFLOW,
                action: 'workflow.initialized',
                subject: ['type' => $subjectType, 'id' => $subjectId, 'label' => "{$def->name} #{$subjectId}"],
                newValues: ['status' => $initialStatus->key, 'definition' => $def->key],
                metadata: ['note' => $note],
                module: 'workflow',
            );

            $loaded = $state->load(['definition', 'currentStatus']);
            event(new WorkflowTransitioned($loaded, null, $initialStatus, $actor, $note));

            return $loaded;
        });
    }

    /**
     * List all outgoing transitions from the state's current status that the actor is authorized to execute.
     *
     * @return Collection<int, WorkflowTransition>
     */
    public function availableTransitions(WorkflowState $state, User $actor): Collection
    {
        if (! $this->isEnabled($actor)) {
            return collect();
        }

        $isOwner = $this->isSubjectOwner($state, $actor);

        return WorkflowTransition::query()
            ->with(['fromStatus', 'toStatus'])
            ->where('workflow_definition_id', $state->workflow_definition_id)
            ->where('from_status_id', $state->current_status_id)
            ->orderBy('sort_order')
            ->orderBy('id')
            ->get()
            ->filter(static fn (WorkflowTransition $t): bool => $t->canBeExecutedBy($actor, $isOwner))
            ->values();
    }

    /**
     * Execute an atomic, guard-checked state transition with immutable history and audit logging.
     *
     * @param  array<string, mixed>  $metadata
     *
     * @throws AuthorizationException
     * @throws ValidationException
     */
    public function transition(
        WorkflowSubjectContract|WorkflowState $target,
        WorkflowTransition|int $transition,
        User $actor,
        ?string $note = null,
        array $metadata = []
    ): WorkflowState {
        $this->ensureEnabled($actor);

        $transitionModel = $transition instanceof WorkflowTransition
            ? $transition->loadMissing(['fromStatus', 'toStatus', 'definition'])
            : WorkflowTransition::with(['fromStatus', 'toStatus', 'definition'])->findOrFail($transition);

        $subject = $target instanceof WorkflowSubjectContract ? $target : null;
        $isOwner = $target instanceof WorkflowState
            ? $this->isSubjectOwner($target, $actor)
            : $this->isSubjectOwnerModel($subject, $actor);

        if (! $transitionModel->canBeExecutedBy($actor, $isOwner)) {
            throw new AuthorizationException("Anda tidak memiliki otorisasi untuk menjalankan transisi [{$transitionModel->name}].");
        }

        $cleanNote = trim((string) ($note ?? ''));
        if (($transitionModel->requires_note || $transitionModel->is_rejection) && $cleanNote === '') {
            throw ValidationException::withMessages([
                'note' => 'Catatan/alasan wajib diisi untuk transisi ini.',
            ]);
        }

        /** @var array{subject: ?WorkflowSubjectContract, fromStatus: ?WorkflowStatus, toStatus: WorkflowStatus, historyId: int}|null $notifyContext */
        $notifyContext = null;

        $loaded = DB::transaction(function () use ($target, $subject, $transitionModel, $actor, $cleanNote, $metadata, &$notifyContext): WorkflowState {
            $query = WorkflowState::query()->lockForUpdate();

            if ($target instanceof WorkflowState) {
                $state = $query->findOrFail($target->id);
            } else {
                $state = $query
                    ->where('subject_type', $target->getWorkflowSubjectType())
                    ->where('subject_id', (string) $target->getWorkflowSubjectId())
                    ->firstOrFail();
            }

            if ((int) $state->workflow_definition_id !== (int) $transitionModel->workflow_definition_id) {
                throw ValidationException::withMessages([
                    'transition' => 'Transisi bukan bagian dari definisi workflow subjek ini.',
                ]);
            }

            if ((int) $state->current_status_id !== (int) $transitionModel->from_status_id) {
                throw ValidationException::withMessages([
                    'transition' => 'Status saat ini tidak cocok dengan status asal transisi yang diminta.',
                ]);
            }

            $fromStatus = WorkflowStatus::query()->find($state->current_status_id);
            $toStatus = WorkflowStatus::query()->findOrFail($transitionModel->to_status_id);

            $nextSlaDueAt = (! $toStatus->is_terminal && $toStatus->sla_hours !== null && $toStatus->sla_hours > 0)
                ? now()->addHours((int) $toStatus->sla_hours)
                : null;

            $state->update([
                'current_status_id' => $toStatus->id,
                'is_rejected' => (bool) $transitionModel->is_rejection || $toStatus->category === 'rejected',
                'rejection_note' => $transitionModel->is_rejection ? $cleanNote : ($toStatus->category === 'rejected' ? $cleanNote : null),
                'sla_due_at' => $nextSlaDueAt,
                'updated_by' => $actor->id,
            ]);

            $history = WorkflowHistory::query()->create([
                'workflow_state_id' => $state->id,
                'from_status_id' => $fromStatus?->id,
                'to_status_id' => $toStatus->id,
                'actor_id' => $actor->id,
                'note' => $cleanNote !== '' ? $cleanNote : null,
                'metadata' => array_merge($metadata, [
                    'transition_id' => $transitionModel->id,
                    'transition_name' => $transitionModel->name,
                    'is_rejection' => (bool) $transitionModel->is_rejection,
                ]),
                'transitioned_at' => now(),
            ]);

            $resolvedSubject = $subject ?? $this->resolveSubjectModel($state);
            if ($resolvedSubject instanceof WorkflowSubjectContract) {
                $resolvedSubject->onWorkflowStateChanged($fromStatus?->key, $toStatus->key, [
                    'workflow_state_id' => $state->id,
                    'transition_id' => $transitionModel->id,
                    'transition_name' => $transitionModel->name,
                    'actor_id' => $actor->id,
                    'note' => $cleanNote,
                ]);
            }

            UnifiedAuditLogger::record(
                stream: SystemAuditLog::STREAM_WORKFLOW,
                action: $transitionModel->is_rejection ? 'workflow.rejected' : 'workflow.transitioned',
                subject: [
                    'type' => $state->subject_type,
                    'id' => $state->subject_id,
                    'label' => "{$transitionModel->definition?->name} #{$state->subject_id}",
                ],
                oldValues: ['status' => $fromStatus?->key],
                newValues: ['status' => $toStatus->key, 'transition' => $transitionModel->name],
                metadata: [
                    'note' => $cleanNote !== '' ? $cleanNote : null,
                    'sla_due_at' => $nextSlaDueAt?->toIso8601String(),
                ],
                module: 'workflow',
                severity: $transitionModel->is_rejection ? 'warning' : 'info',
            );

            $freshState = $state->fresh(['definition', 'currentStatus']);
            event(new WorkflowTransitioned($freshState, $fromStatus, $toStatus, $actor, $cleanNote !== '' ? $cleanNote : null));

            $notifyContext = [
                'subject' => $resolvedSubject,
                'fromStatus' => $fromStatus,
                'toStatus' => $toStatus,
                'historyId' => (int) $history->id,
            ];

            return $freshState;
        });

        if ($notifyContext !== null) {
            $this->notifyApplicantIfEnabled(
                subject: $notifyContext['subject'],
                fromStatus: $notifyContext['fromStatus'],
                toStatus: $notifyContext['toStatus'],
                actor: $actor,
                note: $cleanNote,
                historyId: $notifyContext['historyId'],
            );
        }

        return $loaded;
    }

    /**
     * Create a reusable 4-stage approval workflow template (Draft -> Review -> Approved / Rejected).
     */
    public function seedDefaultApprovalTemplate(?User $actor = null, string $key = 'standard_approval', string $name = 'Persetujuan Dokumen & Pengajuan Standar'): WorkflowDefinition
    {
        $existing = WorkflowDefinition::query()->where('key', $key)->first();
        if ($existing instanceof WorkflowDefinition) {
            return $existing->load(['statuses', 'transitions']);
        }

        return DB::transaction(static function () use ($actor, $key, $name): WorkflowDefinition {
            $def = WorkflowDefinition::query()->create([
                'key' => $key,
                'name' => $name,
                'description' => 'Alur persetujuan 4 tahap standar: Draft, Peninjauan (SLA 48 jam), Disetujui, dan Ditolak/Revisi.',
                'subject_type' => 'App\\Extensions\\DynamicForms\\Models\\FormSubmission',
                'is_active' => true,
                'created_by' => $actor?->id,
            ]);

            $draft = WorkflowStatus::query()->create([
                'workflow_definition_id' => $def->id,
                'key' => 'draft',
                'label' => 'Draft',
                'category' => 'draft',
                'color' => 'secondary',
                'icon' => 'ni-edit',
                'is_initial' => true,
                'is_terminal' => false,
                'sla_hours' => null,
                'sort_order' => 10,
            ]);

            $review = WorkflowStatus::query()->create([
                'workflow_definition_id' => $def->id,
                'key' => 'in_review',
                'label' => 'Dalam Peninjauan',
                'category' => 'in_progress',
                'color' => 'amber',
                'icon' => 'ni-clock',
                'is_initial' => false,
                'is_terminal' => false,
                'sla_hours' => 48,
                'sort_order' => 20,
            ]);

            $approved = WorkflowStatus::query()->create([
                'workflow_definition_id' => $def->id,
                'key' => 'approved',
                'label' => 'Disetujui',
                'category' => 'approved',
                'color' => 'emerald',
                'icon' => 'ni-check-circle',
                'is_initial' => false,
                'is_terminal' => true,
                'sla_hours' => null,
                'sort_order' => 30,
            ]);

            $rejected = WorkflowStatus::query()->create([
                'workflow_definition_id' => $def->id,
                'key' => 'rejected',
                'label' => 'Ditolak / Revisi',
                'category' => 'rejected',
                'color' => 'rose',
                'icon' => 'ni-cross-circle',
                'is_initial' => false,
                'is_terminal' => false,
                'sla_hours' => 24,
                'sort_order' => 40,
            ]);

            WorkflowTransition::query()->create([
                'workflow_definition_id' => $def->id,
                'name' => 'Ajukan Peninjauan',
                'from_status_id' => $draft->id,
                'to_status_id' => $review->id,
                'allowed_roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
                'requires_note' => false,
                'is_rejection' => false,
                'sort_order' => 10,
            ]);

            WorkflowTransition::query()->create([
                'workflow_definition_id' => $def->id,
                'name' => 'Setujui Pengajuan',
                'from_status_id' => $review->id,
                'to_status_id' => $approved->id,
                'allowed_roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
                'requires_note' => false,
                'is_rejection' => false,
                'sort_order' => 20,
            ]);

            WorkflowTransition::query()->create([
                'workflow_definition_id' => $def->id,
                'name' => 'Tolak & Minta Revisi',
                'from_status_id' => $review->id,
                'to_status_id' => $rejected->id,
                'allowed_roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
                'requires_note' => true,
                'is_rejection' => true,
                'sort_order' => 30,
            ]);

            WorkflowTransition::query()->create([
                'workflow_definition_id' => $def->id,
                'name' => 'Ajukan Ulang Setelah Revisi',
                'from_status_id' => $rejected->id,
                'to_status_id' => $review->id,
                'allowed_roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER', 'USER'],
                'requires_note' => false,
                'is_rejection' => false,
                'sort_order' => 40,
            ]);

            return $def->load(['statuses', 'transitions']);
        });
    }

    protected function isSubjectOwner(WorkflowState $state, User $actor, ?WorkflowSubjectContract $subject = null): bool
    {
        $resolved = $subject ?? $this->resolveSubjectModel($state);

        return $this->isSubjectOwnerModel($resolved, $actor);
    }

    protected function isSubjectOwnerModel(?WorkflowSubjectContract $subject, User $actor): bool
    {
        return $subject instanceof FormSubmission
            && $subject->submitted_by !== null
            && (int) $subject->submitted_by === (int) $actor->id;
    }

    protected function notifyApplicantIfEnabled(
        ?WorkflowSubjectContract $subject,
        ?WorkflowStatus $fromStatus,
        WorkflowStatus $toStatus,
        User $actor,
        string $note,
        int $historyId,
    ): void {
        if ($toStatus->notify_applicant === false) {
            return;
        }

        if (! $subject instanceof FormSubmission || $subject->submitted_by === null) {
            return;
        }

        if ((int) $subject->submitted_by === (int) $actor->id) {
            return;
        }

        if (! class_exists(NotificationOrchestrator::class)) {
            return;
        }

        try {
            if (! Schema::hasTable('notification_deliveries')) {
                return;
            }

            $recipient = User::query()->find($subject->submitted_by);
            if (! $recipient instanceof User) {
                return;
            }

            app(NotificationOrchestrator::class)->send(
                recipients: $recipient,
                eventOrTemplateKey: 'workflow.transition_executed',
                data: [
                    'app_name' => (string) config('app.name', 'xProject'),
                    'user_name' => (string) $recipient->name,
                    'reference_number' => (string) $subject->reference_number,
                    'from_status' => (string) ($fromStatus?->label ?? 'Awal'),
                    'to_status' => (string) $toStatus->label,
                    'note' => $note !== '' ? $note : '-',
                    'category' => 'workflow',
                    'title' => 'Status Berkas Diperbarui: '.$toStatus->label,
                    'body' => sprintf(
                        'Referensi %s berpindah dari %s ke %s.',
                        (string) $subject->reference_number,
                        (string) ($fromStatus?->label ?? 'Awal'),
                        (string) $toStatus->label
                    ),
                ],
                subject: $subject,
                idempotencyKey: 'wf_transition_'.$historyId,
            );
        } catch (\Throwable) {
            // Fault-tolerant: notification failure must never break committed SOP transitions
        }
    }

    protected function resolveSubjectModel(WorkflowState $state): ?WorkflowSubjectContract
    {
        $class = (string) $state->subject_type;
        if ($class === '' || ! class_exists($class) || ! is_subclass_of($class, WorkflowSubjectContract::class)) {
            return null;
        }

        try {
            if (is_subclass_of($class, Model::class)) {
                $found = $class::query()->find($state->subject_id);

                return $found instanceof WorkflowSubjectContract ? $found : null;
            }

            if (method_exists($class, 'find')) {
                $found = $class::find($state->subject_id);

                return $found instanceof WorkflowSubjectContract ? $found : null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }

    public function hasTables(): bool
    {
        return Schema::hasTable('workflow_definitions')
            && Schema::hasTable('workflow_statuses')
            && Schema::hasTable('workflow_transitions')
            && Schema::hasTable('workflow_states')
            && Schema::hasTable('workflow_histories');
    }

    /**
     * Synchronize a Form's Service SOP statuses (`form_statuses`) into a headless WorkflowDefinition
     * (`sop_form_{formId}`) so SLA hours, allowed roles, mandatory notes, and immutable history
     * are enforced transparently under the hood without exposing a duplicate Workflow Studio UI.
     */
    public function syncFormSopDefinition(int $formId, ?User $actor = null): ?WorkflowDefinition
    {
        if (! $this->hasTables() || ! Schema::hasTable('form_statuses') || ! Schema::hasTable('forms')) {
            return null;
        }

        $form = Form::query()->find($formId);
        if (! $form instanceof Form) {
            return null;
        }

        $formStatuses = FormStatus::query()
            ->where('form_id', $formId)
            ->orderBy('order')
            ->orderBy('id')
            ->get();

        if ($formStatuses->isEmpty()) {
            return null;
        }

        $firstProgress = $formStatuses->first(
            static fn (FormStatus $fs): bool => strtolower((string) $fs->category) !== 'cancel'
        ) ?? $formStatuses->first();

        $hasStatusSopFlags = Schema::hasColumn('workflow_statuses', 'allow_revision')
            && Schema::hasColumn('workflow_statuses', 'notify_applicant');
        $hasTransitionRequester = Schema::hasColumn('workflow_transitions', 'allow_requester');

        return DB::transaction(static function () use ($form, $formStatuses, $firstProgress, $actor, $hasStatusSopFlags, $hasTransitionRequester): WorkflowDefinition {
            $defKey = 'sop_form_'.$form->id;
            $def = WorkflowDefinition::query()->updateOrCreate(
                ['key' => $defKey],
                [
                    'name' => 'Alur SOP: '.$form->name,
                    'description' => 'Definisi alur SOP otomatis tersinkronisasi dari Pengaturan Status & Alur SOP Layanan.',
                    'subject_type' => FormSubmission::class,
                    'is_active' => true,
                    'created_by' => $actor?->id,
                ]
            );

            $syncedStatuses = [];
            $activeKeys = [];

            foreach ($formStatuses as $idx => $fs) {
                $statusKey = strtolower(trim((string) $fs->key));
                if ($statusKey === '') {
                    continue;
                }

                $activeKeys[] = $statusKey;
                $cat = strtolower((string) ($fs->category ?? 'diproses'));
                $wfCategory = match ($cat) {
                    'diajukan' => 'draft',
                    'selesai' => 'completed',
                    'cancel' => 'rejected',
                    default => 'in_progress',
                };
                $wfColor = match ($cat) {
                    'selesai' => 'emerald',
                    'cancel' => 'rose',
                    'diproses' => 'amber',
                    default => 'secondary',
                };

                $allowRev = (bool) ($fs->allow_revision ?? false);
                $notifyApp = $fs->notify_applicant === null ? true : (bool) $fs->notify_applicant;
                $isTerminal = ! $allowRev && in_array($cat, ['selesai', 'cancel'], true);

                $statusAttributes = [
                    'label' => (string) $fs->label,
                    'category' => $wfCategory,
                    'color' => $wfColor,
                    'icon' => (string) ($fs->icon ?: 'ni-flag'),
                    'is_initial' => $firstProgress !== null && (int) $fs->id === (int) $firstProgress->id,
                    'is_terminal' => $isTerminal,
                    'sla_hours' => (! $isTerminal && $fs->sla_hours !== null && (int) $fs->sla_hours > 0) ? (int) $fs->sla_hours : null,
                    'sort_order' => ((int) ($fs->order ?: ($idx + 1))) * 10,
                ];

                if ($hasStatusSopFlags) {
                    $statusAttributes['allow_revision'] = $allowRev;
                    $statusAttributes['notify_applicant'] = $notifyApp;
                }

                $wfStatus = WorkflowStatus::query()->updateOrCreate(
                    [
                        'workflow_definition_id' => $def->id,
                        'key' => $statusKey,
                    ],
                    $statusAttributes
                );

                $syncedStatuses[] = [
                    'formStatus' => $fs,
                    'workflowStatus' => $wfStatus,
                ];
            }

            // Rebuild transitions cleanly from synced SOP stages
            WorkflowTransition::query()->where('workflow_definition_id', $def->id)->delete();

            // Clean up obsolete statuses only when unreferenced by states or histories
            $staleStatusIds = WorkflowStatus::query()
                ->where('workflow_definition_id', $def->id)
                ->whereNotIn('key', $activeKeys)
                ->pluck('id');

            foreach ($staleStatusIds as $staleId) {
                $inUse = WorkflowState::query()->where('current_status_id', $staleId)->exists()
                    || WorkflowHistory::query()
                        ->where(static function ($query) use ($staleId): void {
                            $query->where('from_status_id', $staleId)
                                ->orWhere('to_status_id', $staleId);
                        })
                        ->exists();

                if (! $inUse) {
                    WorkflowStatus::query()
                        ->where('workflow_definition_id', $def->id)
                        ->where('id', $staleId)
                        ->delete();
                }
            }

            $sortCounter = 10;
            foreach ($syncedStatuses as $fromEntry) {
                /** @var FormStatus $fromFs */
                $fromFs = $fromEntry['formStatus'];
                /** @var WorkflowStatus $fromWf */
                $fromWf = $fromEntry['workflowStatus'];
                if ($fromWf->is_terminal) {
                    continue;
                }

                $fromKeyUpper = strtoupper(trim((string) $fromFs->key));

                foreach ($syncedStatuses as $toEntry) {
                    /** @var FormStatus $toFs */
                    $toFs = $toEntry['formStatus'];
                    /** @var WorkflowStatus $toWf */
                    $toWf = $toEntry['workflowStatus'];

                    if ((int) $fromWf->id === (int) $toWf->id) {
                        continue;
                    }

                    $allowedFromKeys = is_array($toFs->allowed_from_keys)
                        ? array_values(array_unique(array_filter(array_map(
                            static fn ($k): string => strtoupper(trim((string) $k)),
                            $toFs->allowed_from_keys
                        ))))
                        : [];

                    if ($allowedFromKeys !== [] && ! in_array($fromKeyUpper, $allowedFromKeys, true)) {
                        continue;
                    }

                    $allowedRoles = is_array($toFs->allowed_roles)
                        ? array_values(array_filter(
                            array_map(static fn ($r): string => trim((string) $r), $toFs->allowed_roles),
                            static fn (string $r): bool => $r !== '' && strtoupper($r) !== 'SUPER-ADMIN'
                        ))
                        : [];

                    $allowRequester = (bool) ($toFs->allow_requester ?? false)
                        || ((bool) ($fromFs->allow_revision ?? false) && (bool) $toWf->is_initial);

                    $transitionAttributes = [
                        'workflow_definition_id' => $def->id,
                        'name' => (string) $toFs->label,
                        'from_status_id' => $fromWf->id,
                        'to_status_id' => $toWf->id,
                        'allowed_roles' => $allowedRoles !== [] ? $allowedRoles : null,
                        'requires_note' => (bool) ($toFs->requires_note ?? false),
                        'is_rejection' => strtolower((string) $toFs->category) === 'cancel',
                        'sort_order' => $sortCounter,
                    ];

                    if ($hasTransitionRequester) {
                        $transitionAttributes['allow_requester'] = $allowRequester;
                    }

                    WorkflowTransition::query()->create($transitionAttributes);
                    $sortCounter += 10;
                }
            }

            return $def->load(['statuses', 'transitions']);
        });
    }
}
