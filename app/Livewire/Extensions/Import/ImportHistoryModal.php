<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\Import;

use App\Extensions\ImportExport\Enums\ImportJobStatus;
use App\Extensions\ImportExport\ImportExportExtension;
use App\Extensions\ImportExport\Models\ImportJob;
use App\Extensions\ImportExport\Services\ImportAdapterRegistry;
use App\Extensions\ImportExport\Services\ImportReportExportService;
use App\Models\User;
use App\Platform\Iam\FeatureFlagService;
use App\Platform\UI\Traits\WithCustomPagination;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class ImportHistoryModal extends Component
{
    use WithCustomPagination;

    #[Locked]
    public string $adapter = 'users';

    public bool $isOpen = false;

    public string $statusFilter = 'all';

    public function boot(): void
    {
        if (! $this->isImportExportEnabled()) {
            return;
        }

        if (! app()->bound(ImportAdapterRegistry::class)) {
            app(ImportExportExtension::class)->boot();
        }
    }

    protected function selectionPageName(): string
    {
        return 'importHistoryPage';
    }

    public function mount(string $adapter = 'users'): void
    {
        if (! $this->isImportExportEnabled()) {
            $this->adapter = $adapter !== '' ? $adapter : 'users';
            $this->isOpen = false;

            return;
        }

        $registry = app(ImportAdapterRegistry::class);
        $this->adapter = $registry->has($adapter) ? $adapter : ($registry->registeredKeys()[0] ?? 'users');
    }

    #[On('open-import-history-modal')]
    public function openModal(?string $adapter = null): void
    {
        $this->ensureImportExportEnabled($this->actor());

        $registry = app(ImportAdapterRegistry::class);
        if (is_string($adapter) && $adapter !== '' && $registry->has($adapter)) {
            $this->adapter = $adapter;
        }

        $this->isOpen = true;
        $this->resetPage($this->selectionPageName());
    }

    public function closeModal(): void
    {
        $this->isOpen = false;
    }

    public function updatedStatusFilter(): void
    {
        $this->resetPage($this->selectionPageName());
    }

    public function resumeJob(int $jobId): void
    {
        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);
        $job = ImportJob::findOrFail($jobId);
        Gate::forUser($actor)->authorize('update', $job);

        $this->isOpen = false;
        $this->dispatch('close-import-history-modal');
        $this->dispatch('load-import-job-into-wizard', jobId: $job->id);
    }

    public function reprocessJob(int $jobId): void
    {
        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);
        $job = ImportJob::findOrFail($jobId);
        Gate::forUser($actor)->authorize('view', $job);

        $newJob = app(ImportReportExportService::class)->createReprocessJobFromFailedRows($job, $actor);

        $this->isOpen = false;
        $this->dispatch('close-import-history-modal');
        $this->dispatch('load-import-job-into-wizard', jobId: $newJob->id);
    }

    public function deleteJob(int $jobId): void
    {
        $actor = $this->actor();
        $this->ensureImportExportEnabled($actor);
        $job = ImportJob::with('files')->findOrFail($jobId);
        Gate::forUser($actor)->authorize('delete', $job);

        foreach ($job->files as $file) {
            if (is_string($file->file_path) && $file->file_path !== '') {
                Storage::disk($file->disk ?: 'private')->delete($file->file_path);
            }
        }

        if (is_string($job->error_report_path) && $job->error_report_path !== '') {
            Storage::disk('private')->delete($job->error_report_path);
        }

        $job->delete();
        $this->alertMessage('success', 'Riwayat Dihapus', 'Sesi impor beserta berkas privatnya berhasil dihapus.');
    }

    public function search(): Builder
    {
        $actor = Auth::user();
        if (! $actor instanceof User || ! $this->isImportExportEnabled($actor)) {
            return ImportJob::query()->whereRaw('1 = 0');
        }

        $query = ImportJob::query()
            ->with(['files', 'creator'])
            ->orderByDesc('created_at');

        if ($this->adapter !== '' && $this->adapter !== 'all') {
            $query->where('adapter_key', $this->adapter);
        }

        if (! $actor->hasRole('SUPER-ADMIN')) {
            $query->where('created_by', $actor->id);
        }

        if ($this->statusFilter !== 'all') {
            $query->where('status', $this->statusFilter);
        }

        $term = trim((string) ($this->textSearch ?? ''));
        if ($term !== '') {
            $driver = DB::connection()->getDriverName();
            $op = $driver === 'pgsql' ? 'ILIKE' : 'LIKE';
            $like = '%'.$term.'%';
            $query->where(function (Builder $sub) use ($op, $like): void {
                $sub->where('job_uuid', $op, $like)
                    ->orWhere('adapter_key', $op, $like)
                    ->orWhereHas('files', function (Builder $f) use ($op, $like): void {
                        $f->where('original_name', $op, $like);
                    });
            });
        }

        return $query;
    }

    public function render(): View
    {
        $emptyPaginator = new LengthAwarePaginator([], 0, (int) $this->perPage, 1);

        if (! $this->isOpen || ! $this->isImportExportEnabled()) {
            $this->isOpen = false;

            return view('livewire.extensions.import.import-history-modal', [
                'jobs' => $emptyPaginator,
                'historyStats' => [
                    'total' => 0,
                    'completed' => 0,
                    'completed_with_errors' => 0,
                    'in_progress' => 0,
                    'failed' => 0,
                ],
            ]);
        }

        $jobs = $this->search()->paginate((int) $this->perPage, ['*'], $this->selectionPageName());
        $stats = $this->computeHistoryStats();

        return view('livewire.extensions.import.import-history-modal', [
            'jobs' => $jobs,
            'historyStats' => $stats,
        ]);
    }

    /**
     * Single-pass portable conditional aggregation using SUM(CASE WHEN ...).
     *
     * @return array<string, int>
     */
    private function computeHistoryStats(): array
    {
        $actor = Auth::user();
        if (! $actor instanceof User) {
            return ['total' => 0, 'completed' => 0, 'completed_with_errors' => 0, 'in_progress' => 0, 'failed' => 0];
        }

        $base = ImportJob::query();
        if ($this->adapter !== '' && $this->adapter !== 'all') {
            $base->where('adapter_key', $this->adapter);
        }
        if (! $actor->hasRole('SUPER-ADMIN')) {
            $base->where('created_by', $actor->id);
        }

        $completedVal = ImportJobStatus::Completed->value;
        $cweVal = ImportJobStatus::CompletedWithErrors->value;
        $failedVal = ImportJobStatus::Failed->value;
        $execVal = ImportJobStatus::Executing->value;
        $valVal = ImportJobStatus::Validating->value;

        $row = $base->selectRaw('
            COUNT(*) as total_count,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as completed_count,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as cwe_count,
            SUM(CASE WHEN status IN (?, ?) THEN 1 ELSE 0 END) as active_count,
            SUM(CASE WHEN status = ? THEN 1 ELSE 0 END) as failed_count
        ', [$completedVal, $cweVal, $execVal, $valVal, $failedVal])->first();

        return [
            'total' => (int) ($row->total_count ?? 0),
            'completed' => (int) ($row->completed_count ?? 0),
            'completed_with_errors' => (int) ($row->cwe_count ?? 0),
            'in_progress' => (int) ($row->active_count ?? 0),
            'failed' => (int) ($row->failed_count ?? 0),
        ];
    }

    private function isImportExportEnabled(?User $user = null): bool
    {
        if (! (bool) config('platform.extensions.import_export.enabled', true)) {
            return false;
        }

        if (! app(ImportExportExtension::class)->isEnabled()) {
            return false;
        }

        $resolvedUser = $user ?? Auth::user();

        return app(FeatureFlagService::class)->isEnabled(
            'module.import_export',
            $resolvedUser instanceof User ? $resolvedUser : null
        );
    }

    private function ensureImportExportEnabled(?User $user = null): void
    {
        if (! $this->isImportExportEnabled($user)) {
            $this->isOpen = false;
            abort(403, 'Modul Import & Export sedang dinonaktifkan.');
        }
    }

    private function actor(): User
    {
        $user = Auth::user();
        if (! $user instanceof User) {
            abort(403, 'Autentikasi diperlukan.');
        }

        return $user;
    }
}
