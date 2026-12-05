<?php

namespace App\Jobs\Tracked;

use App\Models\DinamisForm\FormAnswer;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\Auth\AuthSessionInvalidator;
use App\Platform\Storage\Support\PathJail;
use Generator;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Throwable;

class BulkLogicActionJob extends TrackedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 1;

    public int $timeout = 1800;

    /**
     * @var array<string, bool>
     */
    protected array $tableColumnCache = [];

    /**
     * Map action per model, bisa dikustom sesuai kebutuhan.
     * Key = nama model, value = array(action => handler method)
     */
    protected array $actionMap = [
        User::class => [
            'delete' => 'handleDelete',
            'suspend' => 'handleSuspend',
        ],
        FormAnswer::class => [
            'delete' => 'handleDelete',
            'restore' => 'handleRestore',
        ],
        ScheduledTaskLog::class => [
            'delete' => 'handleDelete',
        ],
    ];

    public function __construct(
        public string $modelClass,
        public string $action,
        public array|string $ids,
        string $token,
        array $meta = []
    ) {
        // Normalisasi ids
        if (is_string($ids)) {
            $decoded = json_decode($ids, true);
            $ids = json_last_error() === JSON_ERROR_NONE ? $decoded : [$ids];
        }

        $this->ids = collect($ids)
            ->map(fn ($id) => is_numeric($id) ? (int) $id : (string) $id)
            ->filter(fn ($id) => $id !== null && $id !== '')
            ->unique()
            ->values()
            ->all();

        parent::__construct($token, $meta);
    }

    public function handle(): void
    {
        $idsStoragePath = isset($this->meta['ids_storage_path']) && is_string($this->meta['ids_storage_path'])
            ? trim($this->meta['ids_storage_path'])
            : '';

        $total = $idsStoragePath !== ''
            ? (int) ($this->meta['ids_total_count'] ?? 0)
            : count($this->ids);

        Log::info("📌 Memulai bulk action '{$this->action}'", [
            'token' => $this->token,
            'total' => $total,
            'model' => $this->modelClass,
            'spilled' => $idsStoragePath !== '',
        ]);

        if (! class_exists($this->modelClass)) {
            Log::error("❌ Model '{$this->modelClass}' tidak ditemukan, proses dibatalkan.");
            $this->progressFail($this->token, "Model '{$this->modelClass}' tidak ditemukan.");
            $this->cleanupSpillFile($idsStoragePath);

            return;
        }

        if ($total === 0 && $idsStoragePath === '') {
            Log::warning('⚠️ Tidak ada data yang diproses.');
            $this->progressDone($this->token, 'Tidak ada data diproses.');

            return;
        }

        $hasCustomHook = method_exists($this->modelClass, 'onBulkAction');
        $hasActionMap = isset($this->actionMap[$this->modelClass][$this->action]);
        $hasDefaultHandler = method_exists($this, 'handle'.ucfirst(Str::camel($this->action)));

        if (! $hasCustomHook && ! $hasActionMap && ! $hasDefaultHandler) {
            Log::error("❌ Action '{$this->action}' tidak didukung untuk model '{$this->modelClass}'.");
            $this->progressFail($this->token, "Action '{$this->action}' tidak didukung untuk model ini.");
            $this->cleanupSpillFile($idsStoragePath);

            return;
        }

        $this->progressInit($this->token, max(1, $total));

        $success = 0;
        $skipped = 0;
        $failed = 0;
        $processed = 0;

        $excludedLookup = array_fill_keys(
            array_map('strval', (array) ($this->meta['excluded_ids'] ?? [])),
            true
        );

        $usesSoftDeletes = in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive($this->modelClass), true);
        $keyName = (new $this->modelClass)->getKeyName();

        try {
            foreach ($this->streamIdChunks($idsStoragePath, 100) as $idChunk) {
                $this->checkCancelled();

                $chunkToFetch = [];
                foreach ($idChunk as $id) {
                    if (isset($excludedLookup[(string) $id])) {
                        $skipped++;
                        $processed++;
                        $this->progressTick($this->token, 1);

                        continue;
                    }
                    $chunkToFetch[] = $id;
                }

                if ($chunkToFetch === []) {
                    continue;
                }

                $query = $this->modelClass::query();
                if ($usesSoftDeletes) {
                    $query->withTrashed();
                }

                $models = $query
                    ->whereIn($keyName, $chunkToFetch)
                    ->get()
                    ->keyBy(static fn (Model $m): string => (string) $m->getKey());

                foreach ($chunkToFetch as $id) {
                    $this->checkCancelled();

                    $processed++;
                    try {
                        $model = $models->get((string) $id);

                        if (! $model) {
                            $skipped++;
                            Log::warning("⚠️ ID #{$id} tidak ditemukan, dilewati.");
                            $this->progressTick($this->token, 1);

                            continue;
                        }

                        $this->executeAction($model);
                        $success++;
                    } catch (Throwable $e) {
                        $failed++;
                        Log::error("❌ Gagal memproses ID #{$id}.", [
                            'error' => $e->getMessage(),
                            'trace' => $e->getTraceAsString(),
                        ]);
                    }

                    $this->progressTick($this->token, 1);
                }
            }
        } finally {
            $this->cleanupSpillFile($idsStoragePath);
        }

        $finalTotal = max($total, $processed);
        $summary = "📌 Bulk action '{$this->action}' selesai.\n"
            ."Berhasil: {$success}\n"
            ."Dilewati: {$skipped}\n"
            ."Gagal: {$failed}\n"
            ."Total ID diproses: {$finalTotal}";

        Log::info($summary);
        $this->progressDone($this->token, $summary);
    }

    /**
     * Stream target IDs in bounded chunks from inline array or private spill JSONL file.
     *
     * @return Generator<int, array<int, int|string>>
     */
    protected function streamIdChunks(string $idsStoragePath, int $chunkSize = 100): Generator
    {
        if ($idsStoragePath === '') {
            foreach (array_chunk($this->ids, $chunkSize) as $chunk) {
                yield $chunk;
            }

            return;
        }

        $safeRel = PathJail::assertSafeRelativePath($idsStoragePath);
        if (! str_starts_with($safeRel, 'bulk-queues/') || ! Storage::disk('private')->exists($safeRel)) {
            return;
        }

        $stream = Storage::disk('private')->readStream($safeRel);
        if (! is_resource($stream)) {
            return;
        }

        try {
            $buffer = [];
            while (($line = fgets($stream)) !== false) {
                $line = trim($line);
                if ($line === '') {
                    continue;
                }
                $decoded = json_decode($line, true);
                if ($decoded === null || $decoded === '') {
                    continue;
                }
                $buffer[] = is_numeric($decoded) ? (int) $decoded : (string) $decoded;
                if (count($buffer) >= $chunkSize) {
                    yield $buffer;
                    $buffer = [];
                }
            }

            if ($buffer !== []) {
                yield $buffer;
            }
        } finally {
            fclose($stream);
        }
    }

    protected function cleanupSpillFile(string $idsStoragePath): void
    {
        if ($idsStoragePath === '') {
            return;
        }

        try {
            $safeRel = PathJail::assertSafeRelativePath($idsStoragePath);
            if (str_starts_with($safeRel, 'bulk-queues/')) {
                Storage::disk('private')->delete($safeRel);
            }
        } catch (Throwable) {
        }
    }

    protected function executeAction(Model $model): void
    {
        // 1. Cek apakah model punya custom handler sendiri
        if (method_exists($model, 'onBulkAction')) {
            Log::info("➡️ Menjalankan custom handler 'onBulkAction' di model untuk ID #{$model->id}...");
            $handled = $model->onBulkAction($this->action);
            if ($handled !== false) {
                return;
            }
            Log::info("➡️ Custom handler 'onBulkAction' skip untuk action '{$this->action}', melanjutkan ke default handler.");
        }

        // 2. Cek di action map (konfigurasi manual)
        $handler = $this->actionMap[$this->modelClass][$this->action] ?? null;

        // 3. Fallback ke default handler convention (contoh: 'delete' -> 'handleDelete')
        if (! $handler) {
            $defaultHandler = 'handle'.ucfirst(Str::camel($this->action));
            if (method_exists($this, $defaultHandler)) {
                $handler = $defaultHandler;
            }
        }

        if (! $handler || ! method_exists($this, $handler)) {
            Log::warning("⚠️ Handler untuk action '{$this->action}' tidak ditemukan untuk ID #{$model->id}, dilewati.");

            return;
        }

        Log::info("➡️ Menjalankan handler '{$handler}' untuk ID #{$model->id}...");
        $this->{$handler}($model);
    }

    // -------------------
    // Handler Default
    // -------------------

    protected function handleRestore(Model $model): void
    {
        if (! method_exists($model, 'trashed') || ! $model->trashed()) {
            Log::warning("⚠️ ID #{$model->getKey()} tidak berada di trash, restore dilewati.");

            return;
        }

        $model->restore();
        Log::info("♻️ ID #{$model->getKey()} berhasil di-restore.");
    }

    protected function handleDelete(Model $model): void
    {
        if (method_exists($model, 'trashed') && $model->trashed()) {
            $model->forceDelete();
        } else {
            $model->delete();
        }
        Log::info("🗑️ ID #{$model->getKey()} berhasil dihapus.");
    }

    protected function handleForceDelete(Model $model): void
    {
        if (method_exists($model, 'forceDelete')) {
            $model->forceDelete();
        } else {
            $model->delete();
        }
        Log::info("💥 ID #{$model->getKey()} berhasil dihapus permanen.");
    }

    protected function handleSuspend(Model $model): void
    {
        $table = $model->getTable();
        if ($this->hasTableColumn($table, 'status_account')) {
            $model->setAttribute('status_account', 0);
            $model->save();

            if ($model instanceof User) {
                app(AuthSessionInvalidator::class)->invalidateAllForUser($model);
            }
        } elseif ($this->hasTableColumn($table, 'is_active')) {
            $model->setAttribute('is_active', false);
            $model->save();
        }

        Log::info("⏸️ ID #{$model->getKey()} berhasil disuspend.");
    }

    protected function hasTableColumn(string $table, string $column): bool
    {
        $key = "{$table}.{$column}";
        if (! array_key_exists($key, $this->tableColumnCache)) {
            $this->tableColumnCache[$key] = Schema::hasColumn($table, $column);
        }

        return $this->tableColumnCache[$key];
    }
}
