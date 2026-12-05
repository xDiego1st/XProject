<?php

declare(strict_types=1);

namespace App\Livewire\Platform\TaskQueue;

use App\Platform\TaskQueue\JobProgress;
use App\Platform\TaskQueue\SchedulerTaskRecoveryService;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use Illuminate\Support\Facades\Auth;
use Livewire\Attributes\On;
use Livewire\Attributes\Renderless;
use Livewire\Component;

class GlobalSchedulerTaskDock extends Component
{
    use WithProgressiveDeferredLoad;

    /**
     * Active/recent Scheduler Task V.1.0 items for the authenticated user.
     *
     * @var array<int, array<string, mixed>>
     */
    public array $tasks = [];

    public ?string $activeToken = null;

    /**
     * Always starts collapsed into Smart Capsule on page load / navigation.
     */
    public bool $startCollapsed = true;

    public function mount(): void
    {
        $this->startCollapsed = true;
        $this->readyToLoad = true;
        $this->loadTasks();
    }

    public function loadDataInit(): void
    {
        $this->readyToLoad = true;
        $this->loadTasks();
    }

    #[On('scheduler-task-started')]
    public function onTaskStarted(?string $token = null): void
    {
        $this->readyToLoad = true;
        $this->loadTasks($token);
        $this->startCollapsed = false;
    }

    #[On('scheduler-task-dismissed')]
    #[On('scheduler-task-cancelled')]
    public function onTaskDismissed(?string $token = null): void
    {
        $this->readyToLoad = true;
        $this->loadTasks();
    }

    /**
     * Lightweight renderless poll endpoint called only when active tasks exist.
     *
     * @return array{tasks: array<int, array<string, mixed>>, has_running: bool}
     */
    #[Renderless]
    public function fetchTasksJson(): array
    {
        if (! Auth::check()) {
            return [
                'tasks' => [],
                'has_running' => false,
            ];
        }

        $tasks = JobProgress::forUserClient((int) Auth::id(), true);
        $hasRunning = collect($tasks)->contains(
            static fn (array $task): bool => in_array($task['status'] ?? null, ['running', 'retrying'], true)
        );

        return [
            'tasks' => $tasks,
            'has_running' => $hasRunning,
        ];
    }

    /**
     * Synchronize dependent components when one or more tasks finish/fail.
     *
     * @param  array<int, string>  $finishedTokens
     */
    public function syncCompletedTasks(array $finishedTokens = []): void
    {
        $this->loadTasks();

        $this->dispatch('refreshNotifications');
        $this->dispatch('reloadTable');
        $this->dispatch('refreshDashboard');
        $this->dispatch('refresh-sidebar-counters');
        $this->dispatch('scheduler-task-finished', tokens: array_values($finishedTokens));
    }

    /**
     * @return array{ok: bool, message: string, task?: array<string, mixed>|null}
     */
    public function cancelTask(string $token): array
    {
        if (! Auth::check()) {
            return ['ok' => false, 'message' => 'Unauthenticated.'];
        }

        $result = app(SchedulerTaskRecoveryService::class)->cancelForUser((int) Auth::id(), $token);
        $this->loadTasks($token);
        $this->dispatch('scheduler-task-cancelled', token: $token);
        $this->dispatch('reloadTable');

        return $result;
    }

    /**
     * @return array{ok: bool, message: string, task?: array<string, mixed>|null}
     */
    public function retryTask(string $token): array
    {
        if (! Auth::check()) {
            return ['ok' => false, 'message' => 'Unauthenticated.'];
        }

        $result = app(SchedulerTaskRecoveryService::class)->retryForUser((int) Auth::id(), $token);
        $this->loadTasks($token);

        if ($result['ok'] ?? false) {
            $this->startCollapsed = false;
            $this->dispatch('scheduler-task-started', token: $token);
        }

        return $result;
    }

    public function dismissTask(string $token): void
    {
        if (! Auth::check()) {
            return;
        }

        JobProgress::dismissForUser((int) Auth::id(), $token);
        $this->loadTasks();
        $this->dispatch('scheduler-task-dismissed', token: $token);
    }

    public function dismissAllFinished(): void
    {
        if (! Auth::check()) {
            return;
        }

        $userId = (int) Auth::id();
        $tasks = JobProgress::forUserClient($userId, true);

        foreach ($tasks as $task) {
            if (! in_array($task['status'] ?? null, ['running', 'retrying'], true) && ! empty($task['token'])) {
                JobProgress::dismissForUser($userId, (string) $task['token']);
            }
        }

        $this->loadTasks();
        $this->dispatch('scheduler-task-dismissed', token: null);
    }

    protected function loadTasks(?string $preferToken = null): void
    {
        if (! Auth::check()) {
            $this->tasks = [];
            $this->activeToken = null;

            return;
        }

        $this->tasks = JobProgress::forUserClient((int) Auth::id(), true);

        if ($this->tasks === []) {
            $this->activeToken = null;

            return;
        }

        $availableTokens = array_column($this->tasks, 'token');

        if ($preferToken !== null && in_array($preferToken, $availableTokens, true)) {
            $this->activeToken = $preferToken;
        } elseif ($this->activeToken !== null && in_array($this->activeToken, $availableTokens, true)) {
            // Keep currently selected tab
        } else {
            $this->activeToken = (string) ($this->tasks[0]['token'] ?? '');
        }
    }

    public function render()
    {
        return view('livewire.platform.task-queue.global-scheduler-task-dock');
    }
}
