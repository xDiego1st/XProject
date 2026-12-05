<?php

declare(strict_types=1);

namespace App\Livewire\Platform\System;

use App\Models\ScheduledTaskLog;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\SchedulerAllowlistService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use App\Policies\SchedulerMonitorPolicy;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class SchedulerMonitor extends Component
{
    use WithCustomPagination, WithProgressiveDeferredLoad, WithTableFilter;

    public string $filter_status = '';

    /**
     * @var array<int, array{value: string, label: string}>
     */
    public array $statusOptions = [];

    #[Locked]
    public ?string $pendingTaskId = null;

    #[Locked]
    public string $pendingTaskLabel = '';

    public string $sudoPassword = '';

    /**
     * Allowlisted methods permitted via sudo password confirmation callback.
     *
     * @var array<int, string>
     */
    private const SUDO_ALLOWED_METHODS = [
        'executeRun',
    ];

    /**
     * Allowlisted sort columns (NFR-SEC-006).
     *
     * @var array<int, string>
     */
    private const SORTABLE_COLUMNS = [
        'id',
        'command_name',
        'status',
        'duration_ms',
        'created_at',
    ];

    public function mount(): void
    {
        $this->sortColumn = 'created_at';
        $this->sortDirection = 'desc';

        $this->authorize('viewAny', SchedulerMonitorPolicy::class);

        $this->bulkModel = ScheduledTaskLog::class;
        $this->bulkAction = 'delete';

        $this->statusOptions = [
            ['value' => '', 'label' => 'Semua Status'],
            ['value' => 'success', 'label' => 'Success'],
            ['value' => 'completed', 'label' => 'Completed'],
            ['value' => 'failed', 'label' => 'Failed'],
            ['value' => 'pending', 'label' => 'Pending'],
        ];

        $this->mountWithProgressiveDeferredLoad();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_status' => [],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusOptions',
                'col' => 'col-md-6',
            ],
        ];
    }

    /**
     * Trigger manual run strictly by allowlist SHA-256 task ID (never raw Artisan command string).
     */
    public function triggerRun(string $taskId): void
    {
        $this->authorize('manage', SchedulerMonitorPolicy::class);

        $service = app(SchedulerAllowlistService::class);
        $task = $service->resolveAllowedTask($taskId);

        if ($task === null) {
            // Will record security incident and throw AuthorizationException (403)
            $service->runTaskByAllowlistId($taskId, auth()->id());

            return;
        }

        $this->pendingTaskId = $task['id'];
        $this->pendingTaskLabel = (string) $task['signature'];

        if (app(SudoModeService::class)->isActive()) {
            $this->alertEvent(
                'warning',
                'Jalankan Tugas Manual?',
                "Anda akan mengeksekusi [{$this->pendingTaskLabel}] secara manual.",
                'executeRun',
                ['task_id' => $task['id']]
            );

            return;
        }

        $this->confirmWithPassword(
            'executeRun',
            [['task_id' => $task['id']]],
            [
                'title' => 'Konfirmasi Sudo Diperlukan',
                'text' => "Masukkan kata sandi Anda untuk menjalankan [{$this->pendingTaskLabel}] secara manual (berlaku 10 menit).",
                'icon' => 'warning',
            ]
        );
    }

    /**
     * Override WithSweetAlert::verifyPasswordAndCall to activate 10-minute SudoModeService.
     *
     * @throws AuthorizationException
     */
    public function verifyPasswordAndCall(string $password, string $method, array $params = []): void
    {
        $this->authorize('manage', SchedulerMonitorPolicy::class);

        if (! in_array($method, self::SUDO_ALLOWED_METHODS, true)) {
            throw new AuthorizationException('Metode aksi sudo tidak diizinkan.');
        }

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user || $password === '' || ! Hash::check($password, (string) $user->password)) {
            $this->alertMessageError('Autentikasi gagal! Kata sandi yang Anda masukkan salah.');

            return;
        }

        $sudo->markConfirmed();
        $this->{$method}(...$params);
    }

    /**
     * Confirm sudo password from modal form and execute allowlisted task.
     *
     * @throws ValidationException
     */
    public function confirmAndRunTask(): void
    {
        $this->authorize('manage', SchedulerMonitorPolicy::class);

        $user = auth()->user();
        $sudo = app(SudoModeService::class);

        if (! $user || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
            throw ValidationException::withMessages([
                'sudoPassword' => 'Kata sandi konfirmasi tidak valid.',
            ]);
        }

        $this->sudoPassword = '';
        $this->executeRun(['task_id' => (string) $this->pendingTaskId]);
    }

    #[On('executeRun')]
    public function executeRun(mixed $data = null): void
    {
        $this->authorize('manage', SchedulerMonitorPolicy::class);

        $taskId = is_array($data)
            ? (string) ($data['task_id'] ?? '')
            : (is_string($data) ? $data : '');

        $service = app(SchedulerAllowlistService::class);

        // Enforce strict allowlist FIRST so raw command injection attempts are always logged & rejected (403)
        $task = $service->resolveAllowedTask($taskId);
        if ($task === null) {
            $service->runTaskByAllowlistId($taskId, auth()->id());

            return;
        }

        // Enforce 10-minute server-side sudo mode (NFR-SEC-009)
        app(SudoModeService::class)->requireActive('Konfirmasi password (sudo mode 10 menit) diperlukan untuk menjalankan tugas scheduler secara manual.');

        $result = $service->runTaskByAllowlistId($task['id'], auth()->id());

        $this->pendingTaskId = null;
        $this->pendingTaskLabel = '';
        $this->dispatch('close-modal', id: 'schedulerSudoModal');

        if ($result['success']) {
            $this->alertMessage('success', 'Berhasil', $result['message'] ?? 'Tugas berhasil dieksekusi.');
        } else {
            $this->alertMessage('error', 'Gagal', $result['message'] ?? 'Tugas gagal dieksekusi. Silakan periksa log.');
        }
    }

    public function search()
    {
        $service = app(SchedulerAllowlistService::class);
        $query = $service->getExecutionHistoryQuery();

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('command_name', $likeOp, '%'.$this->textSearch.'%');
        }

        if (! empty($this->filter_status)) {
            $query->where('status', $this->filter_status);
        }

        return $query;
    }

    public function render()
    {
        $service = app(SchedulerAllowlistService::class);
        $tasks = $this->readyToLoad ? $service->getScheduledTasks() : [];

        $query = $this->search();
        $safeSort = in_array((string) $this->sortColumn, self::SORTABLE_COLUMNS, true)
            ? (string) $this->sortColumn
            : 'created_at';
        $safeDir = strtolower((string) $this->sortDirection) === 'asc' ? 'asc' : 'desc';

        $historyLogs = $query->orderBy($safeSort, $safeDir)->paginate((int) $this->perPage);
        $this->totalData = $historyLogs->total();

        return view('livewire.system.scheduler-monitor', [
            'tasks' => $tasks,
            'historyLogs' => $historyLogs,
            'canManage' => auth()->user()?->can('manage', SchedulerMonitorPolicy::class) ?? false,
        ])
            ->layout('layouts.base')
            ->layoutData(['title' => 'Scheduler Monitor']);
    }
}
