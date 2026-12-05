<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\Workflow;

use App\Extensions\Workflow\Models\WorkflowDefinition;
use App\Extensions\Workflow\Models\WorkflowState;
use App\Extensions\Workflow\Models\WorkflowStatus;
use App\Extensions\Workflow\Models\WorkflowTransition;
use App\Extensions\Workflow\Services\WorkflowEngineService;
use App\Models\User;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;
use Livewire\Component;

class WorkflowStudio extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    #[Url(as: 'tab')]
    public string $activeTab = 'definitions';

    public string $search = '';

    // Create Definition Modal
    public bool $showCreateDefinitionModal = false;

    public string $defName = '';

    public string $defKey = '';

    public string $defDescription = '';

    public string $defSubjectType = 'App\\Extensions\\DynamicForms\\Models\\FormSubmission';

    // Manage Definition Drawer/Modal (Statuses & Transitions)
    public ?int $selectedDefinitionId = null;

    public string $statusKey = '';

    public string $statusLabel = '';

    public string $statusCategory = 'in_progress';

    public ?int $statusSlaHours = null;

    public bool $statusIsInitial = false;

    public bool $statusIsTerminal = false;

    public string $transName = '';

    public string $transFromStatusId = '';

    public string $transToStatusId = '';

    public bool $transRequiresNote = false;

    public bool $transIsRejection = false;

    // Transition Execution Modal
    public bool $showTransitionModal = false;

    public ?int $activeStateId = null;

    public string $selectedTransitionId = '';

    public string $transitionNote = '';

    // History Modal
    public bool $showHistoryModal = false;

    public ?int $historyStateId = null;

    public function mount(): void
    {
        if (Gate::denies('viewAny', WorkflowDefinition::class)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Workflow Studio.');
        }

        if (! in_array($this->activeTab, ['definitions', 'instances'], true)) {
            $this->activeTab = 'definitions';
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function setTab(string $tab): void
    {
        if (in_array($tab, ['definitions', 'instances'], true)) {
            $this->activeTab = $tab;
            $this->resetPage();
        }
    }

    public function seedStandardWorkflow(): void
    {
        if (Gate::denies('create', WorkflowDefinition::class)) {
            abort(403);
        }

        $def = app(WorkflowEngineService::class)->seedDefaultApprovalTemplate(Auth::user());
        $this->selectedDefinitionId = $def->id;
        $this->dispatch('sweet-alert', icon: 'success', title: 'Template Siap', text: "Workflow '{$def->name}' berhasil disiapkan.");
    }

    public function openCreateDefinitionModal(): void
    {
        if (Gate::denies('create', WorkflowDefinition::class)) {
            abort(403);
        }

        $this->reset(['defName', 'defKey', 'defDescription']);
        $this->defSubjectType = 'App\\Extensions\\DynamicForms\\Models\\FormSubmission';
        $this->resetValidation();
        $this->showCreateDefinitionModal = true;
    }

    public function closeCreateDefinitionModal(): void
    {
        $this->showCreateDefinitionModal = false;
    }

    public function createDefinition(): void
    {
        if (Gate::denies('create', WorkflowDefinition::class)) {
            abort(403);
        }

        if (trim($this->defKey) === '' && trim($this->defName) !== '') {
            $this->defKey = Str::slug($this->defName, '_');
        }

        $this->validate([
            'defName' => ['required', 'string', 'min:3', 'max:150'],
            'defKey' => ['required', 'string', 'min:2', 'max:100', 'regex:/^[a-z0-9_\-]+$/', 'unique:workflow_definitions,key'],
            'defDescription' => ['nullable', 'string', 'max:1000'],
            'defSubjectType' => ['nullable', 'string', 'max:150'],
        ]);

        $def = WorkflowDefinition::query()->create([
            'key' => strtolower(trim($this->defKey)),
            'name' => trim($this->defName),
            'description' => trim($this->defDescription) !== '' ? trim($this->defDescription) : null,
            'subject_type' => trim($this->defSubjectType) !== '' ? trim($this->defSubjectType) : null,
            'is_active' => true,
            'created_by' => Auth::id(),
        ]);

        $this->selectedDefinitionId = $def->id;
        $this->showCreateDefinitionModal = false;
        $this->dispatch('sweet-alert', icon: 'success', title: 'Workflow Dibuat', text: "Definisi workflow '{$def->name}' berhasil dibuat.");
    }

    public function selectDefinition(int $id): void
    {
        $this->selectedDefinitionId = $this->selectedDefinitionId === $id ? null : $id;
        $this->reset(['statusKey', 'statusLabel', 'statusSlaHours', 'transName', 'transFromStatusId', 'transToStatusId']);
    }

    public function addStatus(): void
    {
        if (Gate::denies('create', WorkflowDefinition::class) || $this->selectedDefinitionId === null) {
            abort(403);
        }

        $def = WorkflowDefinition::query()->findOrFail($this->selectedDefinitionId);
        if (trim($this->statusKey) === '' && trim($this->statusLabel) !== '') {
            $this->statusKey = Str::slug($this->statusLabel, '_');
        }

        $this->validate([
            'statusKey' => ['required', 'string', 'min:2', 'max:80', 'regex:/^[a-z0-9_\-]+$/'],
            'statusLabel' => ['required', 'string', 'min:2', 'max:120'],
            'statusCategory' => ['required', 'in:draft,in_progress,approved,rejected,completed'],
            'statusSlaHours' => ['nullable', 'integer', 'min:1', 'max:8760'],
        ]);

        if ($this->statusIsInitial) {
            WorkflowStatus::query()->where('workflow_definition_id', $def->id)->update(['is_initial' => false]);
        }

        WorkflowStatus::query()->updateOrCreate(
            ['workflow_definition_id' => $def->id, 'key' => strtolower(trim($this->statusKey))],
            [
                'label' => trim($this->statusLabel),
                'category' => $this->statusCategory,
                'color' => match ($this->statusCategory) {
                    'approved', 'completed' => 'emerald',
                    'rejected' => 'rose',
                    'in_progress' => 'amber',
                    default => 'secondary',
                },
                'is_initial' => $this->statusIsInitial || $def->statuses()->count() === 0,
                'is_terminal' => $this->statusIsTerminal,
                'sla_hours' => $this->statusSlaHours ?: null,
                'sort_order' => ($def->statuses()->count() + 1) * 10,
            ]
        );

        $this->reset(['statusKey', 'statusLabel', 'statusSlaHours', 'statusIsInitial', 'statusIsTerminal']);
        $this->dispatch('sweet-alert', icon: 'success', title: 'Status Disimpan', text: 'Tahapan status workflow berhasil ditambahkan.');
    }

    public function addTransition(): void
    {
        if (Gate::denies('create', WorkflowDefinition::class) || $this->selectedDefinitionId === null) {
            abort(403);
        }

        $def = WorkflowDefinition::query()->findOrFail($this->selectedDefinitionId);

        $this->validate([
            'transName' => ['required', 'string', 'min:2', 'max:120'],
            'transFromStatusId' => ['required', 'integer', 'exists:workflow_statuses,id'],
            'transToStatusId' => ['required', 'integer', 'exists:workflow_statuses,id', 'different:transFromStatusId'],
        ]);

        WorkflowTransition::query()->create([
            'workflow_definition_id' => $def->id,
            'name' => trim($this->transName),
            'from_status_id' => (int) $this->transFromStatusId,
            'to_status_id' => (int) $this->transToStatusId,
            'allowed_roles' => ['SUPER-ADMIN', 'ADMIN', 'MANAGER'],
            'requires_note' => $this->transRequiresNote || $this->transIsRejection,
            'is_rejection' => $this->transIsRejection,
            'sort_order' => ($def->transitions()->count() + 1) * 10,
        ]);

        $this->reset(['transName', 'transFromStatusId', 'transToStatusId', 'transRequiresNote', 'transIsRejection']);
        $this->dispatch('sweet-alert', icon: 'success', title: 'Transisi Ditambahkan', text: 'Aturan perpindahan status berhasil disimpan.');
    }

    public function openTransitionModal(int $stateId): void
    {
        if (Gate::denies('transition', WorkflowDefinition::class)) {
            abort(403);
        }

        $this->activeStateId = $stateId;
        $this->selectedTransitionId = '';
        $this->transitionNote = '';
        $this->resetValidation();
        $this->showTransitionModal = true;
    }

    public function closeTransitionModal(): void
    {
        $this->showTransitionModal = false;
        $this->activeStateId = null;
        $this->selectedTransitionId = '';
        $this->transitionNote = '';
    }

    public function executeTransition(): void
    {
        $actor = Auth::user();
        if (! $actor instanceof User || $this->activeStateId === null) {
            abort(403);
        }

        $this->validate([
            'selectedTransitionId' => ['required', 'integer', 'exists:workflow_transitions,id'],
            'transitionNote' => ['nullable', 'string', 'max:1000'],
        ]);

        $state = WorkflowState::query()->findOrFail($this->activeStateId);

        try {
            app(WorkflowEngineService::class)->transition(
                $state,
                (int) $this->selectedTransitionId,
                $actor,
                $this->transitionNote
            );
        } catch (ValidationException $e) {
            foreach ($e->errors() as $field => $messages) {
                $this->addError($field === 'note' ? 'transitionNote' : 'selectedTransitionId', $messages[0] ?? 'Validasi gagal.');
            }

            return;
        }

        $this->closeTransitionModal();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Transisi Berhasil', text: 'Status workflow telah diperbarui dan dicatat di audit trail.');
    }

    public function openHistoryModal(int $stateId): void
    {
        $this->historyStateId = $stateId;
        $this->showHistoryModal = true;
    }

    public function closeHistoryModal(): void
    {
        $this->showHistoryModal = false;
        $this->historyStateId = null;
    }

    public function search()
    {
        if ($this->activeTab === 'instances') {
            return WorkflowState::query()
                ->with(['definition', 'currentStatus', 'updater'])
                ->orderByDesc('updated_at');
        }

        $query = WorkflowDefinition::query()
            ->withCount(['statuses', 'transitions', 'states']);

        if ($this->search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = "%{$this->search}%";
            $query->where(static function ($q) use ($likeOp, $term): void {
                $q->where('name', $likeOp, $term)->orWhere('key', $likeOp, $term);
            });
        }

        return $query->orderByDesc('created_at');
    }

    public function render()
    {
        $service = app(WorkflowEngineService::class);
        $hasTables = $service->hasTables();
        $stats = ['definitions' => 0, 'instances' => 0, 'overdue' => 0, 'rejected' => 0];
        $records = null;
        $selectedDef = null;
        $activeState = null;
        $availableTransitions = collect();
        $historyState = null;

        if ($this->readyToLoad && $hasTables) {
            $stats['definitions'] = (int) WorkflowDefinition::query()->count();
            $stats['instances'] = (int) WorkflowState::query()->count();
            $stats['overdue'] = (int) WorkflowState::query()
                ->whereNotNull('sla_due_at')
                ->where('sla_due_at', '<', now())
                ->whereHas('currentStatus', static fn ($q) => $q->where('is_terminal', false))
                ->count();
            $stats['rejected'] = (int) WorkflowState::query()->where('is_rejected', true)->count();

            $records = $this->search()->paginate($this->perPage);

            if ($this->selectedDefinitionId !== null) {
                $selectedDef = WorkflowDefinition::with(['statuses', 'transitions.fromStatus', 'transitions.toStatus'])->find($this->selectedDefinitionId);
            }

            if ($this->showTransitionModal && $this->activeStateId !== null && Auth::user() instanceof User) {
                $activeState = WorkflowState::with(['definition', 'currentStatus'])->find($this->activeStateId);
                if ($activeState instanceof WorkflowState) {
                    $availableTransitions = $service->availableTransitions($activeState, Auth::user());
                }
            }

            if ($this->showHistoryModal && $this->historyStateId !== null) {
                $historyState = WorkflowState::with(['definition', 'currentStatus', 'histories.fromStatus', 'histories.toStatus', 'histories.actor'])->find($this->historyStateId);
            }
        }

        return view('livewire.extensions.workflow.workflow-studio', [
            'records' => $records,
            'stats' => $stats,
            'selectedDef' => $selectedDef,
            'activeState' => $activeState,
            'availableTransitions' => $availableTransitions,
            'historyState' => $historyState,
            'canManage' => Gate::allows('create', WorkflowDefinition::class),
            'canTransition' => Gate::allows('transition', WorkflowDefinition::class),
        ])->layout('layouts.base')->layoutData(['title' => 'Workflow Studio']);
    }
}
