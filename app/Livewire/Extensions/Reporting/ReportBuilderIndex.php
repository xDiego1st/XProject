<?php

declare(strict_types=1);

namespace App\Livewire\Extensions\Reporting;

use App\Extensions\Reporting\Models\SavedReport;
use App\Extensions\Reporting\Services\ReportBuilderService;
use App\Models\User;
use App\Platform\Contracts\ReportSourceRegistry;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithCustomPagination;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Component;

class ReportBuilderIndex extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;

    public string $search = '';

    public bool $showCreateModal = false;

    public string $reportName = '';

    public string $sourceKey = 'users';

    /** @var array<int, string> */
    public array $selectedColumns = [];

    public string $format = 'xlsx';

    public string $dateFrom = '';

    public string $dateTo = '';

    public function mount(): void
    {
        if (Gate::denies('viewAny', SavedReport::class)) {
            abort(403, 'Anda tidak memiliki izin untuk mengakses Report Builder.');
        }

        $this->mountWithProgressiveDeferredLoad();
    }

    public function updatedSourceKey(): void
    {
        $source = app(ReportSourceRegistry::class)->get($this->sourceKey);
        $this->selectedColumns = $source ? array_keys($source->columns()) : [];
    }

    public function openCreateModal(): void
    {
        if (Gate::denies('create', SavedReport::class)) {
            abort(403);
        }

        $user = Auth::user();
        $sources = $user instanceof User ? app(ReportSourceRegistry::class)->authorizedFor($user) : [];
        $firstKey = array_key_first($sources) ?? 'users';

        $this->reportName = '';
        $this->sourceKey = (string) $firstKey;
        $this->selectedColumns = isset($sources[$firstKey]) ? array_keys($sources[$firstKey]->columns()) : [];
        $this->format = 'xlsx';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetValidation();
        $this->showCreateModal = true;
    }

    public function closeCreateModal(): void
    {
        $this->showCreateModal = false;
    }

    public function saveReport(): void
    {
        $user = Auth::user();
        if (! $user instanceof User || Gate::denies('create', SavedReport::class)) {
            abort(403);
        }

        $authorized = app(ReportSourceRegistry::class)->authorizedFor($user);
        $allowedKeys = array_keys($authorized);

        $this->validate([
            'reportName' => ['required', 'string', 'min:3', 'max:160'],
            'sourceKey' => ['required', 'in:'.implode(',', $allowedKeys ?: ['none'])],
            'selectedColumns' => ['required', 'array', 'min:1'],
            'format' => ['required', 'in:xlsx,csv'],
            'dateFrom' => ['nullable', 'date'],
            'dateTo' => ['nullable', 'date', 'after_or_equal:dateFrom'],
        ]);

        SavedReport::query()->create([
            'name' => trim($this->reportName),
            'source_key' => $this->sourceKey,
            'selected_columns' => array_values($this->selectedColumns),
            'filters' => array_filter([
                'date_from' => trim($this->dateFrom) ?: null,
                'date_to' => trim($this->dateTo) ?: null,
            ]),
            'format' => $this->format,
            'created_by' => $user->id,
        ]);

        $this->showCreateModal = false;
        $this->dispatch('sweet-alert', icon: 'success', title: 'Laporan Tersimpan', text: 'Definisi laporan baru berhasil disimpan dan siap dieksekusi.');
    }

    public function runReport(int $id): void
    {
        $user = Auth::user();
        $report = SavedReport::query()->findOrFail($id);
        if (! $user instanceof User || Gate::denies('export', $report)) {
            abort(403);
        }

        $executed = app(ReportBuilderService::class)->execute($report, $user);
        $this->dispatch('sweet-alert', icon: 'success', title: 'Ekspor Selesai', text: "Laporan '{$executed->name}' selesai ({$executed->last_row_count} baris) dan siap diunduh.");
    }

    public function deleteReport(int $id): void
    {
        $report = SavedReport::query()->findOrFail($id);
        if (Gate::denies('delete', $report)) {
            abort(403);
        }

        $report->delete();
        $this->dispatch('sweet-alert', icon: 'success', title: 'Terhapus', text: 'Laporan tersimpan telah dihapus.');
    }

    public function search()
    {
        $query = SavedReport::query()->with('creator');
        if ($this->search !== '') {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $query->where('name', $likeOp, "%{$this->search}%");
        }

        return $query->orderByDesc('created_at');
    }

    public function render()
    {
        $user = Auth::user();
        $hasTable = Schema::hasTable('saved_reports');
        $authorizedSources = $user instanceof User ? app(ReportSourceRegistry::class)->authorizedFor($user) : [];
        $stats = ['saved' => 0, 'sources' => count($authorizedSources), 'exported' => 0, 'rows' => 0];
        $records = null;

        if ($this->readyToLoad && $hasTable) {
            $stats['saved'] = (int) SavedReport::query()->count();
            $stats['exported'] = (int) SavedReport::query()->whereNotNull('last_run_at')->count();
            $stats['rows'] = (int) SavedReport::query()->sum('last_row_count');
            $records = $this->search()->paginate($this->perPage);
        }

        $activeSourceColumns = isset($authorizedSources[$this->sourceKey])
            ? $authorizedSources[$this->sourceKey]->columns()
            : [];

        return view('livewire.extensions.reporting.report-builder-index', [
            'records' => $records,
            'stats' => $stats,
            'authorizedSources' => $authorizedSources,
            'activeSourceColumns' => $activeSourceColumns,
            'canManage' => Gate::allows('create', SavedReport::class),
        ])->layout('layouts.base')->layoutData(['title' => 'Declarative Report Builder']);
    }
}
