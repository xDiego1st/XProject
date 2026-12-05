<?php

declare(strict_types=1);

namespace App\Livewire\System;

use App\Jobs\Storage\ScanStorageOrphansJob;
use App\Jobs\Tracked\BulkStorageActionJob;
use App\Models\StorageBrokenLink;
use App\Models\StorageQuarantinedFile;
use App\Models\StorageRetentionRule;
use App\Models\StorageScanHistory;
use App\Models\StorageUnusedAsset;
use App\Platform\Storage\Support\PathJail;
use App\Platform\TaskQueue\WithJobProgress;
use App\Policies\StoragePolicy;
use App\Services\System\StorageService;
use App\Traits\WithProgressiveDeferredLoad;
use App\Traits\WithSweetAlert;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;
use Throwable;

class StorageCenter extends Component
{
    use WithJobProgress;
    use WithPagination;
    use WithProgressiveDeferredLoad;
    use WithSweetAlert;

    #[Url(as: 'tab')]
    public string $activeTab = 'overview';

    public string $searchOrphaned = '';

    public string $filterExtension = '';

    public string $filterSizeRange = '';

    public string $searchUnused = '';

    public string $filterUnusedDir = '';

    public string $filterUnusedExt = '';

    public string $filterUnusedSize = '';

    public string $searchBroken = '';

    public string $searchQuarantine = '';

    public string $searchLarge = '';

    /** @var array<int, string> */
    public array $selected = [];

    public bool $selectAll = false;

    public bool $selectAllMatching = false;

    /** @var array<int, string> */
    public array $excludedIds = [];

    public ?int $totalData = null;

    public string $bulkAction = '';

    private ?string $lastSyncedPageSignature = null;

    /** @var array<int, array<string, string>> */
    public array $orphanedExtensionOptions = [
        ['value' => 'jpg', 'label' => 'Gambar JPG/JPEG'],
        ['value' => 'png', 'label' => 'Gambar PNG'],
        ['value' => 'webp', 'label' => 'Gambar WebP'],
        ['value' => 'pdf', 'label' => 'Dokumen PDF'],
        ['value' => 'xlsx', 'label' => 'Berkas Excel (XLSX)'],
    ];

    /** @var array<int, array<string, string>> */
    public array $orphanedSizeOptions = [
        ['value' => '<1mb', 'label' => '< 1 MB'],
        ['value' => '1-10mb', 'label' => '1 MB – 10 MB'],
        ['value' => '>10mb', 'label' => '> 10 MB'],
    ];

    /** @var array<int, array<string, string>> */
    public array $unusedDirOptions = [
        ['value' => 'public/assets', 'label' => 'public/assets (Admin DashLite)'],
        ['value' => 'public/images', 'label' => 'public/images (General Assets)'],
        ['value' => 'storage/app/public', 'label' => 'storage/app/public (Storage)'],
    ];

    /** @var array<int, array<string, string>> */
    public array $unusedExtOptions = [
        ['value' => 'jpg', 'label' => 'JPG / JPEG'],
        ['value' => 'png', 'label' => 'PNG'],
        ['value' => 'webp', 'label' => 'WebP'],
        ['value' => 'svg', 'label' => 'SVG Vector'],
        ['value' => 'gif', 'label' => 'GIF'],
        ['value' => 'ico', 'label' => 'Favicon ICO'],
    ];

    /** @var array<int, array<string, string>> */
    public array $unusedSizeOptions = [
        ['value' => '<50kb', 'label' => '< 50 KB (Icon & Thumbs)'],
        ['value' => '50-500kb', 'label' => '50 KB – 500 KB (Foto Biasa)'],
        ['value' => '>500kb', 'label' => '> 500 KB (Foto Resolusi Tinggi)'],
        ['value' => '>1mb', 'label' => '> 1 MB (Foto Besar / Banner)'],
    ];

    #[Locked]
    public int $retentionDays = 14;

    public bool $previewModalOpen = false;

    /** @var array<string, mixed> */
    public array $previewData = [];

    public bool $logTailModalOpen = false;

    public string $logTailContent = '';

    public int $perPage = 15;

    public function mount(): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $this->retentionDays = Schema::hasTable('storage_retention_rules')
            ? (int) StorageRetentionRule::get('retention_days', 14)
            : 14;

        $this->mountWithJobProgress();
        $this->mountWithProgressiveDeferredLoad();
    }

    public function switchTab(string $tab): void
    {
        $allowedTabs = ['overview', 'orphaned', 'unused_assets', 'broken', 'duplicates', 'quarantine', 'large_logs'];
        $this->activeTab = in_array($tab, $allowedTabs, true) ? $tab : 'overview';
        $this->resetSelection();
        $this->resetPage();
        $this->dispatch('initCharts', tab: $this->activeTab);
        $this->dispatch('refreshSelect2');
    }

    public function resetSelection(): void
    {
        $this->selected = [];
        $this->excludedIds = [];
        $this->selectAll = false;
        $this->selectAllMatching = false;
        $this->bulkAction = '';
        $this->lastSyncedPageSignature = null;
        $this->dispatch('resetSelect');
        $this->dispatch('reset-select2');
        $this->dispatch('refreshSelect2');
    }

    public function resetSelect(): void
    {
        $this->resetSelection();
    }

    public function selectAllMatchingRecords(): void
    {
        $this->selectAllMatching = true;
        $this->excludedIds = [];
        $this->syncSelectionForCurrentPage();
    }

    public function hasBulkSelection(?int $totalMatching = null): bool
    {
        if ($this->selectAllMatching) {
            $total = $totalMatching ?? $this->resolveActiveTabTotalCount();

            return ($total - count($this->excludedIds)) > 0;
        }

        return ! empty($this->selected);
    }

    public function effectiveSelectedCount(?int $totalMatching = null): int
    {
        if ($this->selectAllMatching) {
            $total = $totalMatching ?? $this->resolveActiveTabTotalCount();

            return max(0, $total - count($this->excludedIds));
        }

        return count($this->selected);
    }

    public function syncSelectionForCurrentPage(): void
    {
        $currentPageIds = $this->resolveCurrentPageIds();

        if ($this->selectAllMatching) {
            $excluded = array_map('strval', $this->excludedIds);
            $checkedOnPage = array_values(array_diff($currentPageIds, $excluded));

            $this->selected = $checkedOnPage;
            $this->selectAll = count($currentPageIds) > 0 && count($checkedOnPage) === count($currentPageIds);

            return;
        }

        $currentSelected = array_values(array_unique(array_map('strval', $this->selected)));
        $this->selected = $currentSelected;

        if (count($currentPageIds) > 0) {
            $intersect = array_intersect($currentPageIds, $currentSelected);
            $this->selectAll = count($intersect) === count($currentPageIds);
        } else {
            $this->selectAll = false;
        }
    }

    public function updatedPaginators(mixed $page, mixed $pageName): void
    {
        $signature = (string) $pageName.':'.(string) $page.':'.($this->selectAllMatching ? '1' : '0');
        if ($this->lastSyncedPageSignature === $signature) {
            return;
        }

        $this->lastSyncedPageSignature = $signature;
        $this->syncSelectionForCurrentPage();
    }

    public function updatedPage(mixed $page): void
    {
        $signature = 'page:'.(string) $page.':'.($this->selectAllMatching ? '1' : '0');
        if ($this->lastSyncedPageSignature === $signature) {
            return;
        }

        $this->lastSyncedPageSignature = $signature;
        $this->syncSelectionForCurrentPage();
    }

    public function updatingSearchOrphaned(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterExtension(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterSizeRange(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function resetOrphanedFilters(): void
    {
        $this->searchOrphaned = '';
        $this->filterExtension = '';
        $this->filterSizeRange = '';
        $this->resetSelection();
        $this->resetPage();
        $this->dispatch('select2:sync-values');
    }

    public function updatingSearchUnused(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterUnusedDir(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterUnusedExt(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatingFilterUnusedSize(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function resetUnusedFilters(): void
    {
        $this->searchUnused = '';
        $this->filterUnusedDir = '';
        $this->filterUnusedExt = '';
        $this->filterUnusedSize = '';
        $this->resetSelection();
        $this->resetPage();
        $this->dispatch('select2:sync-values');
    }

    public function updatingSearchQuarantine(): void
    {
        $this->resetSelection();
        $this->resetPage();
    }

    public function updatedPerPage(): void
    {
        $wasSelectAllMatching = $this->selectAllMatching;
        $preservedExcluded = $this->excludedIds;

        $this->resetPage();

        if ($wasSelectAllMatching) {
            $this->selectAllMatching = true;
            $this->excludedIds = $preservedExcluded;
            $this->lastSyncedPageSignature = null;
            $this->syncSelectionForCurrentPage();
        } else {
            $this->resetSelection();
        }
    }

    public function updatedSelectAll(bool $value): void
    {
        $currentPageIds = $this->resolveCurrentPageIds();
        $currentSelected = array_values(array_unique(array_map('strval', $this->selected)));

        if ($value) {
            if ($this->selectAllMatching) {
                $this->excludedIds = array_values(array_diff(
                    array_map('strval', $this->excludedIds),
                    $currentPageIds
                ));
                $this->selected = $currentPageIds;
            } else {
                $this->selected = array_values(array_unique(array_merge($currentSelected, $currentPageIds)));
            }
            $this->selectAll = count($currentPageIds) > 0;
        } else {
            if ($this->selectAllMatching) {
                $this->selected = [];
                $this->excludedIds = [];
                $this->selectAll = false;
                $this->selectAllMatching = false;
            } else {
                $this->selected = array_values(array_diff($currentSelected, $currentPageIds));
                $this->selectAll = false;
            }
        }
    }

    public function updatedSelected(): void
    {
        $currentPageIds = $this->resolveCurrentPageIds();
        $currentSelected = array_values(array_unique(array_map('strval', $this->selected)));
        $this->selected = $currentSelected;

        if ($this->selectAllMatching) {
            $missingOnPage = array_values(array_diff($currentPageIds, $currentSelected));
            $excluded = array_map('strval', $this->excludedIds);
            $excluded = array_values(array_unique(array_merge(
                array_diff($excluded, $currentSelected),
                $missingOnPage
            )));

            $this->excludedIds = $excluded;
            $this->selectAll = count($currentPageIds) > 0 && count($missingOnPage) === 0;

            $totalMatching = $this->resolveActiveTabTotalCount();
            if ($totalMatching > 0 && count($this->excludedIds) >= $totalMatching) {
                $this->selectAllMatching = false;
                $this->excludedIds = [];
                $this->selected = [];
                $this->selectAll = false;
            }

            return;
        }

        if (count($currentPageIds) > 0) {
            $intersect = array_intersect($currentPageIds, $currentSelected);
            $this->selectAll = count($intersect) === count($currentPageIds);
        } else {
            $this->selectAll = false;
        }
    }

    public function runScan(): void
    {
        $this->authorizeManage();

        try {
            $this->startJob(
                ScanStorageOrphansJob::class,
                [true, auth()->id()],
                [
                    'title' => 'Pemindaian Berkas Hantu & Manifest',
                    'message' => 'Memulai pemindaian storage di latar belakang...',
                ],
                'default'
            );

            $this->alertMessage(
                'info',
                'Pemindaian Dijadwalkan',
                'Pemindaian berkas hantu dijalankan secara asinkron di latar belakang.',
                4000
            );
        } catch (Throwable $e) {
            $this->alertMessage('error', 'Gagal Memindai', 'Terjadi kesalahan: '.$e->getMessage(), 5000);
        }
    }

    public function applyBulkAction(): mixed
    {
        $this->authorizeManage();

        if (! $this->hasBulkSelection()) {
            $this->alertMessage('warning', 'Peringatan', 'Pilih minimal satu berkas terlebih dahulu.', 3000);

            return null;
        }

        if (empty($this->bulkAction)) {
            $this->alertMessage('warning', 'Peringatan', 'Silakan pilih aksi massal yang ingin dijalankan.', 3000);

            return null;
        }

        $count = $this->effectiveSelectedCount();
        $payload = $this->selectAllMatching ? 'ALL_MATCHING' : $this->selected;

        match ($this->bulkAction) {
            'quarantine' => $this->alertEvent(
                'warning',
                'Konfirmasi Karantina Massal',
                "Apakah Anda yakin ingin memindahkan {$count} berkas hantu terpilih ke Brankas Karantina Aman (Masa Retensi: {$this->retentionDays} hari)?",
                'confirmQuarantineBulk',
                $payload
            ),
            'whitelist' => $this->alertEvent(
                'info',
                'Konfirmasi Whitelist',
                "Apakah Anda yakin ingin memasukkan {$count} berkas terpilih ke daftar pengecualian (Whitelist)?",
                'confirmWhitelistBulk',
                $payload
            ),
            'delete_permanent' => $this->alertEvent(
                'danger',
                'Konfirmasi Hapus Permanen',
                "PERINGATAN KRITIS: Anda akan menghapus permanen {$count} berkas dari server. Tindakan ini TIDAK DAPAT DIBATALKAN!",
                'confirmDeletePermanentBulk',
                $payload
            ),
            'restore_quarantine' => $this->alertEvent(
                'info',
                'Konfirmasi Pemulihan Massal',
                "Apakah Anda yakin ingin memulihkan {$count} berkas karantina terpilih ke lokasi direktori aslinya?",
                'confirmRestoreQuarantineBulk',
                $payload
            ),
            'purge_quarantine' => $this->alertEvent(
                'danger',
                'Konfirmasi Purge Karantina',
                "Apakah Anda yakin ingin menghapus permanen {$count} berkas terpilih dari Brankas Karantina?",
                'confirmPurgeQuarantineBulk',
                $payload
            ),
            'quarantine_unused' => $this->alertEvent(
                'warning',
                'Konfirmasi Karantina Aset Template',
                "Apakah Anda yakin ingin memindahkan {$count} berkas gambar template tak terpakai ke Brankas Karantina Aman?",
                'confirmQuarantineUnusedBulk',
                $payload
            ),
            'delete_permanent_unused' => $this->alertEvent(
                'danger',
                'Konfirmasi Hapus Permanen Aset',
                "PERINGATAN KRITIS: Anda akan menghapus permanen {$count} file gambar template dari disk server. Tindakan ini TIDAK DAPAT DIBATALKAN!",
                'confirmDeletePermanentUnusedBulk',
                $payload
            ),
            'whitelist_unused' => $this->alertEvent(
                'info',
                'Konfirmasi Whitelist Aset',
                "Apakah Anda yakin ingin memasukkan {$count} berkas template terpilih ke daftar Whitelist (dikecualikan dari pembersihan)?",
                'confirmWhitelistUnusedBulk',
                $payload
            ),
            default => null,
        };

        if ($this->bulkAction === 'backup_zip_unused') {
            return $this->downloadUnusedBackup();
        }

        return null;
    }

    #[On('confirmQuarantineBulk')]
    public function executeQuarantineBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('quarantine', 'Karantina Berkas Hantu', $data);
    }

    #[On('confirmWhitelistBulk')]
    public function executeWhitelistBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('whitelist', 'Whitelist Berkas Hantu', $data);
    }

    #[On('confirmDeletePermanentBulk')]
    public function executeDeletePermanentBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('delete_permanent', 'Hapus Permanen Berkas Hantu', $data);
    }

    #[On('confirmRestoreQuarantineBulk')]
    public function executeRestoreQuarantineBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('restore_quarantine', 'Pulihkan Berkas Karantina', $data);
    }

    #[On('confirmPurgeQuarantineBulk')]
    public function executePurgeQuarantineBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('purge_quarantine', 'Purge Berkas Karantina', $data);
    }

    public function quarantineSingle(string|int $id): void
    {
        $this->authorizeManage();

        $result = app(StorageService::class)->quarantineOrphanedFiles([$id], $this->retentionDays, auth()->id());

        if ($result['count'] > 0) {
            $this->alertMessage('success', 'Berhasil', 'Berkas berhasil dipindahkan ke Brankas Karantina.', 2500);
        } else {
            $this->alertMessage('error', 'Gagal', 'Berkas gagal dipindahkan atau tidak ditemukan.', 2500);
        }

        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function restoreSingle(int $quarantineId): void
    {
        $this->authorizeManage();

        if (app(StorageService::class)->restoreQuarantinedFile($quarantineId)) {
            $this->alertMessage('success', 'Berhasil', 'Berkas berhasil dipulihkan ke lokasi direktori aslinya.', 2500);
        } else {
            $this->alertMessage('error', 'Gagal', 'Gagal memulihkan berkas.', 2500);
        }

        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function purgeSingle(int $quarantineId): void
    {
        $this->authorizeManage();

        $this->alertEvent(
            'danger',
            'Hapus Permanen',
            'Apakah Anda yakin ingin memusnahkan berkas karantina ini secara permanen?',
            'confirmPurgeSingle',
            ['id' => $quarantineId]
        );
    }

    #[On('confirmPurgeSingle')]
    public function executePurgeSingle(array $data): void
    {
        $this->authorizeManage();

        $id = (int) ($data['id'] ?? 0);
        if (app(StorageService::class)->purgeQuarantinedFile($id)) {
            $this->alertMessage('success', 'Berhasil', 'Berkas karantina berhasil dimusnahkan secara permanen.', 2500);
        } else {
            $this->alertMessage('error', 'Gagal', 'Gagal menghapus berkas.', 2500);
        }

        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function purgeAllExpired(): void
    {
        $this->authorizeManage();

        $count = app(StorageService::class)->purgeExpiredQuarantine();

        $this->alertMessage('success', 'Auto-Purge Selesai', "{$count} berkas karantina yang kedaluwarsa berhasil dihapus permanen.", 3000);
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function openPreview(string $category, string|int $identifier): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $service = app(StorageService::class);

        if ($category === 'orphaned') {
            $item = $service->getDetectedOrphanedItems()->first(
                fn (array $row): bool => (string) ($row['id'] ?? '') === (string) $identifier
            );
            if ($item) {
                $relPath = PathJail::assertSafeRelativePath((string) ($item['file_path'] ?? ''));
                $disk = (string) ($item['disk'] ?? 'public');
                $fullPath = $disk === 'private' ? storage_path('app/private/'.$relPath) : storage_path('app/public/'.$relPath);
                $ext = strtolower((string) ($item['file_extension'] ?? ''));
                $isImage = $disk === 'public' && in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true);
                $isText = in_array($ext, ['txt', 'json', 'log', 'csv', 'md'], true);

                $this->previewData = [
                    'title' => (string) ($item['file_name'] ?? ''),
                    'path' => $relPath,
                    'size' => (string) ($item['formatted_size'] ?? '-'),
                    'date' => (string) ($item['file_last_modified'] ?? '-'),
                    'is_image' => $isImage,
                    'is_pdf' => $ext === 'pdf',
                    'is_text' => $isText,
                    'url' => $isImage ? asset('storage/'.$relPath) : null,
                    'text_content' => ($isText && File::exists($fullPath)) ? mb_substr(File::get($fullPath), 0, 5000) : '',
                ];
                $this->previewModalOpen = true;
            }
        } elseif ($category === 'quarantined') {
            $qFile = StorageQuarantinedFile::find($identifier);
            if ($qFile) {
                $safeQuarantine = PathJail::assertSafeRelativePath((string) $qFile->quarantine_path);
                $fullPath = storage_path('app/'.$safeQuarantine);
                $ext = strtolower(pathinfo($qFile->file_name, PATHINFO_EXTENSION));
                $isText = in_array($ext, ['txt', 'json', 'log', 'csv', 'md'], true);

                $this->previewData = [
                    'title' => $qFile->file_name.' (Karantina)',
                    'path' => $qFile->original_path,
                    'size' => $qFile->formatted_size,
                    'date' => $qFile->created_at?->format('d M Y H:i') ?? '-',
                    'is_image' => false,
                    'is_pdf' => $ext === 'pdf',
                    'is_text' => $isText,
                    'url' => null,
                    'text_content' => ($isText && File::exists($fullPath)) ? mb_substr(File::get($fullPath), 0, 5000) : '',
                ];
                $this->previewModalOpen = true;
            }
        } elseif ($category === 'large') {
            $filePath = $service->getFilePathByHash((string) $identifier, 'large');
            if ($filePath && File::exists($filePath)) {
                $ext = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
                $this->previewData = [
                    'title' => basename($filePath),
                    'path' => str_replace(base_path().'/', '', $filePath),
                    'size' => $service->formatBytes((int) filesize($filePath)),
                    'date' => date('d M Y H:i', (int) filemtime($filePath)),
                    'is_image' => in_array($ext, ['jpg', 'jpeg', 'png', 'webp'], true),
                    'is_pdf' => $ext === 'pdf',
                    'is_text' => in_array($ext, ['txt', 'log', 'json'], true),
                    'url' => str_contains($filePath, 'storage/app/public') ? asset('storage/'.str_replace(storage_path('app/public/'), '', $filePath)) : null,
                    'text_content' => '',
                ];
                $this->previewModalOpen = true;
            }
        } elseif (($category === 'unused_assets' || $category === 'unused') && Schema::hasTable('storage_unused_assets')) {
            $asset = is_numeric($identifier)
                ? StorageUnusedAsset::find($identifier)
                : StorageUnusedAsset::where('relative_path', $identifier)->first();

            if ($asset) {
                $fullPath = base_path($asset->relative_path);
                $ext = strtolower((string) $asset->extension);
                $isImage = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp', 'ico'], true);
                $isText = in_array($ext, ['txt', 'json', 'log', 'csv', 'md'], true);

                $this->previewData = [
                    'title' => $asset->filename,
                    'path' => $asset->relative_path,
                    'size' => $asset->formatted_size,
                    'date' => $asset->last_scanned_at ? $asset->last_scanned_at->format('d M Y H:i') : '-',
                    'is_image' => $isImage,
                    'is_pdf' => $ext === 'pdf',
                    'is_text' => $isText,
                    'url' => $asset->preview_url,
                    'text_content' => ($isText && File::exists($fullPath)) ? mb_substr(File::get($fullPath), 0, 5000) : '',
                ];
                $this->previewModalOpen = true;
            }
        }
    }

    public function previewFile(string $relativePath): void
    {
        $this->openPreview('unused_assets', $relativePath);
    }

    public function closePreview(): void
    {
        $this->previewModalOpen = false;
        $this->previewData = [];
    }

    public function openLogTail(): void
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        $this->logTailContent = app(StorageService::class)->getLogTail(100);
        $this->logTailModalOpen = true;
    }

    public function closeLogTail(): void
    {
        $this->logTailModalOpen = false;
        $this->logTailContent = '';
    }

    public function rotateLog(): void
    {
        $this->authorizeManage();

        if (app(StorageService::class)->rotateLogFile()) {
            $this->alertMessage('success', 'Rotasi Log Berhasil', 'File laravel.log telah dikompresi menjadi arsip .gz dan log aktif telah direset.', 3500);
        } else {
            $this->alertMessage('warning', 'Informasi', 'File laravel.log kosong atau tidak memerlukan rotasi.', 2500);
        }

        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function cleanTempFiles(): void
    {
        $this->authorizeManage();

        $this->alertEvent(
            'warning',
            'Konfirmasi Pembersihan',
            'Apakah Anda yakin ingin menghapus semua file temporer Livewire?',
            'confirmCleanTemp'
        );
    }

    #[On('confirmCleanTemp')]
    public function confirmCleanTemp(): void
    {
        $this->authorizeManage();

        $count = app(StorageService::class)->cleanTempFiles();
        $this->alertMessage('success', 'Berhasil', "{$count} file temporer Livewire berhasil dibersihkan.", 3000);
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function clearAllLogs(): void
    {
        $this->authorizeManage();

        $this->alertEvent(
            'danger',
            'Konfirmasi Pembersihan Log',
            'Apakah Anda yakin ingin mengosongkan SEMUA file log sistem? Tindakan ini tidak dapat dibatalkan.',
            'confirmClearAllLogs'
        );
    }

    #[On('confirmClearAllLogs')]
    public function executeClearAllLogs(): void
    {
        $this->authorizeManage();

        $count = app(StorageService::class)->clearAllLogs();
        $this->alertMessage('success', 'Berhasil', "{$count} file log berhasil dikosongkan.", 3000);
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    #[On('confirmQuarantineUnusedBulk')]
    public function executeQuarantineUnusedBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('quarantine_unused', 'Karantina Aset Template', $data);
    }

    #[On('confirmDeletePermanentUnusedBulk')]
    public function executeDeletePermanentUnusedBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('delete_permanent_unused', 'Hapus Permanen Aset Template', $data);
    }

    #[On('confirmWhitelistUnusedBulk')]
    public function executeWhitelistUnusedBulk(mixed $data = null): void
    {
        $this->dispatchBulkStorageJob('whitelist_unused', 'Whitelist Aset Template', $data);
    }

    public function runUnusedScan(): void
    {
        $this->authorizeManage();

        try {
            $result = app(StorageService::class)->scanUnusedTemplateAssets();

            $this->alertMessage(
                'success',
                'Pemindaian Aset Selesai',
                "Berhasil memindai {$result['total_scanned']} file template. Ditemukan {$result['unused_count']} berkas tak terpakai ({$result['formatted_bytes']}) dengan potensi penghematan ruang disk (Durasi: {$result['duration']}s).",
                5000
            );

            $this->resetSelection();
            $this->dispatch('$refresh');
            $this->dispatch('initCharts');
            $this->dispatch('refreshSelect2');
        } catch (Throwable $e) {
            $this->alertMessage('error', 'Gagal Memindai', 'Terjadi kesalahan: '.$e->getMessage(), 5000);
        }
    }

    public function quarantineUnused(int $id): void
    {
        $this->authorizeManage();

        $count = app(StorageService::class)->quarantineUnusedAssets([$id]);
        if ($count > 0) {
            $this->alertMessage('success', 'Berhasil', 'Aset template dipindahkan ke Brankas Karantina.', 2500);
        } else {
            $this->alertMessage('error', 'Gagal', 'Gagal memindahkan aset ke karantina.', 2500);
        }
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function restoreUnused(int $id): void
    {
        $this->authorizeManage();

        if (app(StorageService::class)->restoreUnusedAsset($id)) {
            $this->alertMessage('success', 'Dipulihkan', 'Aset berhasil dikembalikan ke direktori template aslinya.', 2500);
        } else {
            $this->alertMessage('error', 'Gagal', 'Tidak dapat memulihkan berkas.', 2500);
        }
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function whitelistUnused(int $id): void
    {
        $this->authorizeManage();

        if (app(StorageService::class)->whitelistUnusedAsset($id, 'Whitelist Satuan')) {
            $this->alertMessage('success', 'Whitelist', 'Aset berhasil dimasukkan ke daftar Whitelist.', 2500);
        } else {
            $this->alertMessage('error', 'Gagal', 'Gagal menambahkan ke whitelist.', 2500);
        }
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function deleteUnused(int $id): void
    {
        $this->authorizeManage();

        $this->alertEvent(
            'danger',
            'Hapus Permanen Aset Template',
            'Apakah Anda yakin ingin memusnahkan file template ini secara permanen dari server? Tindakan ini tidak dapat dibatalkan.',
            'confirmDeleteUnusedSingle',
            ['id' => $id]
        );
    }

    #[On('confirmDeleteUnusedSingle')]
    public function executeDeleteUnusedSingle(array $data): void
    {
        $this->authorizeManage();

        $id = (int) ($data['id'] ?? 0);
        app(StorageService::class)->deleteUnusedAssetsPermanently([$id]);
        $this->alertMessage('success', 'Dihapus', 'File template berhasil dihapus permanen dari server.', 2500);
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    public function downloadUnusedBackup(): mixed
    {
        $this->authorizeManage();

        if (! Schema::hasTable('storage_unused_assets')) {
            $this->alertMessage('warning', 'Peringatan', 'Tabel aset template belum tersedia.', 3000);

            return null;
        }

        if ($this->selectAllMatching) {
            $excludedIntIds = array_values(array_filter(array_map(
                static fn (string $id): int => is_numeric($id) ? (int) $id : 0,
                $this->excludedIds
            ), static fn (int $id): bool => $id > 0));

            $ids = $this->getUnusedAssetsQuery()
                ->when($excludedIntIds !== [], fn ($q) => $q->whereNotIn('id', $excludedIntIds))
                ->limit(150)
                ->pluck('id')
                ->toArray();
        } else {
            $ids = ! empty($this->selected)
                ? array_map('intval', $this->selected)
                : StorageUnusedAsset::where('status', 'detected')->limit(150)->pluck('id')->toArray();
        }

        if (empty($ids)) {
            $this->alertMessage('warning', 'Peringatan', 'Tidak ada berkas yang dipilih untuk di-backup.', 3000);

            return null;
        }

        $zipPath = app(StorageService::class)->generateBackupZip($ids);

        if ($zipPath && file_exists($zipPath)) {
            $this->alertMessage('success', 'Cadangan Dibuat', 'Arsip ZIP berhasil dibuat dan mulai diunduh.', 3000);

            return response()->download($zipPath)->deleteFileAfterSend(true);
        }

        $this->alertMessage('error', 'Gagal', 'Tidak dapat membuat arsip ZIP cadangan.', 3000);

        return null;
    }

    private function authorizeManage(): void
    {
        Gate::authorize('manage', StoragePolicy::class);
    }

    private function dispatchBulkStorageJob(string $action, string $title, mixed $data = null): void
    {
        $this->authorizeManage();

        $payloadData = is_array($data) && isset($data['data']) ? $data['data'] : $data;
        $isAll = $payloadData === 'ALL_MATCHING' || ($payloadData === null && $this->selectAllMatching);

        if ($isAll) {
            $ids = [];
            $excludedIds = array_values(array_unique(array_filter(
                array_map('strval', $this->excludedIds),
                static fn (string $v): bool => $v !== ''
            )));

            $filterCriteria = [
                'searchOrphaned' => $this->searchOrphaned,
                'filterExtension' => $this->filterExtension,
                'filterSizeRange' => $this->filterSizeRange,
                'searchUnused' => $this->searchUnused,
                'filterUnusedDir' => $this->filterUnusedDir,
                'filterUnusedExt' => $this->filterUnusedExt,
                'filterUnusedSize' => $this->filterUnusedSize,
                'searchQuarantine' => $this->searchQuarantine,
                'excluded_ids' => $excludedIds,
            ];

            $totalCount = max(0, $this->resolveActionTabTotalCount($action) - count($excludedIds));
        } else {
            $rawIds = $payloadData ?? $this->selected;
            $ids = array_values(array_unique(array_filter(
                array_map('strval', (array) $rawIds),
                static fn (string $v): bool => $v !== ''
            )));
            $filterCriteria = [
                'excluded_ids' => [],
            ];
            $totalCount = count($ids);
        }

        if ($totalCount <= 0) {
            $this->alertMessage('warning', 'Peringatan', 'Tidak ada berkas yang memenuhi kriteria aksi massal.', 3000);

            return;
        }

        $this->startJob(
            BulkStorageActionJob::class,
            [
                $action,
                $ids,
                $isAll,
                $filterCriteria,
                $this->retentionDays,
                (int) (auth()->id() ?? 0),
            ],
            [
                'title' => "Scheduler Task V.1.0: {$title}",
                'message' => "Memproses {$totalCount} berkas di latar belakang...",
                'total' => $totalCount,
                'tick_every' => 25,
                'actor_id' => auth()->id(),
                'excluded_ids' => $filterCriteria['excluded_ids'],
            ],
            'bulk'
        );

        $this->resetSelection();
        $this->alertMessage(
            'info',
            'Tugas Latar Belakang Diluncurkan',
            "{$title} ({$totalCount} berkas) dijadwalkan melalui Scheduler Task V.1.0.",
            3500
        );
        $this->dispatch('$refresh');
        $this->dispatch('initCharts');
    }

    private function resolveActiveTabTotalCount(): int
    {
        if ($this->activeTab === 'orphaned') {
            return $this->getFilteredOrphanedItems()->count();
        }

        if ($this->activeTab === 'quarantine' && Schema::hasTable('storage_quarantined_files')) {
            return (int) $this->getQuarantineQuery()->count();
        }

        if ($this->activeTab === 'unused_assets' && Schema::hasTable('storage_unused_assets')) {
            return (int) $this->getUnusedAssetsQuery()->count();
        }

        return (int) ($this->totalData ?? 0);
    }

    private function resolveActionTabTotalCount(string $action): int
    {
        if (in_array($action, ['quarantine', 'whitelist', 'delete_permanent'], true)) {
            return $this->getFilteredOrphanedItems()->count();
        }

        if (in_array($action, ['restore_quarantine', 'purge_quarantine'], true)) {
            return Schema::hasTable('storage_quarantined_files')
                ? (int) $this->getQuarantineQuery()->count()
                : 0;
        }

        if (in_array($action, ['quarantine_unused', 'delete_permanent_unused', 'whitelist_unused'], true)) {
            return Schema::hasTable('storage_unused_assets')
                ? (int) $this->getUnusedAssetsQuery()->count()
                : 0;
        }

        return $this->resolveActiveTabTotalCount();
    }

    /**
     * @return array<int, string>
     */
    private function resolveCurrentPageIds(): array
    {
        if ($this->activeTab === 'orphaned') {
            return collect($this->getFilteredOrphanedPaginator()->items())
                ->map(static fn ($item): string => (string) (is_array($item) ? ($item['id'] ?? '') : $item->id))
                ->filter()
                ->values()
                ->all();
        }

        if ($this->activeTab === 'quarantine' && Schema::hasTable('storage_quarantined_files')) {
            return $this->getQuarantineQuery()->paginate($this->perPage)->pluck('id')->map(fn ($id): string => (string) $id)->toArray();
        }

        if ($this->activeTab === 'unused_assets' && Schema::hasTable('storage_unused_assets')) {
            return $this->getUnusedAssetsQuery()->paginate($this->perPage)->pluck('id')->map(fn ($id): string => (string) $id)->toArray();
        }

        return [];
    }

    private function getFilteredOrphanedItems(): Collection
    {
        $items = app(StorageService::class)->getDetectedOrphanedItems();

        return $items->filter(function (array $row): bool {
            if ($this->searchOrphaned !== '') {
                $needle = strtolower($this->searchOrphaned);
                $haystack = strtolower(($row['file_name'] ?? '').' '.($row['file_path'] ?? ''));
                if (! str_contains($haystack, $needle)) {
                    return false;
                }
            }

            if ($this->filterExtension !== '' && strtolower((string) ($row['file_extension'] ?? '')) !== strtolower($this->filterExtension)) {
                return false;
            }

            $size = (int) ($row['file_size'] ?? 0);
            if ($this->filterSizeRange === '<1mb' && $size >= 1048576) {
                return false;
            }
            if ($this->filterSizeRange === '1-10mb' && ($size < 1048576 || $size > 10485760)) {
                return false;
            }
            if ($this->filterSizeRange === '>10mb' && $size <= 10485760) {
                return false;
            }

            return true;
        })->values();
    }

    private function getFilteredOrphanedPaginator(): LengthAwarePaginator
    {
        return $this->paginateCollection($this->getFilteredOrphanedItems(), $this->perPage);
    }

    private function paginateCollection(Collection $items, int $perPage): LengthAwarePaginator
    {
        $perPage = max(1, $perPage);
        $page = max(1, (int) $this->getPage());
        $total = $items->count();
        $slice = $items->slice(($page - 1) * $perPage, $perPage)->values();

        return new LengthAwarePaginator(
            $slice,
            $total,
            $perPage,
            $page,
            ['path' => request()->url(), 'query' => request()->query()]
        );
    }

    private function getUnusedAssetsQuery()
    {
        return StorageUnusedAsset::where('status', 'detected')
            ->when(! empty($this->searchUnused), function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('filename', 'like', '%'.$this->searchUnused.'%')
                        ->orWhere('relative_path', 'like', '%'.$this->searchUnused.'%');
                });
            })
            ->when(! empty($this->filterUnusedDir), fn ($q) => $q->where('directory_group', $this->filterUnusedDir))
            ->when(! empty($this->filterUnusedExt), fn ($q) => $q->where('extension', strtolower($this->filterUnusedExt)))
            ->when(! empty($this->filterUnusedSize), function ($q): void {
                if ($this->filterUnusedSize === '<50kb') {
                    $q->where('size_bytes', '<', 51200);
                } elseif ($this->filterUnusedSize === '50-500kb') {
                    $q->whereBetween('size_bytes', [51200, 512000]);
                } elseif ($this->filterUnusedSize === '>500kb') {
                    $q->where('size_bytes', '>', 512000);
                } elseif ($this->filterUnusedSize === '>1mb') {
                    $q->where('size_bytes', '>', 1048576);
                }
            })
            ->latest('size_bytes');
    }

    private function getQuarantineQuery()
    {
        return StorageQuarantinedFile::where('status', 'active')
            ->when(! empty($this->searchQuarantine), function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('file_name', 'like', '%'.$this->searchQuarantine.'%')
                        ->orWhere('original_path', 'like', '%'.$this->searchQuarantine.'%');
                });
            })
            ->latest('id');
    }

    public function render()
    {
        Gate::authorize('viewAny', StoragePolicy::class);

        if (! $this->readyToLoad) {
            return view('livewire.system.storage-center', [
                'disk' => ['total' => 1, 'free' => 1, 'used' => 0, 'percentage' => 0, 'status' => 'Normal'],
                'breakdown' => ['root' => 0, 'temp' => 0, 'backups' => 0, 'public' => 0, 'private' => 0, 'quarantine' => 0, 'logs' => 0],
                'health' => ['score' => 100, 'grade' => 'A', 'grade_color' => 'success', 'grade_label' => 'Memuat...', 'recommendations' => [], 'orphaned_count' => 0, 'orphaned_bytes' => 0, 'days_remaining' => 999, 'exhaustion_date' => '-'],
                'latestScan' => null,
                'counts' => ['orphaned' => 0, 'unused' => 0, 'unused_bytes' => 0, 'broken' => 0, 'quarantine' => 0],
                'orphanedFiles' => null,
                'orphanedExtensions' => collect(),
                'unusedAssets' => null,
                'unusedDirStats' => collect(),
                'unusedExtensions' => collect(),
                'brokenLinks' => null,
                'duplicates' => null,
                'quarantinedFiles' => null,
                'largeFiles' => [],
                'logFiles' => [],
            ])->layout('layouts.base')->layoutData(['title' => 'Storage Center Enterprise']);
        }

        $service = app(StorageService::class);
        $disk = $service->getDiskUsage();
        $breakdown = $service->getStorageBreakdown();
        $health = $service->calculateStorageHealth();
        $latestScan = Schema::hasTable('storage_scan_histories')
            ? StorageScanHistory::where('status', 'completed')->latest()->first()
            : null;

        $orphanedFiles = null;
        $orphanedExtensions = collect();
        $unusedAssets = null;
        $unusedDirStats = collect();
        $unusedExtensions = collect();
        $brokenLinks = null;
        $duplicates = null;
        $quarantinedFiles = null;
        $largeFiles = null;
        $logFiles = null;

        $hasUnused = Schema::hasTable('storage_unused_assets');
        $hasBroken = Schema::hasTable('storage_broken_links');
        $hasQuarantine = Schema::hasTable('storage_quarantined_files');

        if ($this->activeTab === 'orphaned') {
            $orphanedFiles = $this->getFilteredOrphanedPaginator();
            $this->totalData = $orphanedFiles->total();
            $orphanedExtensions = $service->getDetectedOrphanedItems()
                ->groupBy(fn (array $row): string => (string) ($row['file_extension'] ?: 'lainnya'))
                ->map(fn (Collection $group, string $ext): object => (object) [
                    'file_extension' => $ext,
                    'total_count' => $group->count(),
                    'total_size' => $group->sum('file_size'),
                ])
                ->values();
        } elseif ($this->activeTab === 'unused_assets') {
            $unusedAssets = $hasUnused
                ? $this->getUnusedAssetsQuery()->paginate($this->perPage)
                : new LengthAwarePaginator([], 0, $this->perPage ?: 15);
            $this->totalData = $unusedAssets->total();
            $unusedDirStats = $hasUnused
                ? StorageUnusedAsset::where('status', 'detected')
                    ->select('directory_group', DB::raw('count(*) as count'), DB::raw('sum(size_bytes) as total_size'))
                    ->groupBy('directory_group')
                    ->get()
                : collect();
            $unusedExtensions = $hasUnused
                ? StorageUnusedAsset::where('status', 'detected')
                    ->select('extension', DB::raw('count(*) as count'), DB::raw('sum(size_bytes) as total_size'))
                    ->groupBy('extension')
                    ->get()
                : collect();
        } elseif ($this->activeTab === 'broken') {
            if ($hasBroken) {
                $brokenLinks = StorageBrokenLink::when(! empty($this->searchBroken), function ($q): void {
                    $q->where(function ($sub): void {
                        $sub->where('missing_file_path', 'like', '%'.$this->searchBroken.'%')
                            ->orWhere('target_table', 'like', '%'.$this->searchBroken.'%')
                            ->orWhere('record_id', 'like', '%'.$this->searchBroken.'%');
                    });
                })->latest('id')->paginate($this->perPage);
            } else {
                $brokenItems = collect(is_array($latestScan?->scan_summary['broken_links'] ?? null) ? $latestScan->scan_summary['broken_links'] : [])
                    ->map(static fn (array $item): object => (object) $item);
                $brokenLinks = $this->paginateCollection($brokenItems, $this->perPage);
            }
            $this->totalData = $brokenLinks->total();
        } elseif ($this->activeTab === 'duplicates') {
            $duplicates = $service->getDuplicateFiles();
            $this->totalData = count($duplicates['groups'] ?? []);
        } elseif ($this->activeTab === 'quarantine') {
            $quarantinedFiles = $hasQuarantine
                ? $this->getQuarantineQuery()->paginate($this->perPage)
                : new LengthAwarePaginator([], 0, $this->perPage ?: 15);
            $this->totalData = $quarantinedFiles->total();
        } elseif ($this->activeTab === 'large_logs') {
            $largeFiles = $service->getLargeFiles();
            $logFiles = $service->getLogFiles();

            if (! empty($this->searchLarge)) {
                $s = strtolower($this->searchLarge);
                $largeFiles = array_filter($largeFiles, static fn (array $f): bool => str_contains(strtolower((string) $f['filename']), $s) || str_contains(strtolower((string) $f['path']), $s));
            }
        }

        $counts = [
            'orphaned' => (int) ($health['orphaned_count'] ?? 0),
            'unused' => $hasUnused ? StorageUnusedAsset::where('status', 'detected')->count() : 0,
            'unused_bytes' => $hasUnused ? (int) StorageUnusedAsset::where('status', 'detected')->sum('size_bytes') : 0,
            'broken' => (int) ($health['broken_links_count'] ?? 0),
            'quarantine' => $hasQuarantine ? StorageQuarantinedFile::where('status', 'active')->count() : 0,
        ];

        return view('livewire.system.storage-center', [
            'disk' => $disk,
            'breakdown' => $breakdown,
            'health' => $health,
            'latestScan' => $latestScan,
            'counts' => $counts,
            'orphanedFiles' => $orphanedFiles,
            'orphanedExtensions' => $orphanedExtensions,
            'unusedAssets' => $unusedAssets,
            'unusedDirStats' => $unusedDirStats,
            'unusedExtensions' => $unusedExtensions,
            'brokenLinks' => $brokenLinks,
            'duplicates' => $duplicates,
            'quarantinedFiles' => $quarantinedFiles,
            'largeFiles' => $largeFiles,
            'logFiles' => $logFiles,
        ])->layout('layouts.base')->layoutData(['title' => 'Storage Center Enterprise']);
    }
}
