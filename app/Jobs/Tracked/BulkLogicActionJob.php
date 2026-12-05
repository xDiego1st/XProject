<?php

namespace App\Jobs\Tracked;

use App\Models\DinamisForm\FormAnswer;
use App\Models\ScheduledTaskLog;
use App\Models\User;
use App\Platform\Security\AuthSessionInvalidator;
use App\Platform\TaskQueue\AbortIfTaskCancelled;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class BulkLogicActionJob extends TrackedJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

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
        $total = count($this->ids);

        Log::info("📌 Memulai bulk action '{$this->action}'", [
            'token' => $this->token,
            'total' => $total,
            'model' => $this->modelClass,
        ]);

        if (! class_exists($this->modelClass)) {
            Log::error("❌ Model '{$this->modelClass}' tidak ditemukan, proses dibatalkan.");

            return;
        }

        if ($total === 0) {
            Log::warning('⚠️ Tidak ada data yang diproses.');
            $this->progressDone($this->token, 'Tidak ada data diproses.');

            return;
        }

        $hasCustomHook = method_exists($this->modelClass, 'onBulkAction');
        $hasActionMap = isset($this->actionMap[$this->modelClass][$this->action]);
        $hasDefaultHandler = method_exists($this, 'handle'.ucfirst(Str::camel($this->action)));

        if (! $hasCustomHook && ! $hasActionMap && ! $hasDefaultHandler) {
            Log::error("❌ Action '{$this->action}' tidak didukung untuk model '{$this->modelClass}'.");
            $this->progressDone($this->token, 'Action tidak didukung untuk Data ini.');

            return;
        }

        $this->progressInit($this->token, $total);

        $success = 0;
        $skipped = 0;
        $failed = 0;

        $excludedIds = array_map('strval', (array) ($this->meta['excluded_ids'] ?? []));

        foreach ($this->ids as $id) {
            if (AbortIfTaskCancelled::check($this->token)) {
                Log::warning("⏹️ Bulk action '{$this->action}' dibatalkan oleh pengguna.", ['token' => $this->token]);

                return;
            }

            if ($excludedIds !== [] && in_array((string) $id, $excludedIds, true)) {
                $skipped++;
                $this->progressTick($this->token, 1);

                continue;
            }

            try {
                $usesSoftDeletes = in_array('Illuminate\Database\Eloquent\SoftDeletes', class_uses_recursive($this->modelClass));
                $model = $usesSoftDeletes ? $this->modelClass::withTrashed()->find($id) : $this->modelClass::find($id);

                if (! $model) {
                    $skipped++;
                    Log::warning("⚠️ ID #{$id} tidak ditemukan, dilewati.");

                    continue;
                }

                Log::info("✅ ID #{$id} ditemukan.", [
                    'trashed' => method_exists($model, 'trashed') ? ($model->trashed() ? 'Ya' : 'Tidak') : 'N/A',
                ]);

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

        $summary = "📌 Bulk action '{$this->action}' selesai.\n"
            ."Berhasil: {$success}\n"
            ."Dilewati: {$skipped}\n"
            ."Gagal: {$failed}\n"
            ."Total ID diproses: {$total}";

        Log::info($summary);
        $this->progressDone($this->token, $summary);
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
        if (Schema::hasColumn($table, 'status_account')) {
            $model->setAttribute('status_account', 0);
            $model->save();

            if ($model instanceof User) {
                app(AuthSessionInvalidator::class)->invalidateAllSessionsForUser($model);
            }
        } elseif (Schema::hasColumn($table, 'is_active')) {
            $model->setAttribute('is_active', false);
            $model->save();
        }

        Log::info("⏸️ ID #{$model->getKey()} berhasil disuspend.");
    }
}
