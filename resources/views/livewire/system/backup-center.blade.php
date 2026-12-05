<div class="container-fluid" @if ($readyToLoad) wire:poll.visible.15s @else wire:init="loadDataInit" @endif>
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- Executive Header Block -->
            <x-custom.table.executive-header
                theme="cyan"
                title="Backup Center"
                badge="Spatie AES-256"
                icon="ni-download-cloud"
                tooltip="Pusat pembuatan cadangan database terenkripsi AES-256, pemeriksaan keutuhan berkas SHA-256, dan pencadangan jarak jauh ke Cloud Storage."
                description="Orkestrasi pencadangan Spatie Laravel Backup terenkripsi AES-256, verifikasi checksum SHA-256, unggah cloud, dan pemulihan aman via CLI."
            >
                <x-slot:actions>
                    @can('system.backup.manage')
                        <x-custom.table.header-action-button
                            variant="primary"
                            icon="ni-plus-circle"
                            label="Trigger Manual Backup"
                            loading-label="Memproses..."
                            tooltip="Buat arsip cadangan database baru sekarang secara asinkron di latar belakang"
                            wire-click="triggerManualBackup"
                            wire-target="triggerManualBackup,executeManualBackup"
                        />
                    @endcan
                </x-slot:actions>
                <x-slot:moreActions>
                    @can('system.backup.manage')
                        <x-custom.table.header-more-item
                            icon="ni-cloud-up"
                            label="Tambah Koneksi Cloud Backup"
                            wire-click="openCloudConnectionModal"
                        />
                        <x-custom.table.header-more-item
                            icon="ni-terminal"
                            label="Panduan Restore CLI"
                            wire-click="showCliRestoreInfo(0)"
                        />
                    @endcan
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            <!-- CLI-Only Restore Notice (DEC-11) -->
            <div class="alert alert-info border rounded-3 mb-4 d-flex align-items-start gap-2">
                <em class="icon ni ni-terminal fs-4 text-info mt-1"></em>
                <div class="small">
                    <strong class="d-inline-flex align-items-center gap-1">
                        <span>Pemulihan Database CLI-Only (DEC-11):</span>
                        <x-custom.tooltip-hint text="Pemulihan (restore) sengaja dikunci hanya melalui terminal server agar tidak terputus akibat batas waktu peramban dan mencegah penimpaan data aktif secara tidak sengaja." />
                    </strong>
                    Demi keamanan integritas data, fitur restore melalui Web UI dinonaktifkan. Untuk memulihkan cadangan terverifikasi SHA-256, jalankan pada terminal server:
                    <code class="ms-1">php artisan platform:backup-restore &lt;backup_id&gt;</code>
                </div>
            </div>

            <!-- Last SHA-256 Verification Banner -->
            @if (is_array($lastVerification))
                <div class="alert {{ ($lastVerification['valid'] ?? false) ? 'alert-success' : 'alert-danger' }} border rounded-3 mb-4 d-flex align-items-center justify-content-between gap-2">
                    <div class="small">
                        <strong>Verifikasi #{{ $lastVerification['backup_id'] ?? '-' }} ({{ $lastVerification['filename'] ?? '' }}):</strong>
                        {{ $lastVerification['message'] ?? '' }}
                        @if (! empty($lastVerification['actual']))
                            <div class="font-monospace mt-1">SHA-256: {{ $lastVerification['actual'] }}</div>
                        @endif
                    </div>
                    <button type="button" class="btn-close" wire:click="$set('lastVerification', null)"></button>
                </div>
            @endif

            <!-- KPI Stat Cards Deck -->
            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        title="Total Backup"
                        :value="$stats['total_backups'] ?? 0"
                        :subtitle="($stats['encrypted_count'] ?? 0) . ' terenkripsi AES-256'"
                        theme="primary"
                        icon="ni-hard-drive"
                    />
                    <x-custom.cards.metric-card
                        title="Ukuran Total"
                        :value="round(($stats['total_size'] ?? 0) / 1024 / 1024, 2) . ' MB'"
                        subtitle="Kapasitas media arsip"
                        theme="info"
                        icon="ni-layers"
                    />
                    <x-custom.cards.metric-card
                        title="Backup Terakhir"
                        :value="($stats['last_backup'] && $stats['last_backup']->completed_at) ? $stats['last_backup']->completed_at->diffForHumans() : 'Belum Ada'"
                        subtitle="Arsip siap verifikasi"
                        theme="success"
                        icon="ni-shield-check"
                    />
                    <x-custom.cards.metric-card
                        title="Backup Gagal"
                        :value="$stats['failed_count'] ?? 0"
                        :subtitle="($stats['failed_count'] ?? 0) > 0 ? 'Perlu investigasi' : 'Zero failure'"
                        :theme="($stats['failed_count'] ?? 0) > 0 ? 'danger' : 'warning'"
                        :icon="($stats['failed_count'] ?? 0) > 0 ? 'ni-alert-circle' : 'ni-check'"
                    />
                </div>
            @endif

            <!-- Cloud Connections Summary Strip (with Sudo Mode protected Add/Edit) -->
            @if ($readyToLoad)
                <x-custom.table.card :loading="false" class="mb-4">
                    <div class="card-inner py-3 d-flex align-items-center justify-content-between flex-wrap gap-2 border-bottom">
                        <div>
                            <h6 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                <span>Koneksi Cloud Storage Backup</span>
                                <x-custom.tooltip-hint text="Daftar tujuan penyimpanan cadangan jarak jauh (seperti S3 Bucket atau Google Drive). Perubahan kunci akses dilindungi konfirmasi kata sandi Sudo Mode." />
                            </h6>
                            <span class="text-muted small d-block">Penambahan atau perubahan kredensial koneksi dilindungi Sudo Mode 10 menit.</span>
                        </div>
                        <button type="button"
                            wire:click="openCloudConnectionModal"
                            wire:loading.attr="disabled"
                            wire:target="openCloudConnectionModal"
                            data-bs-toggle="tooltip"
                            data-bs-title="Tambahkan tujuan penyimpanan awan baru untuk salinan cadangan"
                            class="btn btn-sm btn-outline-primary rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1">
                            <span wire:loading.remove wire:target="openCloudConnectionModal">
                                <em class="icon ni ni-plus me-1"></em><span>Tambah Koneksi</span>
                            </span>
                            <span wire:loading wire:target="openCloudConnectionModal" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span><span>Membuka...</span>
                            </span>
                        </button>
                    </div>
                    <div class="card-inner py-2">
                        @if ($cloudConnections->isEmpty())
                            <div class="text-muted small py-2">Belum ada koneksi cloud backup dikonfigurasi.</div>
                        @else
                            <div class="d-flex flex-wrap gap-2 py-1">
                                @foreach ($cloudConnections as $conn)
                                    <div class="border rounded-3 px-3 py-2 d-flex align-items-center gap-2" wire:key="cloud-conn-{{ $conn->id }}">
                                        <em class="icon ni ni-cloud text-primary"></em>
                                        <div>
                                            <div class="fw-bold text-dark fs-12px">
                                                {{ $conn->name }}
                                                @if ($conn->is_default)
                                                    <span class="badge bg-primary-dim text-primary ms-1">Default</span>
                                                @endif
                                            </div>
                                            <div class="text-muted fs-11px font-monospace">{{ strtoupper($conn->driver) }} · {{ $conn->root_folder ?? 'backups' }}</div>
                                        </div>
                                        <button type="button"
                                            wire:click="openCloudConnectionModal({{ $conn->id }})"
                                            class="btn btn-xs btn-icon btn-trigger text-secondary ms-1"
                                            title="Ubah Koneksi (Sudo Mode)">
                                            <em class="icon ni ni-edit"></em>
                                        </button>
                                    </div>
                                @endforeach
                            </div>
                        @endif
                    </div>
                </x-custom.table.card>
            @endif

            <!-- Main Backup Table Card -->
            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmerRows="6" :shimmerCols="7" loadingTarget="gotoPage, previousPage, nextPage, perPage, order, textSearch, filter_type, filter_status, triggerManualBackup, verifyChecksum, deleteBackup, uploadToCloud, bulkButton">
                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari filename, tipe, strategi, atau SHA-256..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$order"
                    >
                        <x-slot:left>
                            <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('selectBulkActionBackup')">
                                <div class="bulk-select-wrap" style="min-width: 220px;" wire:ignore>
                                    <select id="selectBulkActionBackup" class="form-select js-select2"
                                        data-search="off" data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                        data-csp-selectbox-id="selectBulkActionBackup" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                        <option value="">Pilih Aksi Massal...</option>
                                        <option value="delete">Hapus Backup Terpilih</option>
                                    </select>
                                </div>

                                <button type="button" class="btn btn-sm btn-primary rounded-3 d-inline-flex align-items-center gap-1"
                                    @click.prevent="$confirmBulkAction($wire, 'Yakin ingin menghapus arsip backup yang dipilih?')"
                                    wire:loading.attr="disabled"
                                    wire:target="bulkButton"
                                    :disabled="!bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }}"
                                    :class="{ 'disabled': !bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }} }">
                                    <span wire:loading.remove wire:target="bulkButton">Terapkan</span>
                                    <span wire:loading wire:target="bulkButton" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                    </span>
                                </button>
                            </div>
                        </x-slot:left>
                    </x-custom.table.toolbar>

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Arsip Backup" icon="ni-filter-fill" />
                    </div>

                    <!-- Cross-Page Selection Alert Banner (Gmail Model) -->
                    <x-custom.table.selection-banner
                        :selected="$selected"
                        :select-all-matching="$selectAllMatching"
                        :excluded-ids="$excludedIds"
                        :total="$data->total()"
                        label="rekaman backup"
                    />

                    <!-- Table -->
                    <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                        <table class="table table-hover align-middle mb-0" style="min-width: 860px;">
                            <thead class="user-table-head">
                                <tr>
                                    <th width="40" class="text-center">
                                        <input type="checkbox" wire:model.live="selectAll" class="form-check-input" id="checkAllBackup">
                                    </th>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <em class="icon ni ni-download-cloud text-primary"></em>
                                            <span>Arsip &amp; SHA-256</span>
                                            <x-custom.tooltip-hint text="Nama arsip terenkripsi AES-256 beserta kode sidik jari SHA-256 untuk memastikan berkas cadangan utuh dan tidak rusak." />
                                        </span>
                                    </th>
                                    <th width="140" class="text-center">Status</th>
                                    <th width="120" class="text-end">Ukuran</th>
                                    <th width="100" class="text-center">Durasi</th>
                                    <th width="160">Diinisiasi Oleh</th>
                                    <th width="150">Waktu</th>
                                    <th width="110" class="text-center pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($data as $item)
                                    @php
                                        $isSelected = in_array((string) $item->id, array_map('strval', (array) $selected), true);
                                    @endphp
                                    <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }}" wire:key="backup-{{ $item->id }}">
                                        <td class="text-center">
                                            <input type="checkbox" wire:model.live="selected" value="{{ $item->id }}" class="form-check-input">
                                        </td>
                                        <td>
                                            <div class="d-flex align-items-center gap-2">
                                                <div class="user-avatar user-avatar-xs bg-primary-dim text-primary rounded-2 flex-shrink-0">
                                                    <em class="icon ni ni-hard-drive"></em>
                                                </div>
                                                <div>
                                                    <div class="fw-bold text-dark fs-13px">
                                                        #{{ $item->id }} · {{ $item->filename }}
                                                        @if ($item->is_encrypted)
                                                            <span class="badge bg-success-dim text-success ms-1 fs-10px">AES-256</span>
                                                        @endif
                                                    </div>
                                                    <div class="text-soft fs-11px font-monospace">
                                                        {{ ucfirst($item->type) }} · {{ ucfirst($item->strategy) }}
                                                        @if ($item->sha256_checksum)
                                                            · SHA256: {{ \Illuminate\Support\Str::limit($item->sha256_checksum, 16, '…') }}
                                                        @endif
                                                    </div>
                                                </div>
                                            </div>
                                        </td>
                                        <td class="text-center">
                                            @if ($item->status === 'completed')
                                                <x-custom.badge.live-status status="success" theme="light" label="Completed" />
                                            @elseif ($item->status === 'failed')
                                                <x-custom.badge.live-status status="danger" theme="light" label="Failed" />
                                            @elseif ($item->status === 'running')
                                                <x-custom.badge.live-status status="warning" theme="light" label="Running" />
                                            @else
                                                <x-custom.badge.live-status status="secondary" theme="light" label="Pending" :pulse="false" />
                                            @endif
                                        </td>
                                        <td class="text-end fw-bold fs-13px text-dark font-monospace">
                                            {{ $item->size_human ?? '-' }}
                                        </td>
                                        <td class="text-center fs-12px font-monospace text-soft">
                                            {{ $item->duration_seconds ? $item->duration_seconds . 's' : '-' }}
                                        </td>
                                        <td class="fs-12px">
                                            <div class="d-flex align-items-center gap-1.5">
                                                <em class="icon ni ni-user text-muted"></em>
                                                <span class="text-dark fw-medium">{{ $item->creator ? $item->creator->name : 'System / Cron' }}</span>
                                            </div>
                                        </td>
                                        <td class="fs-12px text-soft">
                                            {{ $item->created_at?->format('d M Y, H:i') ?? '-' }}
                                        </td>
                                        <td class="text-center pe-4">
                                            @can('system.backup.manage')
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    @if ($item->status === 'completed')
                                                        <button type="button"
                                                            wire:click.prevent="downloadBackup({{ $item->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="downloadBackup({{ $item->id }})"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Unduh berkas cadangan ke komputer Anda"
                                                            title="Unduh Arsip"
                                                            aria-label="Unduh Arsip"
                                                            class="btn btn-xs btn-icon btn-outline-info rounded-circle">
                                                            <span wire:loading.remove wire:target="downloadBackup({{ $item->id }})"><em class="icon ni ni-download"></em></span>
                                                            <span wire:loading wire:target="downloadBackup({{ $item->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                        </button>
                                                    @endif
                                                    <div class="dropdown d-inline-block">
                                                        <button type="button" class="btn btn-xs btn-icon btn-trigger rounded-circle" data-bs-toggle="dropdown" aria-label="Menu aksi cadangan">
                                                            <em class="icon ni ni-more-v"></em>
                                                        </button>
                                                        <div class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                                            <ul class="link-list-opt no-bdr">
                                                                @if ($item->status === 'completed')
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="verifyChecksum({{ $item->id }})">
                                                                            <em class="icon ni ni-shield-check text-success"></em><span>Verifikasi SHA-256</span>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="downloadBackup({{ $item->id }})">
                                                                            <em class="icon ni ni-download text-info"></em><span>Unduh Arsip</span>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="uploadToCloud({{ $item->id }})">
                                                                            <em class="icon ni ni-cloud-up text-primary"></em><span>Upload ke Cloud</span>
                                                                        </a>
                                                                    </li>
                                                                    <li>
                                                                        <a href="#" wire:click.prevent="showCliRestoreInfo({{ $item->id }})">
                                                                            <em class="icon ni ni-terminal text-warning"></em><span>Instruksi Restore CLI</span>
                                                                        </a>
                                                                    </li>
                                                                    <li class="divider"></li>
                                                                @endif
                                                                <li>
                                                                    <a href="#" wire:click.prevent="deleteBackup({{ $item->id }})" class="text-danger">
                                                                        <em class="icon ni ni-trash text-danger"></em><span>Hapus Arsip</span>
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            @endcan
                                        </td>
                                    </tr>
                                @empty
                                    <x-custom.table.empty-state
                                        colspan="8"
                                        icon="ni-download-cloud"
                                        title="Belum Ada Riwayat Backup"
                                        description="Gunakan tombol Trigger Manual Backup di atas untuk membuat cadangan Spatie Laravel Backup pertama Anda."
                                    />
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <!-- Canonical Custom Table Pagination -->
                    <x-custom.table.pagination :paginator="$data" />
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <!-- Modal Upload ke Cloud Storage -->
    @if ($showUploadModal && $selectedBackupForUpload)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55); z-index: 1055;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-3">
                        <h5 class="modal-title fs-15px fw-bold text-white d-flex align-items-center gap-2">
                            <em class="icon ni ni-cloud-up"></em> Unggah Backup ke Cloud Storage
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="$set('showUploadModal', false)"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="text-muted fs-13px mb-3">
                            Pilih koneksi Cloud Storage tujuan untuk arsip <strong>#{{ $selectedBackupForUpload->id }}</strong> (<code>{{ $selectedBackupForUpload->filename }}</code>).
                        </p>

                        @if ($cloudConnections->where('is_active', true)->isEmpty())
                            <div class="alert alert-warning text-center mb-0">
                                Belum ada koneksi Cloud Storage aktif. Tambahkan koneksi terlebih dahulu.
                            </div>
                        @else
                            <div class="list-group mb-3">
                                @foreach ($cloudConnections->where('is_active', true) as $conn)
                                    <label class="list-group-item d-flex align-items-center gap-3 cursor-pointer">
                                        <input class="form-check-input flex-shrink-0" type="checkbox"
                                            value="{{ $conn->id }}" wire:model="selectedConnectionIds">
                                        <div>
                                            <strong class="d-block text-dark">{{ $conn->name }}</strong>
                                            <span class="text-muted small">Driver: {{ strtoupper($conn->driver) }} · Folder: {{ $conn->root_folder ?? 'backups' }}</span>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                        @endif

                        @error('selectedConnectionIds')
                            <span class="text-danger small">{{ $message }}</span>
                        @enderror
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" wire:click="$set('showUploadModal', false)">Batal</button>
                        <button type="button"
                            wire:click="executeManualUpload"
                            wire:loading.attr="disabled"
                            wire:target="executeManualUpload"
                            class="btn btn-sm btn-primary rounded-pill px-3 d-inline-flex align-items-center gap-1"
                            {{ $cloudConnections->where('is_active', true)->isEmpty() ? 'disabled' : '' }}>
                            <span wire:loading.remove wire:target="executeManualUpload">Mulai Unggah</span>
                            <span wire:loading wire:target="executeManualUpload" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengantrekan...
                            </span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Create/Edit Cloud Connection (Sudo Mode Enforced per NFR-SEC-009) -->
    @if ($showCloudConnectionModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-primary text-white py-3">
                        <h5 class="modal-title fs-15px fw-bold text-white d-flex align-items-center gap-2">
                            <em class="icon ni ni-cloud"></em> {{ $editingConnectionId ? 'Ubah Koneksi Cloud Backup' : 'Tambah Koneksi Cloud Backup' }}
                        </h5>
                        <button type="button" class="btn-close btn-close-white" wire:click="$set('showCloudConnectionModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="saveCloudConnection">
                        <div class="modal-body p-4">
                            <div class="row g-3">
                                <div class="col-12">
                                    <label class="form-label small fw-semibold">Nama Koneksi</label>
                                    <input type="text" wire:model="connName" class="form-control @error('connName') is-invalid @enderror" placeholder="Contoh: S3 Disaster Recovery">
                                    @error('connName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Driver</label>
                                    <x-custom.forms.select2
                                        model="connDriver"
                                        label="Driver"
                                        placeholder="Pilih Driver..."
                                        :required="true"
                                        :allow-clear="false"
                                        :is-live="true"
                                        :data="[
                                            ['value' => 'local', 'label' => 'Local Private'],
                                            ['value' => 's3', 'label' => 'S3 Compatible (AWS / MinIO / R2)'],
                                            ['value' => 'gdrive', 'label' => 'Google Drive'],
                                        ]" />
                                    @error('connDriver') <div class="invalid-feedback d-block">{{ $message }}</div> @enderror
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label small fw-semibold">Root Folder</label>
                                    <input type="text" wire:model="connRootFolder" class="form-control" placeholder="backups">
                                </div>

                                @if ($connDriver === 's3')
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold d-inline-flex align-items-center gap-1">
                                            <span>Bucket</span>
                                            <x-custom.tooltip-hint text="Nama wadah utama (S3 Bucket) pada layanan penyimpanan awan Anda untuk menampung berkas cadangan." />
                                        </label>
                                        <input type="text" wire:model="connBucket" class="form-control" placeholder="my-backups">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Region</label>
                                        <input type="text" wire:model="connRegion" class="form-control" placeholder="ap-southeast-1">
                                    </div>
                                    <div class="col-12">
                                        <label class="form-label small fw-semibold">Endpoint (Opsional)</label>
                                        <input type="text" wire:model="connEndpoint" class="form-control" placeholder="https://s3.example.com">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Access Key (Write-Only)</label>
                                        <input type="password" wire:model="connKey" class="form-control" placeholder="Kosongkan jika tidak diubah" autocomplete="off">
                                    </div>
                                    <div class="col-md-6">
                                        <label class="form-label small fw-semibold">Secret Key (Write-Only)</label>
                                        <input type="password" wire:model="connSecret" class="form-control" placeholder="Kosongkan jika tidak diubah" autocomplete="off">
                                    </div>
                                @endif

                                <div class="col-12 d-flex gap-4">
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" wire:model="connIsDefault" id="connIsDefaultCheck">
                                        <label class="form-check-label small" for="connIsDefaultCheck">Jadikan Default</label>
                                    </div>
                                    <div class="form-check">
                                        <input class="form-check-input" type="checkbox" wire:model="connIsActive" id="connIsActiveCheck">
                                        <label class="form-check-label small" for="connIsActiveCheck">Aktif</label>
                                    </div>
                                </div>

                                @if (! $isSudoActive)
                                    <div class="col-12">
                                        <div class="alert alert-warning border rounded-3 mb-0 p-3">
                                            <label class="form-label small fw-bold text-dark mb-1">
                                                <em class="icon ni ni-lock-alt me-1"></em>Konfirmasi Sudo Mode (10 Menit)
                                            </label>
                                            <input type="password" wire:model="sudoPassword"
                                                class="form-control form-control-sm @error('sudoPassword') is-invalid @enderror"
                                                placeholder="Masukkan kata sandi akun Anda..." autocomplete="current-password">
                                            @error('sudoPassword')
                                                <div class="invalid-feedback d-block">{{ $message }}</div>
                                            @enderror
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" wire:click="$set('showCloudConnectionModal', false)">Batal</button>
                            <button type="submit"
                                wire:loading.attr="disabled"
                                wire:target="saveCloudConnection"
                                class="btn btn-sm btn-primary rounded-pill px-3 d-inline-flex align-items-center gap-1">
                                <span wire:loading.remove wire:target="saveCloudConnection">Simpan Koneksi</span>
                                <span wire:loading wire:target="saveCloudConnection" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menyimpan...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif

    <!-- Modal Instruksi CLI Restore (DEC-11) -->
    @if ($showCliRestoreModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-warning text-dark py-3">
                        <h5 class="modal-title fs-15px fw-bold d-flex align-items-center gap-2">
                            <em class="icon ni ni-terminal"></em> Panduan Restore CLI-Only (DEC-11)
                        </h5>
                        <button type="button" class="btn-close" wire:click="$set('showCliRestoreModal', false)"></button>
                    </div>
                    <div class="modal-body p-4">
                        <p class="text-muted fs-13px mb-2">
                            Pemulihan database hanya dapat dijalankan melalui CLI server agar terisolasi dari timeout HTTP dan terverifikasi checksum SHA-256:
                        </p>
                        <pre class="p-3 rounded-3 border font-monospace fs-12px mb-2">php artisan platform:backup-restore {{ $cliRestoreBackupId ?: '<backup_id>' }} --dry-run
php artisan platform:backup-restore {{ $cliRestoreBackupId ?: '<backup_id>' }}</pre>
                        <p class="text-muted small mb-0">
                            Tambahkan opsi <code>--force</code> untuk melewati konfirmasi interaktif saat otomasi.
                        </p>
                    </div>
                    <div class="modal-footer py-2">
                        <button type="button" class="btn btn-sm btn-primary rounded-pill px-3" wire:click="$set('showCliRestoreModal', false)">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <x-custom.job-progress-overlay />
</div>
