<?php

declare(strict_types=1);

namespace App\Platform\UI\Traits;

use App\Jobs\Tracked\BulkLogicActionJob;
use App\Platform\TaskQueue\WithJobProgress;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\Access\Response;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;

/**
 * Trait WithBulkAction
 *
 * Provides dynamic bulk action handling for Livewire components,
 * complete with cross-page Select-All-Matching (Gmail exclusion model)
 * and asynchronous Scheduler Task V.1.0 background execution.
 */
trait WithBulkAction
{
    use WithJobProgress;

    public $selected = [];

    public $selectAll = false;

    public bool $selectAllMatching = false;

    /**
     * Explicitly excluded IDs when $selectAllMatching is active (Gmail Exclusion Model).
     *
     * @var array<int, string>
     */
    public array $excludedIds = [];

    public $bulkAction;

    #[Locked]
    public $bulkModel;

    public bool $isBulkProcessing = false;

    /**
     * Select all records matching current query across all pages (Gmail-style, O(perPage) memory).
     */
    public function selectAllMatchingRecords(): void
    {
        $this->selectAllMatching = true;
        $this->excludedIds = [];

        if (method_exists($this, 'syncSelectionForCurrentPage')) {
            $this->syncSelectionForCurrentPage();
        } else {
            $this->selectAll = true;
        }
    }

    /**
     * Compute effective selected record count (accounting for selectAllMatching and excludedIds).
     */
    public function effectiveSelectedCount(?int $totalMatching = null): int
    {
        if ($this->selectAllMatching) {
            $total = $totalMatching ?? (int) ($this->totalData ?? 0);

            return max(0, $total - count($this->excludedIds));
        }

        return count((array) $this->selected);
    }

    /**
     * Determine whether at least one record is selected (current page or all matching).
     */
    public function hasBulkSelection(?int $totalMatching = null): bool
    {
        if ($this->selectAllMatching) {
            $total = $totalMatching ?? (property_exists($this, 'totalData') && $this->totalData !== null ? (int) $this->totalData : null);

            return $total === null ? true : ($total - count($this->excludedIds)) > 0;
        }

        return ! empty($this->selected);
    }

    /**
     * Dictionary of human-readable labels for bulk actions.
     *
     * @return array<string, string>
     */
    public function bulkActionLabels(): array
    {
        return [
            'delete' => 'Pindah ke Sampah',
            'restore' => 'Pulihkan Data',
            'force_delete' => 'Hapus Permanen',
            'verify_all' => 'Verifikasi Data Terpilih',
            'reject_all' => 'Batalkan Data Terpilih',
            'reset_password' => 'Reset Password Default',
            'reset_2fa' => 'Reset Autentikasi 2FA',
            'force_logout' => 'Force Logout Semua Sesi',
        ];
    }

    /**
     * Triggered by the "Terapkan" button in UI.
     */
    public function bulkButton(): void
    {
        if (! $this->hasBulkSelection()) {
            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage(
                    'error',
                    'Pilih Data Terlebih Dahulu!',
                    'Silakan centang satu atau beberapa data melalui checkbox sebelum menerapkan aksi.'
                );
            }

            return;
        }

        if (empty($this->bulkAction)) {
            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage(
                    'error',
                    'Pilih Aksi Terlebih Dahulu!',
                    'Silakan pilih opsi aksi massal pada menu dropdown sebelum menerapkan.'
                );
            }

            return;
        }

        if (property_exists($this, 'withTrash') && $this->withTrash && ! in_array($this->bulkAction, ['restore', 'force_delete'], true)) {
            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage(
                    'error',
                    'Aksi Tidak Diizinkan!',
                    'Pada mode sampah, hanya aksi "Pulihkan Data" dan "Hapus Permanen" yang diperbolehkan.'
                );
            }

            return;
        }

        $this->bulkActionHandle($this->selectAllMatching ? 'ALL_MATCHING' : $this->selected);
    }

    /**
     * Event listener fired when user confirms or triggers bulk execution.
     */
    #[On('bulkAction')]
    public function bulkActionHandle(mixed $data): void
    {
        try {
            if (empty($this->bulkAction)) {
                return;
            }

            if (! is_string($this->bulkModel) || ! class_exists($this->bulkModel)) {
                throw new \Exception('Bulk model tidak valid atau belum didefinisikan.');
            }

            if ($data === 'ALL_MATCHING') {
                if (! method_exists($this, 'search')) {
                    throw new \Exception('Metode search() tidak ditemukan untuk memproses seluruh data filter.');
                }
                $modelClass = $this->bulkModel;
                $modelInstance = new $modelClass;
                $keyName = $modelInstance->getKeyName();
                $keyColumn = $modelInstance->getTable().'.'.$keyName;

                $allQuery = clone $this->search();
                if (! empty($this->excludedIds)) {
                    $allQuery->whereNotIn($keyColumn, $this->excludedIds);
                }

                $ids = $allQuery->pluck($keyColumn)->map(static fn ($id): string => (string) $id)->unique()->values();
            } else {
                $ids = collect(is_array($data) ? $data : [$data])
                    ->filter()
                    ->unique()
                    ->values();
            }

            if ($ids->isEmpty()) {
                if (method_exists($this, 'alertMessage')) {
                    $this->alertMessage('warning', 'Info', 'Tidak ada data yang dipilih.', 2000);
                }

                return;
            }

            $modelClass = $this->bulkModel;
            $modelInstance = new $modelClass;

            $allowedIds = [];
            $denied = [];

            if ($ids->count() > 200) {
                $isClassAuthorized = Gate::check((string) $this->bulkAction, $modelClass)
                    || Gate::check('delete', $modelClass)
                    || Gate::check('forceDelete', $modelClass)
                    || (auth()->check() && auth()->user()->hasAnyRole(['SUPER-ADMIN', 'ADMIN']));

                if (! $isClassAuthorized && method_exists($this, 'authorizeBulkAction')) {
                    $isClassAuthorized = (bool) $this->authorizeBulkAction((string) $this->bulkAction, $modelClass);
                }

                if (! $isClassAuthorized) {
                    throw new AuthorizationException("Anda tidak memiliki izin untuk menjalankan aksi massal [{$this->bulkAction}] pada {$ids->count()} data.");
                }

                $allowedIds = $ids->all();
            } else {
                $query = $modelClass::query();

                if (in_array(SoftDeletes::class, class_uses_recursive($modelClass), true)) {
                    $query->withTrashed();
                }

                $targets = $query
                    ->whereIn($modelInstance->getKeyName(), $ids)
                    ->get()
                    ->keyBy($modelInstance->getKeyName());

                foreach ($ids as $id) {
                    $target = $targets->get($id);

                    if (! $target) {
                        $denied[] = "#{$id}: Data tidak ditemukan.";

                        continue;
                    }

                    $isAuthorized = $this->checkBulkActionAuthorization((string) $this->bulkAction, $target);

                    if (! $isAuthorized) {
                        $label = method_exists($target, 'getAttribute')
                            ? ($target->ticket_number ?? $target->username ?? $target->title ?? $target->name ?? $target->id)
                            : $target->id;

                        $denied[] = "#{$label}: Akses ditolak.";

                        continue;
                    }

                    $allowedIds[] = $target->getKey();
                }
            }

            if (empty($allowedIds)) {
                throw new AuthorizationException(
                    "Tidak ada data yang dapat diproses.\n- "
                    .implode("\n- ", array_slice($denied, 0, 8))
                );
            }

            $labels = $this->bulkActionLabels();
            $actionTitle = $labels[$this->bulkAction] ?? ucwords(str_replace('_', ' ', (string) $this->bulkAction));

            $this->startJob(
                BulkLogicActionJob::class,
                [
                    $this->bulkModel,
                    (string) $this->bulkAction,
                    $allowedIds,
                ],
                [
                    'title' => "Bulk Action: {$actionTitle}",
                    'message' => 'Memulai proses antrean di latar belakang...',
                    'tick_every' => 25,
                    'actor_id' => auth()->id(),
                    'excluded_ids' => $this->selectAllMatching ? $this->excludedIds : [],
                ],
                'bulk'
            );

            $msg = "Bulk action [{$actionTitle}] dimasukkan ke antrean untuk ".count($allowedIds).' data.';

            $this->selected = [];
            $this->excludedIds = [];
            $this->selectAll = false;
            $this->selectAllMatching = false;
            $this->bulkAction = '';
            $this->dispatch('reset-select2');
            $this->dispatch('resetSelect');
            $this->dispatch('refresh-sidebar-counters');
            $this->dispatch('refreshSubmissionList');

            if (! empty($denied)) {
                $msg .= "\n\nDitolak (".count($denied)."):\n- "
                    .implode("\n- ", array_slice($denied, 0, 6));

                if (count($denied) > 6) {
                    $msg .= "\n- ...";
                }
            }

            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('success', 'Aksi Diproses', $msg, 3500);
            }
        } catch (AuthorizationException $e) {
            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('warning', 'Akses Ditolak', $e->getMessage(), 3500);
            }
        } catch (\Throwable $e) {
            report($e);

            $msg = app()->isLocal()
                ? ($e->getMessage().' @ '.$e->getFile().':'.$e->getLine())
                : 'Terjadi kesalahan sistem saat memproses bulk action.';

            if (method_exists($this, 'alertMessage')) {
                $this->alertMessage('error', 'Terjadi Kesalahan', $msg, 6000);
            }
        }
    }

    /**
     * Checks if current user is authorized to perform the bulk action on the target record.
     */
    protected function checkBulkActionAuthorization(string $action, mixed $target): bool
    {
        if (method_exists($this, 'authorizeBulkAction')) {
            $res = $this->authorizeBulkAction($action, $target);

            return $res === true || ($res instanceof Response && $res->allowed());
        }

        if (is_object($target) && method_exists($target, 'authorizeBulkAction')) {
            $res = $target->authorizeBulkAction($action, auth()->user());

            return $res === true || ($res instanceof Response && $res->allowed());
        }

        $policy = Gate::getPolicyFor(is_object($target) ? get_class($target) : $target);
        if ($policy) {
            $actionCamel = Str::camel($action);
            if (method_exists($policy, $action)) {
                return Gate::inspect($action, $target)->allowed();
            }
            if (method_exists($policy, $actionCamel)) {
                return Gate::inspect($actionCamel, $target)->allowed();
            }
        }

        if (Gate::has($action)) {
            return Gate::inspect($action, $target)->allowed();
        }

        return auth()->check();
    }
}
