# Standard Rule: Mandatory Scheduler Task V.1.0 Architecture for All Bulk Actions

## Status & Scope
- **Status**: MANDATORY / STRICT ZERO-TOLERANCE STANDARD
- **Scope**: All Livewire table, card-grid, list-view, and data management components that implement multi-select checkboxes and bulk actions across the application (e.g., `MapBlockManager`, `TableUserList`, `TableMapWargaList`, `TableFaqList`, `PageNotifikasiList`, `AdvancedAuditTrail`, `SchedulerMonitor`, `OpdSyncRunsList`, `BackupCenter`, `StorageCenter`, `VisitorList`, `DeviceList`, etc.).

---

## 1. Problem Summary & Root Causes (The "Why")

In high-volume municipal database systems like SIDAK (containing 150,000+ building blocks, 100,000+ survey answers, and hundreds of thousands of activity logs), performing bulk actions synchronously inside the web request lifecycle causes critical application failures:

1. **Fatal Memory Exhaustion (`Allowed memory size exhausted`)**:
   - **Root Cause**: Executing `$this->search()->pluck('id')->toArray()` or `$query->whereIn('id', $ids)->get()` during "Select All Matching" (`selectAllMatching = true`). Hydrating thousands or hundreds of thousands of Eloquent models or binding huge arrays of parameters into PDO instantly exceeds PHP's `memory_limit` (e.g. `Allowed memory size of 268435456 bytes exhausted (tried to allocate 2097152 bytes)`).
2. **HTTP Request Timeouts & 504 Gateway Timeout**:
   - **Root Cause**: Running mass deletions or status updates in a synchronous `foreach` loop inside a Livewire component method blocks the web server worker and triggers HTTP 504 Gateway Timeout or browser disconnection.
3. **Ghost Operations & Lack of Observability**:
   - **Root Cause**: Executing ad-hoc inline Eloquent calls without recording job progress leaves the administrator blind to whether the bulk action succeeded, failed, or was interrupted, with zero audit trail in the system monitor.

---

## 2. The Solution: Scheduler Task V.1.0 Architecture

Every bulk action in SIDAK **MUST** execute asynchronously in the background as a **Scheduler Task V.1.0** powered by `TrackedJob`, `WithJobProgress`, and `<x-custom.job-progress-overlay />`.

### Core Requirements:
1. **Zero Synchronous Heavy Execution**:
   - Livewire methods (`applyBulkAction()`, `bulkButton()`, `bulkActionHandle()`) must ONLY validate permissions, extract filter criteria, and dispatch a background `TrackedJob` via `$this->startJob()`.
   - The Livewire turn must immediately return, reset selection, and show a fast user notification.
2. **Mandatory UI Job Progress Overlay**:
   - Every Blade view containing a bulk action table **MUST** include `<x-custom.job-progress-overlay />` at the bottom of the template.
   - The overlay connects to `$this->jobProgress` via `pollJobProgress`, displaying the "Scheduler Task V.1.0" neon widget with real-time percentage, progress track, completed count, and target count.
3. **Memory-Safe Chunked Processing in Background**:
   - The background job **MUST** process data in controlled chunks (e.g., 500 to 1,000 records per chunk) using chunked IDs or database query builders (`chunkById` / subquery) without hydrating large collections of models into PHP memory.
   - For `ALL_MATCHING` selections, the job receives filter criteria instead of a massive in-memory array of IDs.
4. **Scheduler Monitor Audit Registration**:
   - The background job **MUST** log its lifecycle (`pending`, `success`, `failed`, duration in seconds, and detailed summary output) to the `scheduled_task_logs` table via `ScheduledTaskLog::create([...])`.
   - This guarantees that every bulk action is transparently auditable from the **Scheduler Monitor** (`/admin/system/scheduler-monitor`).

---

## 3. Mandatory Blueprint & Implementation Pattern

### A. Livewire Component Pattern

```php
use App\Jobs\Tracked\BulkMapBlockActionJob; // or BulkLogicActionJob / custom TrackedJob
use App\Traits\WithCustomPagination;
use App\Traits\WithJobProgress;
use Illuminate\Support\Facades\Gate;

class MyTableManager extends Component
{
    use WithCustomPagination; // Already includes WithBulkAction and WithJobProgress

    public function applyBulkAction()
    {
        // 1. Validation (mendukung mode selectAllMatching + excludedIds lintas halaman)
        if (! $this->hasBulkSelection()) {
            $this->alertMessage('error', 'Pilih Data Terlebih Dahulu!', 'Silakan centang data terlebih dahulu.');
            return null;
        }

        if (empty($this->bulkAction)) {
            $this->alertMessage('error', 'Pilih Aksi Terlebih Dahulu!', 'Silakan pilih opsi aksi massal.');
            return null;
        }

        // 2. Authorization check
        Gate::authorize('delete', MyModel::class);

        // 3. Extract filters (+ excluded_ids) & total count safely without in-memory model hydration
        $isAll = (bool) $this->selectAllMatching;
        $filterCriteria = [
            'term' => trim($this->textSearch ?? ''),
            'status' => $this->filter_status ?? null,
            'excluded_ids' => $isAll ? $this->excludedIds : [],
        ];

        $totalCount = $isAll
            ? max(0, $this->search()->count() - count($this->excludedIds))
            : count($this->selected);
        $ids = $isAll ? [] : array_map('intval', $this->selected);

        // 4. Dispatch to Scheduler Task V.1.0 (TrackedJob)
        $this->startJob(
            MyBulkActionJob::class,
            [
                $this->bulkAction,
                $ids,
                $isAll,
                $filterCriteria,
            ],
            [
                'title' => "Scheduler Task V.1.0: " . $this->bulkActionLabels()[$this->bulkAction] ?? 'Aksi Massal',
                'message' => "Memulai eksekusi latar belakang untuk {$totalCount} data...",
                'tick_every' => 25,
            ],
            'bulk'
        );

        // 5. Clean up selection and notify immediately
        $this->resetSelect();
        $this->alertMessage('info', 'Tugas Latar Belakang Diluncurkan', "Aksi massal sedang diproses oleh Scheduler Task V.1.0 ({$totalCount} data). Progres dapat dipantau di layar.", 4000);

        return null;
    }
}
```

### B. TrackedJob Pattern (`app/Jobs/Tracked/MyBulkActionJob.php`)

```php
namespace App\Jobs\Tracked;

use App\Models\ScheduledTaskLog;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Throwable;

class MyBulkActionJob extends TrackedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public function __construct(
        public string $action,
        public array $ids = [],
        public bool $isAllMatching = false,
        public array $filterCriteria = [],
        string $token = '',
        array $meta = []
    ) {
        parent::__construct($token, $meta);
    }

    public function handle(): void
    {
        $startMicro = microtime(true);
        $chunkSize = 1000;
        
        // 1. Calculate total
        $total = $this->isAllMatching ? $this->buildQuery($this->filterCriteria)->count() : count($this->ids);

        // 2. Initialize Scheduler Task V.1.0 Progress & Log Pending
        $this->progressInit($this->token, $total, [
            'title' => $this->meta['title'] ?? 'Bulk Action',
            'message' => 'Memulai proses antrean...',
        ]);

        if (Schema::hasTable('scheduled_task_logs')) {
            ScheduledTaskLog::create([
                'command' => "bulk:my-action --action={$this->action} --total={$total}",
                'status' => 'pending',
                'duration' => 0,
                'output' => "Scheduler Task V.1.0: Memulai aksi '{$this->action}' untuk {$total} data.",
            ]);
        }

        $processed = 0;
        $deleted = 0;

        try {
            // 3. Process in Memory-Safe Chunks
            if ($this->isAllMatching) {
                $query = $this->buildQuery($this->filterCriteria);
                while (true) {
                    $chunkIds = (clone $query)->select('id')->orderBy('id')->limit($chunkSize)->pluck('id')->toArray();
                    if (empty($chunkIds)) break;

                    $deleted += DB::table('my_table')->whereIn('id', $chunkIds)->delete();
                    $processed += count($chunkIds);
                    $this->progressTick($this->token, count($chunkIds), "Memproses {$processed} dari {$total} data...");
                }
            } else {
                foreach (array_chunk($this->ids, $chunkSize) as $chunkIds) {
                    $deleted += DB::table('my_table')->whereIn('id', $chunkIds)->delete();
                    $processed += count($chunkIds);
                    $this->progressTick($this->token, count($chunkIds), "Memproses {$processed} dari {$total} data...");
                }
            }

            // 4. Finalize & Log Success
            $duration = round(microtime(true) - $startMicro, 2);
            $summary = "Berhasil memproses {$deleted} data dalam {$duration}s.";
            $this->progressDone($this->token, $summary);

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "bulk:my-action --action={$this->action} --total={$total}",
                    'status' => 'success',
                    'duration' => $duration,
                    'output' => $summary,
                ]);
            }
        } catch (Throwable $e) {
            $duration = round(microtime(true) - $startMicro, 2);
            $this->progressFail($this->token, $e->getMessage());

            if (Schema::hasTable('scheduled_task_logs')) {
                ScheduledTaskLog::create([
                    'command' => "bulk:my-action --action={$this->action} --total={$total}",
                    'status' => 'failed',
                    'duration' => $duration,
                    'output' => "Galat: " . $e->getMessage(),
                ]);
            }
        }
    }
}
```

### C. Blade View Standard

```blade
<!-- Table Card Container -->
<div class="card card-bordered">
    <!-- Toolbar with Bulk Action Selector -->
    <x-custom.table.bulk-actions
        placeholder="Pilih Aksi Massal..."
        buttonText="Terapkan"
        :actions="$this->bulkActionLabels()"
        :selected="$selected"
        :selectAllMatching="$selectAllMatching"
    />
    
    <!-- Table Body -->
    ...
</div>

<!-- MANDATORY: Scheduler Task V.1.0 Progress Overlay -->
<x-custom.job-progress-overlay />
```

---

## 4. Strict Checklist for Developers & AI Agents

- [ ] **NO Synchronous Heavy Deletions/Updates**: Never execute mass database mutations directly inside Livewire HTTP request turns.
- [ ] **NO Full-Table Plucking on ALL_MATCHING**: Never call `->pluck('id')->toArray()` or `->get()` when `selectAllMatching = true` (neither inside `selectAllMatchingRecords()` nor inside bulk handlers). Pass filter parameters + `excluded_ids` to the background job instead.
- [ ] **MANDATORY Cross-Page `selectAllMatching` + `excluded_ids` Parity**: Every `ALL_MATCHING` job and export MUST apply `whereNotIn('id', $filterCriteria['excluded_ids'])` and use the canonical `<x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$data->total()" />` with `wire:model.live="selected"`.
- [ ] **MANDATORY `<x-custom.job-progress-overlay />`**: Every Blade view with bulk actions must render `<x-custom.job-progress-overlay />` at the bottom of the container.
- [ ] **MANDATORY `TrackedJob` Inheritance**: Bulk action jobs must extend `App\Jobs\Tracked\TrackedJob` and invoke `progressInit`, `progressTick`, and `progressDone`.
- [ ] **MANDATORY `ScheduledTaskLog` Audit Trail**: Every background bulk job must create `ScheduledTaskLog` entries (`pending`, `success`/`failed`, `duration`, `output`) for observability in Scheduler Monitor.
- [ ] **Chunked Execution (500–1,000 items)**: Database queries in the job must chunk operations (using monotonic cursor `id > $lastId` or `array_chunk`) to avoid exceeding database query limits or memory buffers.
