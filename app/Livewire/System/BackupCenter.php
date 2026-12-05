<?php

declare(strict_types=1);

namespace App\Livewire\System;

use App\Jobs\System\BackupDatabaseJob;
use App\Jobs\Tracked\BulkBackupDeleteJob;
use App\Jobs\Tracked\UploadBackupToCloudJob;
use App\Models\CloudStorageConnection;
use App\Models\User;
use App\Platform\Iam\SudoModeService;
use App\Platform\System\Backup\Backup;
use App\Platform\System\Backup\BackupService;
use App\Platform\UI\Traits\WithCustomPagination;
use App\Platform\UI\Traits\WithProgressiveDeferredLoad;
use App\Platform\UI\Traits\WithTableFilter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;

class BackupCenter extends Component
{
    use WithCustomPagination;
    use WithProgressiveDeferredLoad;
    use WithTableFilter;

    public string $filter_type = '';

    public string $filter_status = '';

    public string $backupType = 'database';

    public bool $showUploadModal = false;

    #[Locked]
    public ?int $selectedBackupIdForUpload = null;

    /**
     * @var array<int, int|string>
     */
    public array $selectedConnectionIds = [];

    public bool $showCloudConnectionModal = false;

    #[Locked]
    public ?int $editingConnectionId = null;

    public string $connName = '';

    public string $connDriver = 'local';

    public string $connRootFolder = 'backups';

    public bool $connIsDefault = false;

    public bool $connIsActive = true;

    // Write-only credential inputs (never hydrated back from DB per NFR-SEC-005)
    public string $connKey = '';

    public string $connSecret = '';

    public string $connBucket = '';

    public string $connRegion = 'us-east-1';

    public string $connEndpoint = '';

    public string $sudoPassword = '';

    public bool $showCliRestoreModal = false;

    #[Locked]
    public ?int $cliRestoreBackupId = null;

    /**
     * @var array<string, mixed>|null
     */
    public ?array $lastVerification = null;

    /**
     * @var array<int, array<string, string>>
     */
    public array $typeOptions = [
        ['value' => 'database', 'label' => 'Database'],
        ['value' => 'media', 'label' => 'Media'],
        ['value' => 'full', 'label' => 'Full'],
    ];

    /**
     * @var array<int, array<string, string>>
     */
    public array $statusOptions = [
        ['value' => 'completed', 'label' => 'Berhasil'],
        ['value' => 'failed', 'label' => 'Gagal'],
        ['value' => 'running', 'label' => 'Berjalan'],
        ['value' => 'pending', 'label' => 'Menunggu'],
    ];

    public function mount(): void
    {
        $this->authorize('viewAny', Backup::class);
        $this->bulkModel = Backup::class;
        $this->mountWithProgressiveDeferredLoad();
        $this->mountWithJobProgress();
    }

    protected function filterDefinitions(): array
    {
        return [
            'filter_type' => ['field' => 'backup_type', 'operator' => 'exact'],
            'filter_status' => ['field' => 'status', 'operator' => 'exact'],
        ];
    }

    public function filterFields(): array
    {
        return [
            [
                'key' => 'filter_type',
                'label' => 'Tipe Backup',
                'type' => 'select2',
                'options' => 'typeOptions',
                'placeholder' => 'Semua Tipe',
                'col' => 'col-md-4 col-sm-6',
            ],
            [
                'key' => 'filter_status',
                'label' => 'Status',
                'type' => 'select2',
                'options' => 'statusOptions',
                'placeholder' => 'Semua Status',
                'col' => 'col-md-4 col-sm-6',
            ],
        ];
    }

    public function search(): Builder
    {
        $query = Backup::query()->with('creator');

        if (! empty($this->textSearch)) {
            $likeOp = $query->getConnection()->getDriverName() === 'pgsql' ? 'ilike' : 'like';
            $term = '%'.$this->textSearch.'%';
            $query->where(function (Builder $q) use ($likeOp, $term): void {
                $q->where('filename', $likeOp, $term)
                    ->orWhere('backup_type', $likeOp, $term)
                    ->orWhere('strategy', $likeOp, $term)
                    ->orWhere('sha256_checksum', $likeOp, $term);
            });
        }

        if (method_exists($this, 'applyFilters')) {
            $query = $this->applyFilters($query);
        }

        $direction = strtolower((string) $this->order) === 'asc' ? 'asc' : 'desc';

        return $query->orderBy('created_at', $direction)->orderBy('id', $direction);
    }

    public function triggerManualBackup(BackupService $service): void
    {
        $this->authorize('system.backup.manage');

        if (method_exists($this, 'alertEvent')) {
            $this->alertEvent(
                'warning',
                'Mulai Backup?',
                'Ini akan memulai proses pencadangan Spatie Backup di latar belakang.',
                'confirmManualBackup',
                ['backup_type' => $this->backupType]
            );
        } else {
            $this->executeManualBackup(['backup_type' => $this->backupType]);
        }
    }

    #[On('confirmManualBackup')]
    public function executeManualBackup(array $data = []): void
    {
        $this->authorize('system.backup.manage');

        $type = (string) ($data['backup_type'] ?? $this->backupType ?? 'database');
        $service = app(BackupService::class);
        $backup = $service->createDatabaseBackup('manual', auth()->id(), $type);
        BackupDatabaseJob::dispatch($backup);

        $this->alertMessage('success', 'Backup Dimulai', "Backup #{$backup->id} ({$backup->backup_type}) telah dimasukkan ke antrean.");
    }

    public function verifyChecksum(int $id, BackupService $service): void
    {
        $backup = Backup::findOrFail($id);
        $this->authorize('view', $backup);

        $result = $service->verifyBackupIntegrity($backup);
        $this->lastVerification = array_merge($result, [
            'backup_id' => $backup->id,
            'filename' => $backup->filename,
        ]);

        if ($result['valid']) {
            $this->alertMessage('success', 'Checksum SHA-256 Valid', $result['message']);
        } else {
            $this->alertMessage('error', 'Verifikasi Gagal', $result['message']);
        }
    }

    public function downloadBackup(int $id, BackupService $service)
    {
        $backup = Backup::findOrFail($id);
        $this->authorize('view', $backup);

        if ($backup->status !== 'completed') {
            $this->alertMessage('error', 'Unduhan Ditolak', 'Hanya arsip backup berstatus completed yang dapat diunduh.');

            return null;
        }

        try {
            return $service->downloadResponse($backup);
        } catch (\Throwable $e) {
            $this->alertMessage('error', 'Gagal Mengunduh', $e->getMessage());

            return null;
        }
    }

    public function showCliRestoreInfo(int $id): void
    {
        $this->authorize('viewAny', Backup::class);

        $this->cliRestoreBackupId = $id;
        $this->showCliRestoreModal = true;
    }

    public function deleteBackup(int $id): void
    {
        $this->authorize('system.backup.manage');
        $this->authorize('delete', Backup::class);

        if (method_exists($this, 'alertEvent')) {
            $this->alertEvent(
                'warning',
                'Hapus Backup?',
                'Backup yang dihapus tidak dapat dikembalikan. Lanjutkan?',
                'confirmDeleteBackup',
                ['id' => $id]
            );
        } else {
            $this->executeDeleteBackup(['id' => $id]);
        }
    }

    #[On('confirmDeleteBackup')]
    public function executeDeleteBackup(array $data = []): void
    {
        $this->authorize('system.backup.manage');

        $id = $data['id'] ?? null;
        $backup = Backup::findOrFail($id);
        $this->authorize('delete', $backup);
        $service = app(BackupService::class);

        try {
            $service->delete($backup);
            $this->alertMessage('success', 'Berhasil', 'Arsip backup berhasil dihapus.');
        } catch (\Throwable $e) {
            $this->alertMessage('error', 'Gagal Menghapus', $e->getMessage());
        }
    }

    public function authorizeBulkAction(string $action, mixed $target): bool
    {
        $user = auth()->user();

        return $user instanceof User && ($user->hasRole('SUPER-ADMIN') || $user->can('system.backup.manage'));
    }

    public function bulkButton(): void
    {
        $this->authorize('system.backup.manage');
        $this->authorize('delete', Backup::class);

        if (! $this->hasBulkSelection()) {
            $this->alertMessage('warning', 'Peringatan', 'Pilih setidaknya satu data backup.');

            return;
        }

        if ($this->bulkAction === 'delete') {
            $count = $this->effectiveSelectedCount();
            $this->alertEvent(
                'warning',
                'Hapus Massal Backup?',
                "Anda akan menghapus {$count} rekaman backup terpilih beserta filenya. Lanjutkan?",
                'executeBulkDeleteBackups',
                $this->selectAllMatching ? 'ALL_MATCHING' : $this->selected
            );
        }
    }

    #[On('executeBulkDeleteBackups')]
    public function executeBulkDeleteBackups(mixed $data = null): void
    {
        $this->authorize('system.backup.manage');
        $this->authorize('delete', Backup::class);

        $isAll = $data === 'ALL_MATCHING' || (bool) $this->selectAllMatching;

        if ($isAll) {
            $ids = [];
            $excludedIds = array_values(array_unique(array_filter(
                array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, (array) $this->excludedIds),
                static fn (int $id): bool => $id > 0
            )));

            $filterCriteria = [
                'textSearch' => trim((string) ($this->textSearch ?? '')),
                'filter_type' => (string) ($this->filter_type ?? ''),
                'filter_status' => (string) ($this->filter_status ?? ''),
                'excluded_ids' => $excludedIds,
            ];

            $totalQuery = $this->search();
            if ($excludedIds !== []) {
                $totalQuery->whereNotIn('backups.id', $excludedIds);
            }
            $totalCount = $totalQuery->count();
        } else {
            $rawIds = is_array($data) && isset($data['data'])
                ? $data['data']
                : (is_array($data) ? $data : $this->selected);

            $ids = array_values(array_unique(array_filter(
                array_map(static fn ($id): int => is_numeric($id) ? (int) $id : 0, (array) $rawIds),
                static fn (int $id): bool => $id > 0
            )));

            $filterCriteria = [
                'excluded_ids' => [],
            ];
            $totalCount = count($ids);
        }

        if ($totalCount <= 0) {
            $this->alertMessage('warning', 'Peringatan', 'Tidak ada rekaman backup yang memenuhi kriteria penghapusan.');

            return;
        }

        $this->startJob(
            BulkBackupDeleteJob::class,
            [
                $ids,
                $isAll,
                $filterCriteria,
                (int) (auth()->id() ?? 0),
            ],
            [
                'title' => 'Scheduler Task V.1.0: Hapus Massal Backup',
                'message' => "Menghapus {$totalCount} arsip backup di latar belakang...",
                'total' => $totalCount,
                'tick_every' => 10,
                'actor_id' => auth()->id(),
                'excluded_ids' => $filterCriteria['excluded_ids'],
            ],
            'bulk'
        );

        $this->resetSelect();
        $this->bulkAction = '';
        $this->dispatch('resetSelect');
        $this->dispatch('reset-select2');

        $this->alertMessage(
            'info',
            'Tugas Latar Belakang Diluncurkan',
            "Penghapusan {$totalCount} arsip backup dimasukkan ke antrean Scheduler Task V.1.0."
        );
    }

    public function uploadToCloud(int $id): void
    {
        $this->authorize('system.backup.manage');

        $backup = Backup::findOrFail($id);
        if ($backup->status !== 'completed') {
            $this->alertMessage('error', 'Gagal', 'Hanya backup yang berhasil yang dapat diunggah ke cloud.');

            return;
        }

        $this->selectedBackupIdForUpload = $backup->id;
        $this->selectedConnectionIds = [];
        $this->showUploadModal = true;
    }

    public function executeManualUpload(): void
    {
        $this->authorize('system.backup.manage');

        if (empty($this->selectedConnectionIds)) {
            $this->addError('selectedConnectionIds', 'Pilih minimal satu koneksi cloud storage aktif.');

            return;
        }

        $backup = Backup::findOrFail($this->selectedBackupIdForUpload);

        foreach ($this->selectedConnectionIds as $connectionId) {
            $uploadId = 0;
            if (Schema::hasTable('cloud_storage_uploads')) {
                $uploadId = DB::table('cloud_storage_uploads')->insertGetId([
                    'connection_id' => (int) $connectionId,
                    'subject_type' => Backup::class,
                    'subject_id' => (string) $backup->id,
                    'local_path' => $backup->path,
                    'remote_path' => $backup->filename,
                    'size_bytes' => (int) $backup->size_bytes,
                    'sha256_checksum' => $backup->sha256_checksum,
                    'status' => 'pending',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            }

            $this->startJob(
                UploadBackupToCloudJob::class,
                [$uploadId, $backup->id, (int) $connectionId],
                [
                    'title' => "Upload Cloud Backup #{$backup->id}",
                    'message' => 'Memverifikasi arsip dan mengunggah ke cloud storage...',
                    'actor_id' => auth()->id(),
                ],
                'backups'
            );
        }

        $this->showUploadModal = false;
        $this->alertMessage('success', 'Upload Dimulai', 'Proses upload ke '.count($this->selectedConnectionIds).' koneksi cloud telah ditambahkan ke antrean.');
    }

    public function openCloudConnectionModal(?int $connectionId = null): void
    {
        $this->authorize('system.backup.manage');

        $this->resetValidation();
        $this->sudoPassword = '';
        $this->connKey = '';
        $this->connSecret = '';

        if ($connectionId !== null) {
            $conn = CloudStorageConnection::findOrFail($connectionId);
            $this->editingConnectionId = $conn->id;
            $this->connName = $conn->name;
            $this->connDriver = $conn->driver;
            $this->connRootFolder = (string) ($conn->root_folder ?? 'backups');
            $this->connIsDefault = (bool) $conn->is_default;
            $this->connIsActive = (bool) $conn->is_active;
            $this->connBucket = (string) ($conn->credentials_encrypted['bucket'] ?? '');
            $this->connRegion = (string) ($conn->credentials_encrypted['region'] ?? 'us-east-1');
            $this->connEndpoint = (string) ($conn->credentials_encrypted['endpoint'] ?? '');
        } else {
            $this->editingConnectionId = null;
            $this->connName = '';
            $this->connDriver = 'local';
            $this->connRootFolder = 'backups';
            $this->connIsDefault = false;
            $this->connIsActive = true;
            $this->connBucket = '';
            $this->connRegion = 'us-east-1';
            $this->connEndpoint = '';
        }

        $this->showCloudConnectionModal = true;
    }

    /**
     * NFR-SEC-009: Enforce 10-minute SudoModeService when creating/editing Cloud Backup connection settings.
     */
    public function saveCloudConnection(BackupService $service): void
    {
        $this->authorize('system.backup.manage');

        $user = auth()->user();
        $sudo = app(SudoModeService::class);
        if (! $sudo->isActive()) {
            if (! $user instanceof User || ! $sudo->confirmWithPassword($user, $this->sudoPassword)) {
                $this->addError('sudoPassword', 'Konfirmasi password (sudo mode 10 menit) diperlukan untuk menambah/mengubah koneksi cloud backup.');

                return;
            }
            $this->sudoPassword = '';
        }

        $this->validate([
            'connName' => ['required', 'string', 'max:150'],
            'connDriver' => ['required', 'in:local,s3,gdrive'],
            'connRootFolder' => ['nullable', 'string', 'max:255'],
        ]);

        $credentials = array_filter([
            'key' => $this->connKey,
            'secret' => $this->connSecret,
            'bucket' => $this->connBucket,
            'region' => $this->connRegion,
            'endpoint' => $this->connEndpoint,
        ], static fn (mixed $v): bool => $v !== null && $v !== '');

        $service->saveCloudConnection([
            'name' => $this->connName,
            'driver' => $this->connDriver,
            'root_folder' => $this->connRootFolder ?: 'backups',
            'is_default' => $this->connIsDefault,
            'is_active' => $this->connIsActive,
            'credentials' => $credentials,
        ], $this->editingConnectionId, $user instanceof User ? $user : null);

        $this->connKey = '';
        $this->connSecret = '';
        $this->showCloudConnectionModal = false;

        $this->alertMessage('success', 'Koneksi Disimpan', 'Konfigurasi koneksi cloud backup berhasil disimpan.');
    }

    public function render(BackupService $service)
    {
        $this->authorize('viewAny', Backup::class);

        $stats = $this->readyToLoad
            ? $service->getStatistics()
            : ['total_backups' => 0, 'total_size' => 0, 'last_backup' => null, 'failed_count' => 0, 'encrypted_count' => 0];

        $backups = $this->readyToLoad
            ? $this->search()->paginate($this->perPage ?: 10)
            : new LengthAwarePaginator([], 0, $this->perPage ?: 10);

        $this->totalData = $backups->total();

        $cloudConnections = ($this->readyToLoad && Schema::hasTable('cloud_storage_connections'))
            ? CloudStorageConnection::query()->orderByDesc('is_default')->orderBy('name')->get()
            : collect();

        $selectedBackupForUpload = $this->selectedBackupIdForUpload ? Backup::find($this->selectedBackupIdForUpload) : null;
        $sudo = app(SudoModeService::class);

        return view('livewire.system.backup-center', [
            'data' => $backups,
            'stats' => $stats,
            'cloudConnections' => $cloudConnections,
            'selectedBackupForUpload' => $selectedBackupForUpload,
            'isSudoActive' => $sudo->isActive(),
            'sudoRemainingSeconds' => $sudo->remainingSeconds(),
        ])->layout('layouts.base')->layoutData(['title' => 'Backup Center']);
    }
}
