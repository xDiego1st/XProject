<div class="container-fluid storage-center" wire:init="loadDataInit" @if($readyToLoad) wire:poll.visible.60s @endif>
    <x-custom.job-progress-overlay />
    

    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- Executive Header -->
            <x-custom.table.executive-header
                theme="cyan"
                title="Storage Center Enterprise"
                badge="Kaiser v2.5"
                icon="ni-server"
                more-label="Menu Pemeliharaan Disk"
                tooltip="Pusat diagnostik ruang penyimpanan server, pendeteksi berkas tak bertuan (Orphaned), dan ruang aman karantina berkas sebelum dihapus permanen."
                description="Pusat Komando Diagnostik Kapasitas, Rekonsiliasi Berkas Hantu & Otomasi Brankas Karantina Server.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        variant="primary"
                        icon="ni-scan"
                        label="Mulai Pindai Berkas Hantu"
                        loading-label="Memindai..."
                        tooltip="Periksa folder penyimpanan server untuk menemukan berkas yang tidak lagi dipakai oleh data manapun di database"
                        wire-click="runScan" />
                </x-slot:actions>

                <x-slot:moreActions>
                    <li class="exec-more-section">Pemeliharaan Disk</li>
                    <x-custom.table.header-more-item
                        icon="ni-archive"
                        icon-class="text-info"
                        label="Rotasi & Kompres Log (.gz)"
                        loading-label="Mengompres..."
                        wire-click="rotateLog" />
                    <x-custom.table.header-more-item
                        icon="ni-folder-remove"
                        icon-class="text-warning"
                        label="Bersihkan Temp Livewire"
                        loading-label="Membersihkan..."
                        wire-click="cleanTempFiles" />
                    <x-custom.table.header-more-item
                        icon="ni-clock"
                        icon-class="text-purple"
                        label="Purge Karantina Kedaluwarsa"
                        loading-label="Membersihkan..."
                        wire-click="purgeAllExpired" />
                    <li><hr class="dropdown-divider my-1"></li>
                    <x-custom.table.header-more-item
                        icon="ni-trash-empty"
                        :danger="true"
                        label="Kosongkan Semua Log Aktif"
                        loading-label="Mengosongkan..."
                        wire-click="clearAllLogs" />
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
                <x-custom.shimmer.table :rows="6" :cols="6" />
            @else
            <!-- Top Executive Stats Cards -->
            <div class="row g-3 mb-4">
                <!-- Stat 1: Total Disk Capacity -->
                <div class="col-xl-3 col-sm-6">
                    <div class="storage-stat-card {{ $disk['status'] == 'Critical' ? 'danger' : ($disk['status'] == 'Warning' ? 'warning' : 'primary') }} p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-12px text-uppercase fw-bold">Kapasitas Disk Server</span>
                            <span class="badge bg-{{ $disk['status'] == 'Critical' ? 'danger' : ($disk['status'] == 'Warning' ? 'warning' : 'primary') }}-dim">
                                {{ $disk['percentage'] }}% Terpakai
                            </span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h4 class="mb-0 fw-bolder">{{ app(App\Services\System\StorageService::class)->formatBytes($disk['used']) }}</h4>
                            <span class="text-muted fs-12px">/ {{ app(App\Services\System\StorageService::class)->formatBytes($disk['total']) }}</span>
                        </div>
                        <div class="progress progress-sm storage-progress-track mb-2">
                            <div class="progress-bar bg-{{ $disk['status'] == 'Critical' ? 'danger' : ($disk['status'] == 'Warning' ? 'warning' : 'primary') }}" 
                                 style="width: {{ $disk['percentage'] }}%"></div>
                        </div>
                        <div class="text-soft fs-11px">Sisa Bebas: <strong>{{ app(App\Services\System\StorageService::class)->formatBytes($disk['free']) }}</strong></div>
                    </div>
                </div>

                <!-- Stat 2: Recoverable Space (Berkas Hantu & Aset Template) -->
                <div class="col-xl-3 col-sm-6">
                    <div class="storage-stat-card warning p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-12px text-uppercase fw-bold d-inline-flex align-items-center gap-1">
                                <span>Dapat Dikosongkan Aman</span>
                                <x-custom.tooltip-hint text="Perkiraan ruang penyimpanan yang dapat dihemat dengan memindahkan berkas tak bertuan (Orphaned) dan gambar demo bawaan tema ke karantina." />
                            </span>
                            <span class="badge bg-warning-dim text-warning">{{ number_format($counts['orphaned'] + ($counts['unused'] ?? 0)) }} Berkas</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-2">
                            <h4 class="mb-0 fw-bolder text-warning">{{ app(App\Services\System\StorageService::class)->formatBytes(($counts['unused_bytes'] ?? 0) + ($health['orphaned_bytes'] ?? 0)) }}</h4>
                            <span class="badge bg-purple-dim text-purple fs-11px">Aset & Orphaned</span>
                        </div>
                        <div class="text-soft fs-12px mt-2">
                            <em class="icon ni ni-shield-check text-success"></em> Dapat dibersihkan/karantina tanpa merusak web.
                        </div>
                    </div>
                </div>

                <!-- Stat 3: Storage Health Score -->
                <div class="col-xl-3 col-sm-6">
                    <div class="storage-stat-card {{ $health['grade_color'] }} p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-12px text-uppercase fw-bold">Skor Kesehatan Storage</span>
                            <span class="badge bg-{{ $health['grade_color'] }} text-white fw-bold fs-12px">Nilai {{ $health['grade'] }}</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-1">
                            <h4 class="mb-0 fw-bolder text-{{ $health['grade_color'] }}">{{ $health['score'] }} / 100</h4>
                            <span class="text-muted fs-12px">Indeks Kinerja</span>
                        </div>
                        <div class="text-soft fs-12px mt-2 text-truncate" title="{{ $health['grade_label'] }}">
                            <em class="icon ni ni-activity text-{{ $health['grade_color'] }}"></em> {{ $health['grade_label'] }}
                        </div>
                    </div>
                </div>

                <!-- Stat 4: Predictive Exhaustion -->
                <div class="col-xl-3 col-sm-6">
                    <div class="storage-stat-card purple p-3 h-100">
                        <div class="d-flex align-items-center justify-content-between mb-2">
                            <span class="text-muted fs-12px text-uppercase fw-bold">Prediksi Disk Penuh</span>
                            <span class="badge bg-purple-dim text-purple fs-11px">Forecasting</span>
                        </div>
                        <div class="d-flex align-items-baseline gap-2 mb-1">
                            <h4 class="mb-0 fw-bolder text-purple">{{ $health['days_remaining'] > 365 ? '> 1 Tahun' : $health['days_remaining'] . ' Hari' }}</h4>
                            <span class="text-muted fs-12px">Sisa Waktu</span>
                        </div>
                        <div class="text-soft fs-12px mt-2">
                            <em class="icon ni ni-calender-date text-purple"></em> Estimasi: <strong>{{ $health['exhaustion_date'] }}</strong>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Navigation Tabs -->
            <x-custom.tabs.scrollable-nav id="storageCenterTabs" card-class="mb-4">
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'overview'"
                    icon="ni-dashboard"
                    title="Overview & Diagnostik"
                    theme="cyan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Ringkasan meteran kapasitas disk, sebaran folder, dan saran pemeliharaan otomatis"
                    wire:click="switchTab('overview')"
                    wireTarget="switchTab('overview')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'orphaned'"
                    icon="ni-folder-remove"
                    icon-color="text-warning"
                    title="Berkas Hantu (Orphaned)"
                    :count="($counts['orphaned'] ?? 0) > 0 ? $counts['orphaned'] : null"
                    theme="amber"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Berkas fisik di server yang sudah tidak dipakai oleh data manapun di database"
                    wire:click="switchTab('orphaned')"
                    wireTarget="switchTab('orphaned')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'unused_assets'"
                    icon="ni-img"
                    icon-color="text-purple"
                    title="Aset Template"
                    :count="($counts['unused'] ?? 0) > 0 ? $counts['unused'] : null"
                    theme="purple"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Gambar contoh atau ilustrasi bawaan tema yang tidak dipanggil di halaman aplikasi"
                    wire:click="switchTab('unused_assets')"
                    wireTarget="switchTab('unused_assets')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'broken'"
                    icon="ni-unlink"
                    icon-color="text-danger"
                    title="Tautan Rusak (Broken Links)"
                    :count="($counts['broken'] ?? 0) > 0 ? $counts['broken'] : null"
                    theme="rose"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Catatan database yang menunjuk ke berkas yang hilang atau terhapus dari disk server"
                    wire:click="switchTab('broken')"
                    wireTarget="switchTab('broken')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'duplicates'"
                    icon="ni-copy"
                    icon-color="text-info"
                    title="Berkas Duplikat"
                    theme="cyan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Berkas kembar dengan isi persis sama (sidik jari SHA-256 identik) yang memboroskan ruang"
                    wire:click="switchTab('duplicates')"
                    wireTarget="switchTab('duplicates')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'quarantine'"
                    icon="ni-shield-check"
                    icon-color="text-success"
                    title="Brankas Karantina"
                    :count="($counts['quarantine'] ?? 0) > 0 ? $counts['quarantine'] : null"
                    theme="emerald"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Ruang isolasi aman sementara sebelum berkas dihapus permanen (dapat dipulihkan 1-klik)"
                    wire:click="switchTab('quarantine')"
                    wireTarget="switchTab('quarantine')" />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'large_logs'"
                    icon="ni-file-text"
                    icon-color="text-primary"
                    title="Berkas Raksasa & Log"
                    theme="indigo"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Pemantauan berkas berukuran di atas 10 MB serta pengelolaan file catatan sistem (.log)"
                    wire:click="switchTab('large_logs')"
                    wireTarget="switchTab('large_logs')" />
            </x-custom.tabs.scrollable-nav>

            <!-- TAB 1: OVERVIEW & DIAGNOSTIK -->
            @if($activeTab === 'overview')
                <div class="row g-gs">
                    <!-- Left: ApexCharts Radial Bar Gauge -->
                    <div class="col-lg-5">
                        <div class="card card-bordered h-100 shadow-sm">
                            <div class="card-inner">
                                <div class="card-title-group mb-3">
                                    <div class="card-title">
                                        <h6 class="title">Meteran Utilisasi Kapasitas</h6>
                                        <p class="text-soft fs-12px mb-0">Persentase ruang disk server terpakai vs ruang bebas</p>
                                    </div>
                                    <div class="card-tools">
                                        <span class="badge bg-{{ $disk['status'] == 'Critical' ? 'danger' : ($disk['status'] == 'Warning' ? 'warning' : 'success') }}">
                                            Status: {{ $disk['status'] }}
                                        </span>
                                    </div>
                                </div>

                                <!-- Self-healing Alpine Radial Gauge -->
                                <div class="gauge-wrapper"
                                     x-data
                                     x-init="$delayInitStorageRadialGauge($refs.radialChartContainer, {{ (float) $disk['percentage'] }}, '{{ $disk['status'] }}')">
                                    <div wire:ignore x-ref="radialChartContainer" style="width: 100%; min-height: 250px;"></div>
                                </div>

                                <div class="px-3 pt-2">
                                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                        <div class="d-flex align-items-center">
                                            <span class="storage-legend-bullet" style="background: {{ $disk['status'] == 'Critical' ? '#ef4444' : ($disk['status'] == 'Warning' ? '#f59e0b' : '#0971fe') }};"></span>
                                            <span class="fs-13px text-dark fw-500">Ruang Terpakai (Used)</span>
                                        </div>
                                        <span class="fw-bold fs-13px text-dark">{{ app(App\Services\System\StorageService::class)->formatBytes($disk['used']) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-2 border-bottom">
                                        <div class="d-flex align-items-center">
                                            <span class="storage-legend-bullet" style="background: #e2e8f0;"></span>
                                            <span class="fs-13px text-dark fw-500">Ruang Bebas (Free)</span>
                                        </div>
                                        <span class="fw-bold fs-13px text-success">{{ app(App\Services\System\StorageService::class)->formatBytes($disk['free']) }}</span>
                                    </div>
                                    <div class="d-flex justify-content-between align-items-center py-2">
                                        <div class="d-flex align-items-center">
                                            <span class="storage-legend-bullet" style="background: #1e293b;"></span>
                                            <span class="fs-13px text-dark fw-bold">Total Kapasitas Partisi</span>
                                        </div>
                                        <span class="fw-bolder fs-14px text-dark">{{ app(App\Services\System\StorageService::class)->formatBytes($disk['total']) }}</span>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Right: Directory Breakdown & Recommendations -->
                    <div class="col-lg-7">
                        <div class="card card-bordered h-100 shadow-sm">
                            <div class="card-inner">
                                <div class="card-title-group mb-3">
                                    <div class="card-title">
                                        <h6 class="title">Rincian Direktori Penyimpanan</h6>
                                        <p class="text-soft fs-12px mb-0">Distribusi alokasi byte berdasarkan area aplikasi</p>
                                    </div>
                                    <div class="card-tools">
                                        <button type="button" wire:click="runScan" class="btn btn-sm btn-outline-primary">
                                            <em class="icon ni ni-reload"></em> Pindai Ulang
                                        </button>
                                    </div>
                                </div>

                                <div class="row g-2 mb-4">
                                    <div class="col-sm-4">
                                        <div class="p-3 storage-surface-panel rounded text-center border">
                                            <em class="icon ni ni-globe fs-2 text-primary mb-1"></em>
                                            <div class="fs-12px text-muted">Public Storage</div>
                                            <div class="fw-bold fs-15px text-dark">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['public']) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="p-3 storage-surface-panel rounded text-center border">
                                            <em class="icon ni ni-shield-check fs-2 text-purple mb-1"></em>
                                            <div class="fs-12px text-muted">Karantina Vault</div>
                                            <div class="fw-bold fs-15px text-purple">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['quarantine']) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="p-3 storage-surface-panel rounded text-center border">
                                            <em class="icon ni ni-folder-remove fs-2 text-warning mb-1"></em>
                                            <div class="fs-12px text-muted">Livewire Temp</div>
                                            <div class="fw-bold fs-15px text-warning">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['temp']) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="p-3 storage-surface-panel rounded text-center border">
                                            <em class="icon ni ni-file-text fs-2 text-danger mb-1"></em>
                                            <div class="fs-12px text-muted">Log Sistem</div>
                                            <div class="fw-bold fs-15px text-danger">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['logs']) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="p-3 storage-surface-panel rounded text-center border">
                                            <em class="icon ni ni-hard-drive fs-2 text-info mb-1"></em>
                                            <div class="fs-12px text-muted">Backups Archive</div>
                                            <div class="fw-bold fs-15px text-info">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['backups']) }}</div>
                                        </div>
                                    </div>
                                    <div class="col-sm-4">
                                        <div class="p-3 storage-surface-panel rounded text-center border">
                                            <em class="icon ni ni-server fs-2 text-secondary mb-1"></em>
                                            <div class="fs-12px text-muted">App Root & Vendor</div>
                                            <div class="fw-bold fs-15px text-secondary">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['root']) }}</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- System Recommendations -->
                                <h6 class="title fs-13px text-uppercase text-muted mb-2">Rekomendasi Cerdas Sistem</h6>
                                @if(!empty($health['recommendations']))
                                    <div class="list-group list-group-flush border rounded">
                                        @foreach($health['recommendations'] as $rec)
                                            <div class="list-group-item d-flex align-items-center gap-2 py-2 px-3">
                                                <em class="icon ni ni-alert-circle text-warning fs-16px"></em>
                                                <span class="fs-13px text-dark">{{ $rec }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="alert alert-success d-flex align-items-center gap-2 py-2 mb-0">
                                        <em class="icon ni ni-check-circle fs-18px"></em>
                                        <span class="fs-13px">Semua parameter penyimpanan berada dalam kondisi prima. Tidak ada tindakan darurat yang diperlukan.</span>
                                    </div>
                                @endif

                                @if($latestScan)
                                    <div class="mt-3 p-2 storage-surface-panel border rounded fs-12px text-muted d-flex justify-content-between align-items-center">
                                        <div>
                                            <em class="icon ni ni-clock me-1"></em> Terakhir dipindai: <strong>{{ $latestScan->created_at->format('d M Y H:i:s') }}</strong>
                                        </div>
                                        <div>
                                            Durasi: <strong>{{ $latestScan->duration_seconds }} detik</strong> ({{ $latestScan->total_files_scanned }} file dipindai)
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

            <!-- TAB 2: BERKAS HANTU (ORPHANED FILES) -->
            @if($activeTab === 'orphaned')
                <div class="card user-mgmt-card shadow-sm border-0 position-relative mb-4" x-data="{ showFilters: false, showSearch: false }">
                    <!-- Micro Loading Progress -->
                    <div wire:loading.delay.shortest wire:target="switchTab, applyBulkAction, runScan, searchOrphaned, filterExtension, filterSizeRange, perPage, gotoPage, previousPage, nextPage" class="table-micro-progress"></div>

                    <div class="card-inner-group">
                        <!-- Top Header & Action Row -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stat-icon-wrap bg-grad-warning shadow-sm" style="width: 44px; height: 44px; border-radius: 12px;">
                                            <em class="icon ni ni-folder-remove fs-20px text-white"></em>
                                        </div>
                                        <div>
                                            <h5 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1.5">
                                                <span>Berkas Hantu (Orphaned Files)</span>
                                                <x-custom.tooltip-hint text="Berkas sisa unggahan lama yang masih tersimpan di disk server padahal data induknya di database sudah dihapus. Aman dipindahkan dulu ke Brankas Karantina." />
                                            </h5>
                                            <p class="text-soft fs-12px mb-0">Berkas fisik di folder server yang tidak lagi terikat pada record database manapun.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-tools d-flex align-items-center gap-2">
                                    <button type="button" wire:click="runScan" wire:loading.attr="disabled" wire:target="runScan" class="btn btn-sm btn-primary shadow-sm rounded-pill px-3">
                                        <span wire:loading.remove wire:target="runScan"><em class="icon ni ni-scan me-1"></em></span>
                                        <span wire:loading wire:target="runScan" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                        </span>
                                        <span>Pindai Berkas Hantu</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Orphaned File Extension Breakdown Chart -->
                        @if($counts['orphaned'] > 0 && !empty($orphanedExtensions) && $orphanedExtensions->isNotEmpty())
                            <div class="card-inner py-3 border-bottom storage-surface-sub"
                                 x-data
                                 x-init="$delayInitOrphanedBarChart($refs.orphanedBarChart, {{ json_encode($orphanedExtensions->pluck('file_extension')->map(fn($e) => strtoupper($e ?: 'LAINNYA'))->toArray()) }}, {{ json_encode($orphanedExtensions->pluck('total_count')->toArray()) }})">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fs-12px fw-bold text-uppercase text-muted">Komposisi Ekstensi Berkas Hantu</span>
                                    <span class="badge bg-warning-dim text-warning rounded-pill px-2 py-1 fs-11px fw-bold">{{ $counts['orphaned'] }} Berkas Terdeteksi</span>
                                </div>
                                <div wire:ignore x-ref="orphanedBarChart" style="min-height: 150px; width: 100%;"></div>
                            </div>
                        @endif

                        <!-- Toolbar: Bulk Actions, Search, Filter Toggle & Settings -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <!-- Left: Bulk Action Selector -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('orphanedBulkActionSelect')">
                                        <div class="bulk-select-wrap" style="min-width: 240px;" wire:ignore>
                                            <select id="orphanedBulkActionSelect" class="form-select js-select2"
                                                data-search="on" data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                                data-csp-selectbox-id="orphanedBulkActionSelect" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                <option value="">Pilih Aksi Massal...</option>
                                                <option value="quarantine">📦 Pindahkan ke Karantina</option>
                                                <option value="whitelist">🛡️ Masukkan ke Whitelist</option>
                                                <option value="delete_permanent">🗑️ Hapus Permanen Seketika</option>
                                            </select>
                                        </div>

                                        <button type="button" class="btn btn-sm btn-primary rounded-3"
                                            wire:click.prevent="applyBulkAction" wire:loading.attr="disabled"
                                            wire:target="applyBulkAction"
                                            :disabled="!bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }}"
                                            :class="{ 'disabled': !bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }} }">
                                            <span wire:loading.remove wire:target="applyBulkAction">Terapkan</span>
                                            <span wire:loading wire:target="applyBulkAction" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Right: Search Toggle, Filter Toggle & Settings -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-1">
                                        <!-- Search Toggle -->
                                        <button type="button"
                                            class="btn btn-icon btn-trigger {{ !empty($searchOrphaned) ? 'text-primary' : 'text-secondary' }}"
                                            @click.prevent="toggleSearchAndFocus($data, $refs.orphanedSearchInput)"
                                            title="Pencarian Cepat Berkas">
                                            <em class="icon ni ni-search fs-16px"></em>
                                        </button>

                                        <!-- Filter Panel Toggle -->
                                        <button type="button" @click.prevent="showFilters = !showFilters"
                                            class="btn btn-icon btn-trigger {{ (!empty($filterExtension) || !empty($filterSizeRange)) ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                            title="Filter Ekstensi & Ukuran">
                                            <em class="icon ni ni-filter fs-16px"></em>
                                        </button>

                                        <!-- Rows Per Page Dropdown -->
                                        <div class="dropdown">
                                            <a href="#" class="btn btn-icon btn-trigger text-secondary" data-bs-toggle="dropdown" title="Pengaturan Tampilan">
                                                <em class="icon ni ni-setting fs-16px"></em>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                                <ul class="link-check border-bottom pb-1 mb-1">
                                                    <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan Baris</span></li>
                                                    @foreach ([10, 15, 25, 50, 100] as $s)
                                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                            <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }} Baris</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Expandable Full-Width Search Input -->
                            <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                                <div class="form-control-wrap position-relative w-100">
                                    <div class="form-icon form-icon-left text-primary ps-2">
                                        <em class="icon ni ni-search fs-18px"></em>
                                    </div>
                                    <input type="text" x-ref="orphanedSearchInput"
                                        wire:model.live.debounce.350ms="searchOrphaned"
                                        class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm storage-surface-input w-100"
                                        placeholder="Ketik nama berkas atau path relatif untuk mencari..."
                                        @keydown.escape="clearSearchAndClose($data, $wire, 'searchOrphaned')">
                                    <button type="button"
                                        @click.prevent="clearSearchAndClose($data, $wire, 'searchOrphaned')"
                                        class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                                        style="width: 28px; height: 28px; z-index: 5;" title="Tutup Pencarian">
                                        <em class="icon ni ni-cross fs-16px"></em>
                                    </button>
                                </div>
                            </div>

                            <!-- Expandable Filter Panel -->
                            <div class="w-100 mt-2 pt-2 border-top" x-show="showFilters" x-transition x-cloak>
                                <div class="row g-2 align-items-center storage-surface-panel p-2.5 rounded-3 border">
                                    <div class="col-md-5">
                                        <label class="form-label fs-11px fw-bold text-muted mb-1 text-uppercase">Ekstensi File</label>
                                        <x-custom.forms.select2
                                            model="filterExtension"
                                            label="Ekstensi File"
                                            placeholder="Semua Ekstensi File"
                                            :data="$orphanedExtensionOptions"
                                            :isLive="true"
                                        />
                                    </div>
                                    <div class="col-md-5">
                                        <label class="form-label fs-11px fw-bold text-muted mb-1 text-uppercase">Rentang Ukuran</label>
                                        <x-custom.forms.select2
                                            model="filterSizeRange"
                                            label="Rentang Ukuran"
                                            placeholder="Semua Ukuran Berkas"
                                            :data="$orphanedSizeOptions"
                                            :isLive="true"
                                        />
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end pt-3">
                                        <button type="button" wire:click="resetOrphanedFilters" wire:loading.attr="disabled" wire:target="resetOrphanedFilters" class="btn btn-sm btn-outline-secondary storage-surface-btn w-100 rounded-2">
                                            <span wire:loading.remove wire:target="resetOrphanedFilters"><em class="icon ni ni-reload me-1"></em> Reset</span>
                                            <span wire:loading wire:target="resetOrphanedFilters" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Reset...
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Selection Alert Banner (Gmail-style) -->
                        <x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$orphanedFiles->total()" label="berkas hantu" />

                        <!-- Table -->
                        <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                            <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                <thead class="user-table-head">
                                    <tr>
                                        <th width="40" class="text-center">
                                            <input type="checkbox" wire:model.live="selectAll" class="form-check-input" id="checkAllOrphaned">
                                        </th>
                                        <th width="50" class="text-center">#</th>
                                        <th>
                                            <em class="icon ni ni-file-text text-primary me-1"></em>Nama Berkas & Path Relatif
                                        </th>
                                        <th width="110" class="text-center">Ekstensi</th>
                                        <th width="120" class="text-end">Ukuran</th>
                                        <th width="160">Tgl Modifikasi</th>
                                        <th width="120" class="text-center">Status</th>
                                        <th width="130" class="text-center">Aksi Cepat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($orphanedFiles as $file)
                                        @php
                                            $fileId = (string) data_get($file, 'id');
                                            $fileName = (string) data_get($file, 'file_name');
                                            $filePath = (string) data_get($file, 'file_path');
                                            $fileDisk = (string) data_get($file, 'disk', 'public');
                                            $fileExt = (string) data_get($file, 'file_extension');
                                            $fileSizeFormatted = (string) data_get($file, 'formatted_size', '-');
                                            $fileLastMod = data_get($file, 'file_last_modified');
                                            $fileLastModStr = $fileLastMod instanceof \Carbon\CarbonInterface ? $fileLastMod->format('d M Y, H:i') : ((string) ($fileLastMod ?: '-'));
                                            $isSelected = in_array($fileId, $selected, true);
                                        @endphp
                                        <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }}" wire:key="orphaned-row-{{ $fileId }}">
                                            <td class="text-center">
                                                <input type="checkbox" wire:model.live="selected" value="{{ $fileId }}" class="form-check-input">
                                            </td>
                                            <td class="text-center text-muted fs-12px">
                                                {{ ($orphanedFiles->currentPage() - 1) * $orphanedFiles->perPage() + $loop->iteration }}
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="user-avatar user-avatar-xs bg-warning-dim text-warning rounded-2 flex-shrink-0">
                                                        <em class="icon ni ni-file"></em>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="fw-bold text-dark fs-13px text-truncate" style="max-width: 420px;" title="{{ $fileName }}">
                                                            {{ $fileName }}
                                                        </div>
                                                        <div class="text-soft fs-11px font-monospace text-truncate" style="max-width: 480px;" title="{{ $filePath }}">
                                                            storage/app/{{ $fileDisk }}/{{ $filePath }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge storage-meta-badge border rounded-pill px-2.5 py-1 text-uppercase fw-bold fs-11px">
                                                    {{ $fileExt ?: 'FILE' }}
                                                </span>
                                            </td>
                                            <td class="text-end fw-bold fs-13px text-dark">
                                                {{ $fileSizeFormatted }}
                                            </td>
                                            <td class="fs-12px text-soft">
                                                <div class="d-flex align-items-center gap-1">
                                                    <em class="icon ni ni-clock fs-13px text-muted"></em>
                                                    <span>{{ $fileLastModStr }}</span>
                                                </div>
                                            </td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status status="warning" theme="light" label="Orphaned" :pulse="false" size="xs" />
                                            </td>
                                            <td class="text-center">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                        wire:click="openPreview('orphaned', '{{ $fileId }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="openPreview('orphaned', '{{ $fileId }}')"
                                                        class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Lihat pratinjau dan lokasi berkas ini"
                                                        title="Pratinjau Berkas"
                                                        aria-label="Pratinjau Berkas">
                                                        <span wire:loading.remove wire:target="openPreview('orphaned', '{{ $fileId }}')"><em class="icon ni ni-eye"></em></span>
                                                        <span wire:loading wire:target="openPreview('orphaned', '{{ $fileId }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                    <button type="button"
                                                        wire:click="quarantineSingle('{{ $fileId }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="quarantineSingle('{{ $fileId }}')"
                                                        class="btn btn-xs btn-icon btn-outline-warning rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Pindahkan berkas ini ke Brankas Karantina sementara (masih bisa dipulihkan)"
                                                        title="Pindahkan ke Karantina"
                                                        aria-label="Pindahkan ke Karantina">
                                                        <span wire:loading.remove wire:target="quarantineSingle('{{ $fileId }}')"><em class="icon ni ni-shield-check"></em></span>
                                                        <span wire:loading wire:target="quarantineSingle('{{ $fileId }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="8"
                                            icon="ni-check-circle"
                                            title="Tidak Ada Berkas Hantu Terdeteksi"
                                            :description="(!empty($searchOrphaned) || !empty($filterExtension) || !empty($filterSizeRange))
                                                ? 'Tidak ada berkas hantu yang cocok dengan kata kunci atau filter aktif Anda.'
                                                : 'Seluruh berkas fisik di server Anda terdaftar dengan benar di database.'">
                                            @if(!empty($searchOrphaned) || !empty($filterExtension) || !empty($filterSizeRange))
                                                <button type="button"
                                                    wire:click="resetOrphanedFilters"
                                                    wire:loading.attr="disabled"
                                                    wire:target="resetOrphanedFilters"
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                    <span wire:loading.remove wire:target="resetOrphanedFilters"><em class="icon ni ni-reload me-1"></em> Reset Filter &amp; Pencarian</span>
                                                    <span wire:loading wire:target="resetOrphanedFilters" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Mereset...</span>
                                                </button>
                                            @else
                                                <button type="button"
                                                    wire:click="runScan"
                                                    wire:loading.attr="disabled"
                                                    wire:target="runScan"
                                                    class="btn btn-sm btn-primary rounded-pill px-3">
                                                    <span wire:loading.remove wire:target="runScan"><em class="icon ni ni-scan me-1"></em> Mulai Pindai Ulang</span>
                                                    <span wire:loading wire:target="runScan" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Memindai...</span>
                                                </button>
                                            @endif
                                        </x-custom.table.empty-state>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <x-custom.table.pagination :paginator="$orphanedFiles" />
                    </div>
                </div>
            @endif

            <!-- TAB 3: ASET TEMPLATE (UNUSED ASSETS) -->
            @if($activeTab === 'unused_assets')
                <div class="card user-mgmt-card shadow-sm border-0 position-relative mb-4" x-data="{ showFilters: false, showSearch: false }">
                    <!-- Micro Loading Progress -->
                    <div wire:loading.delay.shortest wire:target="switchTab, applyBulkAction, runUnusedScan, downloadUnusedBackup, searchUnused, filterUnusedDir, filterUnusedExt, filterUnusedSize, perPage, gotoPage, previousPage, nextPage" class="table-micro-progress"></div>

                    <div class="card-inner-group">
                        <!-- Top Header & Action Row -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stat-icon-wrap bg-grad-purple shadow-sm" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #a855f7, #7e22ce);">
                                            <em class="icon ni ni-img fs-20px text-white"></em>
                                        </div>
                                        <div>
                                            <h5 class="title text-dark fw-bold mb-0">Pembersih Aset & Gambar Template Tak Terpakai</h5>
                                            <p class="text-soft fs-12px mb-0">Mendeteksi file gambar demo bawaan tema (assets/images, public/images, storage) yang tidak pernah dipanggil kode.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-tools d-flex align-items-center gap-2">
                                    <button type="button" wire:click="downloadUnusedBackup" class="btn btn-sm btn-outline-secondary rounded-pill px-3 shadow-xs">
                                        <em class="icon ni ni-download-cloud me-1"></em> Unduh Cadangan (ZIP)
                                    </button>
                                    <button type="button" wire:click="runUnusedScan" wire:loading.attr="disabled" wire:target="runUnusedScan" class="btn btn-sm btn-primary rounded-pill px-3 shadow-sm">
                                        <span wire:loading.remove wire:target="runUnusedScan"><em class="icon ni ni-reload me-1"></em></span>
                                        <span wire:loading wire:target="runUnusedScan" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>
                                        </span>
                                        <span>Pindai Aset Template</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Top Stat Mini Cards & Distribution Chart -->
                        <div class="card-inner py-3 border-bottom storage-surface-sub">
                            <div class="row g-3 align-items-center">
                                <div class="col-md-4">
                                    <div class="p-3 storage-surface-panel rounded-3 border border-purple shadow-xs h-100">
                                        <div class="d-flex justify-content-between align-items-center mb-1">
                                            <span class="fs-12px text-uppercase fw-bold text-purple">Total Aset Tak Terpakai</span>
                                            <span class="badge bg-purple text-white rounded-pill px-2 py-1 fs-11px fw-bold">{{ number_format($counts['unused'] ?? 0) }} Berkas</span>
                                        </div>
                                        <h3 class="mb-0 fw-bolder text-purple">{{ app(App\Services\System\StorageService::class)->formatBytes($counts['unused_bytes'] ?? 0) }}</h3>
                                        <span class="fs-11px text-muted mt-1 d-block"><em class="icon ni ni-spark text-warning me-1"></em>Potensi penghematan kapasitas disk server</span>
                                    </div>
                                </div>
                                <div class="col-md-8">
                                    @if(!empty($unusedDirStats) && $unusedDirStats->isNotEmpty())
                                        <div class="card card-bordered storage-surface-panel shadow-xs h-100"
                                             x-data
                                             x-init="$delayInitUnusedAssetsChart($refs.unusedBarChart, {{ json_encode($unusedDirStats->pluck('directory_group')->map(fn($d) => str_replace('public/', '', $d))->toArray()) }}, {{ json_encode($unusedDirStats->pluck('count')->toArray()) }})">
                                            <div class="card-inner py-2 px-3">
                                                <div class="d-flex justify-content-between align-items-center mb-1">
                                                    <span class="fs-11px fw-bold text-uppercase text-muted">Distribusi Aset per Direktori Template</span>
                                                    <span class="fs-11px text-muted">Berdasarkan pemindaian kode & database</span>
                                                </div>
                                                <div wire:ignore x-ref="unusedBarChart" style="min-height: 130px; width: 100%;"></div>
                                            </div>
                                        </div>
                                    @endif
                                </div>
                            </div>
                        </div>

                        <!-- Toolbar: Bulk Actions, Search, Filter Toggle & Settings -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <!-- Left: Bulk Action Selector -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('unusedBulkActionSelect')">
                                        <div class="bulk-select-wrap" style="min-width: 260px;" wire:ignore>
                                            <select id="unusedBulkActionSelect" class="form-select js-select2"
                                                data-search="on" data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                                data-csp-selectbox-id="unusedBulkActionSelect" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                <option value="">Pilih Aksi Massal...</option>
                                                <option value="quarantine_unused">📦 Pindahkan ke Karantina Aman</option>
                                                <option value="backup_zip_unused">💾 Unduh Cadangan ZIP Terpilih</option>
                                                <option value="whitelist_unused">🛡️ Masukkan ke Whitelist</option>
                                                <option value="delete_permanent_unused">🗑️ Hapus Permanen dari Server</option>
                                            </select>
                                        </div>

                                        <button type="button" class="btn btn-sm btn-primary rounded-3"
                                            wire:click.prevent="applyBulkAction" wire:loading.attr="disabled"
                                            wire:target="applyBulkAction"
                                            :disabled="!bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }}"
                                            :class="{ 'disabled': !bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }} }">
                                            <span wire:loading.remove wire:target="applyBulkAction">Terapkan</span>
                                            <span wire:loading wire:target="applyBulkAction" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Right: Search Toggle, Filter Toggle & Settings -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-1">
                                        <!-- Search Toggle -->
                                        <button type="button"
                                            class="btn btn-icon btn-trigger {{ !empty($searchUnused) ? 'text-primary' : 'text-secondary' }}"
                                            @click.prevent="toggleSearchAndFocus($data, $refs.unusedSearchInput)"
                                            title="Pencarian Cepat Aset">
                                            <em class="icon ni ni-search fs-16px"></em>
                                        </button>

                                        <!-- Filter Panel Toggle -->
                                        <button type="button" @click.prevent="showFilters = !showFilters"
                                            class="btn btn-icon btn-trigger {{ (!empty($filterUnusedDir) || !empty($filterUnusedExt) || !empty($filterUnusedSize)) ? 'text-primary bg-primary-dim' : 'text-secondary' }}"
                                            title="Filter Lanjutan Aset">
                                            <em class="icon ni ni-filter fs-16px"></em>
                                        </button>

                                        <!-- Rows Per Page Dropdown -->
                                        <div class="dropdown">
                                            <a href="#" class="btn btn-icon btn-trigger text-secondary" data-bs-toggle="dropdown" title="Pengaturan Tampilan">
                                                <em class="icon ni ni-setting fs-16px"></em>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                                <ul class="link-check border-bottom pb-1 mb-1">
                                                    <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan Baris</span></li>
                                                    @foreach ([10, 15, 25, 50, 100] as $s)
                                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                            <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }} Baris</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            <!-- Expandable Full-Width Search Input -->
                            <div class="w-100 mt-2 pt-2 border-top" x-show="showSearch" x-transition x-cloak>
                                <div class="form-control-wrap position-relative w-100">
                                    <div class="form-icon form-icon-left text-primary ps-2">
                                        <em class="icon ni ni-search fs-18px"></em>
                                    </div>
                                    <input type="text" x-ref="unusedSearchInput"
                                        wire:model.live.debounce.350ms="searchUnused"
                                        class="form-control form-control-md rounded-pill ps-5 pe-5 border-primary shadow-sm storage-surface-input w-100"
                                        placeholder="Ketik nama berkas aset atau path untuk mencari..."
                                        @keydown.escape="clearSearchAndClose($data, $wire, 'searchUnused')">
                                    <button type="button"
                                        @click.prevent="clearSearchAndClose($data, $wire, 'searchUnused')"
                                        class="btn btn-icon btn-sm text-muted position-absolute end-0 top-50 translate-middle-y me-2 rounded-circle hover-text-danger"
                                        style="width: 28px; height: 28px; z-index: 5;" title="Tutup Pencarian">
                                        <em class="icon ni ni-cross fs-16px"></em>
                                    </button>
                                </div>
                            </div>

                            <!-- Expandable Filter Panel -->
                            <div class="w-100 mt-2 pt-2 border-top" x-show="showFilters" x-transition x-cloak>
                                <div class="row g-2 align-items-center storage-surface-panel p-2.5 rounded-3 border">
                                    <div class="col-md-4">
                                        <label class="form-label fs-11px fw-bold text-muted mb-1 text-uppercase">Direktori Template</label>
                                        <x-custom.forms.select2
                                            model="filterUnusedDir"
                                            label="Direktori Template"
                                            placeholder="Semua Direktori Template"
                                            :data="$unusedDirOptions"
                                            :isLive="true"
                                        />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fs-11px fw-bold text-muted mb-1 text-uppercase">Ekstensi File</label>
                                        <x-custom.forms.select2
                                            model="filterUnusedExt"
                                            label="Ekstensi File"
                                            placeholder="Semua Ekstensi"
                                            :data="$unusedExtOptions"
                                            :isLive="true"
                                        />
                                    </div>
                                    <div class="col-md-3">
                                        <label class="form-label fs-11px fw-bold text-muted mb-1 text-uppercase">Ukuran Berkas</label>
                                        <x-custom.forms.select2
                                            model="filterUnusedSize"
                                            label="Ukuran Berkas"
                                            placeholder="Semua Ukuran Berkas"
                                            :data="$unusedSizeOptions"
                                            :isLive="true"
                                        />
                                    </div>
                                    <div class="col-md-2 d-flex align-items-end pt-3">
                                        <button type="button" wire:click="resetUnusedFilters" wire:loading.attr="disabled" wire:target="resetUnusedFilters" class="btn btn-sm btn-outline-secondary storage-surface-btn w-100 rounded-2">
                                            <span wire:loading.remove wire:target="resetUnusedFilters"><em class="icon ni ni-reload me-1"></em> Reset</span>
                                            <span wire:loading wire:target="resetUnusedFilters" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Reset...
                                            </span>
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Selection Alert Banner (Gmail-style) -->
                        <x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$unusedAssets->total()" label="aset template" />

                        <!-- Table -->
                        <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                            <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                <thead class="user-table-head">
                                    <tr>
                                        <th width="40" class="text-center">
                                            <input type="checkbox" wire:model.live="selectAll" class="form-check-input" id="checkAllUnused">
                                        </th>
                                        <th width="65" class="text-center">Pratinjau</th>
                                        <th>
                                            <em class="icon ni ni-img text-primary me-1"></em>Nama Berkas & Path Relatif
                                        </th>
                                        <th width="180">Direktori Asal</th>
                                        <th width="90" class="text-center">Tipe</th>
                                        <th width="110" class="text-end">Ukuran</th>
                                        <th width="120" class="text-center">Status</th>
                                        <th width="150" class="text-center">Aksi Cepat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($unusedAssets ?? [] as $asset)
                                        @php
                                            $isSelected = in_array((string) $asset->id, array_map('strval', $selected), true);
                                        @endphp
                                        <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }}" wire:key="unused-row-{{ $asset->id }}">
                                            <td class="text-center">
                                                <input type="checkbox" wire:model.live="selected" value="{{ $asset->id }}" class="form-check-input">
                                            </td>
                                            <td class="text-center p-2">
                                                @if(in_array(strtolower($asset->extension), ['jpg', 'jpeg', 'png', 'webp', 'svg', 'gif', 'ico']))
                                                    <div class="asset-preview-thumb storage-surface-panel rounded-2 border shadow-xs overflow-hidden d-flex align-items-center justify-content-center" role="button" wire:click="previewFile('{{ $asset->relative_path }}')" title="Klik untuk Pratinjau" style="width: 44px; height: 44px; cursor: pointer;">
                                                        <img src="{{ $asset->preview_url }}" alt="{{ $asset->filename }}" style="width: 100%; height: 100%; object-fit: cover;" loading="lazy" data-csp-img-fallback-icon="ni-img">
                                                    </div>
                                                @else
                                                    <div class="asset-preview-thumb storage-surface-panel rounded-2 border d-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                                        <em class="icon ni ni-file-text text-secondary fs-18px"></em>
                                                    </div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <span class="fw-bold text-dark fs-13px text-truncate" style="max-width: 380px;">{{ $asset->filename }}</span>
                                                </div>
                                                <div class="text-soft fs-11px font-monospace text-truncate mt-1" style="max-width: 440px;" title="{{ $asset->relative_path }}">
                                                    {{ $asset->relative_path }}
                                                </div>
                                            </td>
                                            <td>
                                                <span class="badge bg-outline-primary fs-11px font-monospace py-1 px-2 rounded-pill">{{ $asset->directory_group }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge storage-meta-badge border fw-bold text-uppercase fs-11px rounded-pill px-2">{{ $asset->extension }}</span>
                                            </td>
                                            <td class="text-end fw-bolder fs-13px text-dark">{{ $asset->formatted_size }}</td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status status="warning" theme="light" label="Tak Terpakai" :pulse="false" size="xs" />
                                            </td>
                                            <td class="text-center">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                        wire:click="previewFile('{{ $asset->relative_path }}')"
                                                        wire:loading.attr="disabled"
                                                        wire:target="previewFile('{{ $asset->relative_path }}')"
                                                        class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Lihat pratinjau gambar & rincian lokasi berkas"
                                                        title="Lihat Detail & Gambar"
                                                        aria-label="Lihat Detail & Gambar">
                                                        <span wire:loading.remove wire:target="previewFile('{{ $asset->relative_path }}')"><em class="icon ni ni-eye"></em></span>
                                                        <span wire:loading wire:target="previewFile('{{ $asset->relative_path }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                    <button type="button"
                                                        wire:click="quarantineUnused({{ $asset->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="quarantineUnused({{ $asset->id }})"
                                                        class="btn btn-xs btn-icon btn-outline-warning rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Pindahkan ke Brankas Karantina sementara"
                                                        title="Pindah ke Karantina Aman"
                                                        aria-label="Pindah ke Karantina Aman">
                                                        <span wire:loading.remove wire:target="quarantineUnused({{ $asset->id }})"><em class="icon ni ni-shield-check"></em></span>
                                                        <span wire:loading wire:target="quarantineUnused({{ $asset->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                    <div class="dropdown d-inline-block">
                                                        <button type="button" class="btn btn-xs btn-icon btn-trigger rounded-circle" data-bs-toggle="dropdown" aria-label="Opsi aset lainnya">
                                                            <em class="icon ni ni-more-v"></em>
                                                        </button>
                                                        <div class="dropdown-menu dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                                            <ul class="link-list-opt no-bdr">
                                                                <li>
                                                                    <a href="#" wire:click.prevent="whitelistUnused({{ $asset->id }})">
                                                                        <em class="icon ni ni-check-circle text-info"></em><span>Whitelist (Kecualikan)</span>
                                                                    </a>
                                                                </li>
                                                                <li class="divider"></li>
                                                                <li>
                                                                    <a href="#" wire:click.prevent="deleteUnused({{ $asset->id }})" class="text-danger">
                                                                        <em class="icon ni ni-trash text-danger"></em><span>Hapus Permanen</span>
                                                                    </a>
                                                                </li>
                                                            </ul>
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="8"
                                            icon="ni-check-circle-cut"
                                            title="Tidak Ada Aset Template Tak Terpakai Ditemukan"
                                            :description="(!empty($searchUnused) || !empty($filterUnusedDir) || !empty($filterUnusedExt) || !empty($filterUnusedSize))
                                                ? 'Tidak ada gambar aset yang sesuai dengan kriteria pencarian atau filter Anda.'
                                                : 'Semua gambar yang terpindai digunakan oleh kode aplikasi atau berada dalam daftar Whitelist.'">
                                            @if(!empty($searchUnused) || !empty($filterUnusedDir) || !empty($filterUnusedExt) || !empty($filterUnusedSize))
                                                <button type="button"
                                                    wire:click="resetUnusedFilters"
                                                    wire:loading.attr="disabled"
                                                    wire:target="resetUnusedFilters"
                                                    class="btn btn-sm btn-outline-primary rounded-pill px-3">
                                                    <span wire:loading.remove wire:target="resetUnusedFilters"><em class="icon ni ni-reload me-1"></em> Reset Filter &amp; Pencarian</span>
                                                    <span wire:loading wire:target="resetUnusedFilters" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Mereset...</span>
                                                </button>
                                            @endif
                                        </x-custom.table.empty-state>
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <x-custom.table.pagination :paginator="$unusedAssets" />
                    </div>
                </div>
            @endif
            <!-- TAB 4: TAUTAN DATABASE RUSAK (BROKEN LINKS) -->
            @if($activeTab === 'broken')
                <div class="card user-mgmt-card shadow-sm border-0 position-relative mb-4">
                    <!-- Micro Loading Progress -->
                    <div wire:loading.delay.shortest wire:target="switchTab, perPage, gotoPage, previousPage, nextPage" class="table-micro-progress"></div>

                    <div class="card-inner-group">
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stat-icon-wrap bg-grad-danger shadow-sm" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #ef4444, #dc2626);">
                                            <em class="icon ni ni-unlink fs-20px text-white"></em>
                                        </div>
                                        <div>
                                            <h5 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1.5">
                                                <span>Tautan Database Rusak (Broken References)</span>
                                                <x-custom.tooltip-hint text="Kebalikan dari Berkas Hantu: datanya masih tercatat di database tetapi berkas fisiknya sudah tidak ada di folder penyimpanan server." />
                                            </h5>
                                            <p class="text-soft fs-12px mb-0">Record di database yang merujuk ke path berkas fisik yang hilang atau rusak di storage server.</p>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="card-inner py-3 border-bottom storage-surface-sub">
                            <div class="alert alert-danger alert-icon border border-danger shadow-xs rounded-3 m-0 py-2.5">
                                <em class="icon ni ni-alert-circle text-danger fs-5"></em>
                                <div>
                                    <strong class="text-danger">Peringatan Integritas Data:</strong>
                                    <span class="text-dark small ms-1">Berkas di bawah ini tercatat dalam database namun fisiknya tidak ditemukan pada disk server. Hal ini berpotensi memicu tampilan gambar 404 pada aplikasi.</span>
                                </div>
                            </div>
                        </div>

                        <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                            <table class="table table-hover align-middle mb-0" style="min-width: 720px;">
                                <thead class="user-table-head">
                                    <tr>
                                        <th width="50" class="text-center">#</th>
                                        <th width="180">
                                            <em class="icon ni ni-db text-primary me-1"></em>Tabel Database
                                        </th>
                                        <th width="160">Kolom</th>
                                        <th width="110" class="text-center">ID Record</th>
                                        <th>Path Berkas Yang Hilang</th>
                                        <th width="130" class="text-center">Status</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($brokenLinks as $link)
                                        <tr class="user-row-item">
                                            <td class="text-center text-muted fs-12px">
                                                {{ ($brokenLinks->currentPage() - 1) * $brokenLinks->perPage() + $loop->iteration }}
                                            </td>
                                            <td>
                                                <span class="badge storage-meta-badge border font-monospace px-2.5 py-1 rounded-pill">{{ $link->target_table }}</span>
                                            </td>
                                            <td class="font-monospace fs-12px text-primary fw-semibold">{{ $link->target_column }}</td>
                                            <td class="text-center font-monospace fw-bold">{{ $link->record_id }}</td>
                                            <td class="text-danger font-monospace fs-12px">{{ $link->missing_file_path }}</td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status status="danger" theme="light" label="Missing" :pulse="false" size="xs" />
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="6"
                                            icon="ni-check-circle"
                                            title="Tidak Ada Tautan Rusak"
                                            description="Seluruh referensi berkas di database memiliki berkas fisik yang valid pada storage server." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <x-custom.table.pagination :paginator="$brokenLinks" />
                    </div>
                </div>
            @endif

            <!-- TAB 5: BERKAS DUPLIKAT (DEDUPLICATION) -->
            @if($activeTab === 'duplicates')
                <div class="card user-mgmt-card shadow-sm border-0 position-relative mb-4">
                    <div class="card-inner-group">
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stat-icon-wrap bg-grad-info shadow-sm" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #0ea5e9, #0284c7);">
                                            <em class="icon ni ni-copy fs-20px text-white"></em>
                                        </div>
                                        <div>
                                            <h5 class="title text-dark fw-bold mb-0">Pendeteksi Berkas Duplikat (SHA-256 Checksum)</h5>
                                            <p class="text-soft fs-12px mb-0">Menemukan salinan berkas dengan isi identik yang memakan ruang berlebih di server.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-tools">
                                    <span class="badge bg-info-dim text-info rounded-pill fs-12px px-3 py-2 fw-bold">
                                        Potensi Hemat: <strong>{{ $duplicates['total_wasted_human'] }}</strong>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="card-inner p-3 p-md-4">
                            @if(!empty($duplicates['groups']))
                                <div class="accordion" id="duplicateAccordion">
                                    @foreach($duplicates['groups'] as $index => $group)
                                        <div class="accordion-item border rounded-3 mb-2.5 overflow-hidden shadow-xs">
                                            <h2 class="accordion-header" id="heading{{ $index }}">
                                                <button class="accordion-button collapsed py-2.5 px-3 storage-surface-panel" type="button" data-bs-toggle="collapse" data-bs-target="#collapse{{ $index }}">
                                                    <div class="d-flex align-items-center justify-content-between w-100 me-3 flex-wrap gap-2">
                                                        <div class="d-flex align-items-center gap-2">
                                                            <div class="user-avatar user-avatar-xs bg-info-dim text-info rounded-2">
                                                                <em class="icon ni ni-copy"></em>
                                                            </div>
                                                            <span class="fw-bold fs-13px text-dark">{{ $group['files'][0]['filename'] }}</span>
                                                            <span class="badge storage-meta-badge border rounded-pill px-2.5">{{ $group['count'] }} Salinan</span>
                                                        </div>
                                                        <div class="d-flex align-items-center gap-2">
                                                            <span class="text-muted fs-12px">Ukuran Satuan: <strong>{{ $group['single_size_human'] }}</strong></span>
                                                            <span class="badge bg-warning-dim text-warning rounded-pill px-2.5 py-1">Pemborosan: {{ $group['wasted_human'] }}</span>
                                                        </div>
                                                    </div>
                                                </button>
                                            </h2>
                                            <div id="collapse{{ $index }}" class="accordion-collapse collapse" data-bs-parent="#duplicateAccordion">
                                                <div class="accordion-body p-3 storage-surface-sub border-top">
                                                    <div class="d-flex align-items-center gap-1 text-muted fs-11px font-monospace mb-2">
                                                        <em class="icon ni ni-shield-check text-success"></em>
                                                        <span>SHA-256: <code>{{ $group['hash'] }}</code></span>
                                                    </div>
                                                    <div class="table-responsive rounded-2 border storage-surface-panel">
                                                        <table class="table table-sm table-hover mb-0 align-middle">
                                                            <thead class="user-table-head">
                                                                <tr>
                                                                    <th>Path File di Server</th>
                                                                    <th width="180">Tanggal Pembuatan</th>
                                                                    <th width="120" class="text-end">Ukuran</th>
                                                                </tr>
                                                            </thead>
                                                            <tbody>
                                                                @foreach($group['files'] as $f)
                                                                    <tr>
                                                                        <td class="font-monospace fs-12px text-dark">{{ $f['path'] }}</td>
                                                                        <td class="fs-12px text-soft">{{ $f['mtime'] }}</td>
                                                                        <td class="text-end fs-12px fw-bold text-dark">{{ $f['size_human'] }}</td>
                                                                    </tr>
                                                                @endforeach
                                                            </tbody>
                                                        </table>
                                                    </div>
                                                </div>
                                            </div>
                                        </div>
                                    @endforeach
                                </div>
                            @else
                                <div class="text-center py-5">
                                    <div class="d-inline-flex align-items-center justify-content-center p-3 storage-empty-icon-wrap rounded-circle text-muted mb-2">
                                        <em class="icon ni ni-check-circle fs-36px text-success"></em>
                                    </div>
                                    <h6 class="mt-2 text-dark fw-bold">Tidak Ditemukan Berkas Duplikat</h6>
                                    <p class="text-muted fs-13px mb-0">Tidak ada berkas berukuran &gt; 50 KB yang memiliki checksum SHA-256 identik.</p>
                                </div>
                            @endif
                        </div>
                    </div>
                </div>
            @endif

            <!-- TAB 6: BRANKAS KARANTINA (QUARANTINE VAULT) -->
            @if($activeTab === 'quarantine')
                <div class="card user-mgmt-card shadow-sm border-0 position-relative mb-4" x-data="{ showSearch: false }">
                    <!-- Micro Loading Progress -->
                    <div wire:loading.delay.shortest wire:target="switchTab, applyBulkAction, purgeAllExpired, purgeSingle, restoreSingle, perPage, gotoPage, previousPage, nextPage" class="table-micro-progress"></div>

                    <div class="card-inner-group">
                        <!-- Top Header & Action Row -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-3">
                                        <div class="stat-icon-wrap bg-grad-success shadow-sm" style="width: 44px; height: 44px; border-radius: 12px; background: linear-gradient(135deg, #10b981, #059669);">
                                            <em class="icon ni ni-shield-check fs-20px text-white"></em>
                                        </div>
                                        <div>
                                            <h5 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1.5">
                                                <span>Brankas Karantina Aman (Quarantine Vault)</span>
                                                <x-custom.tooltip-hint text="Ruang isolasi tertutup tempat berkas yang dibersihkan disimpan sementara sebelum dihapus permanen. Jika ternyata masih dibutuhkan, klik tombol Pulihkan." />
                                            </h5>
                                            <p class="text-soft fs-12px mb-0">Berkas hantu yang diamankan sementara. Berkas di sini terisolasi dari publik dan dapat dipulihkan kapan saja.</p>
                                        </div>
                                    </div>
                                </div>
                                <div class="card-tools d-flex align-items-center gap-2">
                                    <button type="button"
                                        wire:click="purgeAllExpired"
                                        wire:loading.attr="disabled"
                                        wire:target="purgeAllExpired"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Hapus permanen seluruh berkas karantina yang telah melewati batas waktu penyimpanan"
                                        class="btn btn-sm btn-outline-danger rounded-pill px-3 shadow-xs">
                                        <span wire:loading.remove wire:target="purgeAllExpired"><em class="icon ni ni-trash me-1"></em> Purge Berkas Kedaluwarsa</span>
                                        <span wire:loading wire:target="purgeAllExpired" style="display: none;"><span class="spinner-border spinner-border-sm me-1"></span>Menghapus...</span>
                                    </button>
                                </div>
                            </div>
                        </div>

                        <!-- Toolbar: Bulk Actions & Settings -->
                        <div class="card-inner position-relative py-3 border-bottom">
                            <div class="card-title-group flex-wrap gap-2 align-items-center justify-content-between">
                                <!-- Left: Bulk Action Selector -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-2 flex-wrap" x-data="userBulkSelect('quarantineBulkActionSelect')">
                                        <div class="bulk-select-wrap" style="min-width: 240px;" wire:ignore>
                                            <select id="quarantineBulkActionSelect" class="form-select js-select2"
                                                data-search="on" data-placeholder="Pilih Aksi Massal..." wire:model="bulkAction"
                                                data-csp-selectbox-id="quarantineBulkActionSelect" data-csp-selectbox-model="bulkAction" data-csp-selectbox-defer="false">
                                                <option value="">Pilih Aksi Massal...</option>
                                                <option value="restore_quarantine">🔄 Pulihkan ke Lokasi Semula</option>
                                                <option value="purge_quarantine">🗑️ Hapus Permanen dari Vault</option>
                                            </select>
                                        </div>

                                        <button type="button" class="btn btn-sm btn-primary rounded-3"
                                            wire:click.prevent="applyBulkAction" wire:loading.attr="disabled"
                                            wire:target="applyBulkAction"
                                            :disabled="!bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }}"
                                            :class="{ 'disabled': !bulkActionVal || {{ $this->hasBulkSelection() ? 'false' : 'true' }} }">
                                            <span wire:loading.remove wire:target="applyBulkAction">Terapkan</span>
                                            <span wire:loading wire:target="applyBulkAction" style="display: none;">
                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                            </span>
                                        </button>
                                    </div>
                                </div>

                                <!-- Right: Settings Dropdown -->
                                <div class="card-tools">
                                    <div class="d-flex align-items-center gap-1">
                                        <div class="dropdown">
                                            <a href="#" class="btn btn-icon btn-trigger text-secondary" data-bs-toggle="dropdown" title="Pengaturan Tampilan">
                                                <em class="icon ni ni-setting fs-16px"></em>
                                            </a>
                                            <div class="dropdown-menu dropdown-menu-xs dropdown-menu-end shadow-sm" style="border-radius: 12px;">
                                                <ul class="link-check border-bottom pb-1 mb-1">
                                                    <li><span class="text-muted fs-11px fw-bold text-uppercase px-3">Tampilkan Baris</span></li>
                                                    @foreach ([10, 15, 25, 50, 100] as $s)
                                                        <li class="{{ $perPage == $s ? 'active' : '' }}">
                                                            <a href="#" wire:click.prevent="$set('perPage', {{ $s }})">{{ $s }} Baris</a>
                                                        </li>
                                                    @endforeach
                                                </ul>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <!-- Selection Alert Banner (Gmail-style) -->
                        <x-custom.table.selection-banner :selected="$selected" :select-all-matching="$selectAllMatching" :excluded-ids="$excludedIds" :total="$quarantinedFiles->total()" label="berkas karantina" />

                        <!-- Table Quarantine -->
                        <div class="card-inner p-0 table-responsive nk-tb-scrollable table-min-height-card">
                            <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                <thead class="user-table-head">
                                    <tr>
                                        <th width="40" class="text-center">
                                            <input type="checkbox" wire:model.live="selectAll" class="form-check-input" id="checkAllQuarantine">
                                        </th>
                                        <th width="50" class="text-center">#</th>
                                        <th>
                                            <em class="icon ni ni-shield-check text-primary me-1"></em>Nama Berkas & Lokasi Asal
                                        </th>
                                        <th width="120" class="text-end">Ukuran</th>
                                        <th width="170">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Masa Retensi (TTL)</span>
                                                <x-custom.tooltip-hint text="Batas tanggal penyimpanan sementara di karantina sebelum berkas memenuhi syarat penghapusan permanen otomatis." />
                                            </span>
                                        </th>
                                        <th width="130" class="text-center">Status</th>
                                        <th width="130" class="text-center">Aksi Cepat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse($quarantinedFiles as $q)
                                        @php
                                            $isSelected = in_array((string) $q->id, array_map('strval', $selected), true);
                                        @endphp
                                        <tr class="user-row-item {{ $isSelected ? 'is-selected' : '' }}" wire:key="quarantine-row-{{ $q->id }}">
                                            <td class="text-center">
                                                <input type="checkbox" wire:model.live="selected" value="{{ $q->id }}" class="form-check-input">
                                            </td>
                                            <td class="text-center text-muted fs-12px">
                                                {{ ($quarantinedFiles->currentPage() - 1) * $quarantinedFiles->perPage() + $loop->iteration }}
                                            </td>
                                            <td>
                                                <div class="d-flex align-items-center gap-2">
                                                    <div class="user-avatar user-avatar-xs bg-success-dim text-success rounded-2 flex-shrink-0">
                                                        <em class="icon ni ni-shield"></em>
                                                    </div>
                                                    <div class="min-w-0">
                                                        <div class="fw-bold text-dark fs-13px text-truncate" style="max-width: 420px;" title="{{ $q->file_name }}">
                                                            {{ $q->file_name }}
                                                        </div>
                                                        <div class="text-soft fs-11px font-monospace text-truncate" style="max-width: 480px;" title="{{ $q->original_path }}">
                                                            Asal: storage/app/public/{{ $q->original_path }}
                                                        </div>
                                                    </div>
                                                </div>
                                            </td>
                                            <td class="text-end fw-bold fs-13px text-dark">{{ $q->formatted_size }}</td>
                                            <td class="fs-12px">
                                                @if($q->is_expired)
                                                    <x-custom.badge.live-status status="danger" theme="light" label="Kedaluwarsa" :pulse="false" size="xs" />
                                                @else
                                                    <div class="d-flex align-items-center gap-1 text-muted">
                                                        <em class="icon ni ni-clock fs-13px text-primary"></em>
                                                        <span>Hingga {{ $q->expires_at ? $q->expires_at->format('d M Y') : '-' }}</span>
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status color="purple" theme="light" label="Quarantined" :pulse="false" size="xs" />
                                            </td>
                                            <td class="text-center">
                                                <div class="d-inline-flex align-items-center gap-1">
                                                    <button type="button"
                                                        wire:click="restoreSingle({{ $q->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="restoreSingle({{ $q->id }})"
                                                        class="btn btn-xs btn-icon btn-outline-success rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Kembalikan berkas ini ke folder asalnya seperti semula"
                                                        title="1-Click Pulihkan"
                                                        aria-label="1-Click Pulihkan">
                                                        <span wire:loading.remove wire:target="restoreSingle({{ $q->id }})"><em class="icon ni ni-undo"></em></span>
                                                        <span wire:loading wire:target="restoreSingle({{ $q->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                    <button type="button"
                                                        wire:click="purgeSingle({{ $q->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="purgeSingle({{ $q->id }})"
                                                        class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                        data-bs-toggle="tooltip"
                                                        data-bs-title="Hapus berkas ini selamanya dari server (tidak dapat dikembalikan)"
                                                        title="Hapus Permanen"
                                                        aria-label="Hapus Permanen">
                                                        <span wire:loading.remove wire:target="purgeSingle({{ $q->id }})"><em class="icon ni ni-trash"></em></span>
                                                        <span wire:loading wire:target="purgeSingle({{ $q->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                    </button>
                                                </div>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="7"
                                            icon="ni-shield-check"
                                            title="Brankas Karantina Kosong"
                                            description="Belum ada berkas hantu yang diamankan di brankas karantina." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>

                        <!-- Pagination Footer -->
                        <x-custom.table.pagination :paginator="$quarantinedFiles" />
                    </div>
                </div>
            @endif

            <!-- TAB 6: BERKAS RAKSASA & LOG -->
            @if($activeTab === 'large_logs')
                <div class="row g-gs">
                    <!-- Section: Log Files -->
                    <div class="col-lg-5">
                        <div class="card card-bordered shadow-sm h-100">
                            <div class="card-inner">
                                <div class="card-title-group mb-3">
                                    <div class="card-title">
                                        <h6 class="title">Manajemen Log Sistem</h6>
                                        <p class="text-soft fs-12px mb-0">Pemantauan dan rotasi berkas laravel.log</p>
                                    </div>
                                    <div class="card-tools">
                                        <span class="badge bg-danger-dim text-danger">{{ count($logFiles ?: []) }} Berkas Log</span>
                                    </div>
                                </div>

                                <div class="p-3 storage-surface-panel rounded border mb-3">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <span class="fw-bold fs-13px text-dark">File Log Aktif (laravel.log)</span>
                                        <span class="badge bg-danger">{{ app(App\Services\System\StorageService::class)->formatBytes($breakdown['logs']) }}</span>
                                    </div>
                                    <div class="d-flex gap-2 mt-3">
                                        <button type="button" wire:click="openLogTail" class="btn btn-sm btn-dark flex-grow-1">
                                            <em class="icon ni ni-terminal"></em> Live Tail Viewer
                                        </button>
                                        <button type="button" wire:click="rotateLog" class="btn btn-sm btn-outline-info">
                                            <em class="icon ni ni-archive"></em> Rotate .gz
                                        </button>
                                        <button type="button" wire:click="clearAllLogs" class="btn btn-sm btn-outline-danger">
                                            <em class="icon ni ni-trash"></em> Kosongkan
                                        </button>
                                    </div>
                                </div>

                                <!-- Log Size Comparison Chart -->
                                @if(!empty($logFiles))
                                    <div class="mb-3"
                                         x-data
                                         x-init="$delayInitLogFilesChart($refs.logChart, {{ json_encode(array_slice(array_column($logFiles, 'filename'), 0, 4)) }}, {{ json_encode(array_slice(array_map(fn($f) => round($f['size'] / 1024 / 1024, 2), $logFiles), 0, 4)) }})">
                                        <div class="text-muted fs-11px fw-bold text-uppercase mb-1">Perbandingan Ukuran Berkas Log:</div>
                                        <div wire:ignore x-ref="logChart" style="min-height: 140px; width: 100%;"></div>
                                    </div>
                                @endif

                                <h6 class="title fs-13px text-muted text-uppercase mb-2">Daftar Berkas Log di Server</h6>
                                <div class="list-group list-group-flush border rounded" style="max-height: 220px; overflow-y: auto;">
                                    @forelse($logFiles as $log)
                                        <div class="list-group-item d-flex justify-content-between align-items-center py-2 px-3">
                                            <div>
                                                <div class="fw-bold fs-13px text-dark">{{ $log['filename'] }}</div>
                                                <div class="text-soft fs-11px">{{ $log['date'] }}</div>
                                            </div>
                                            <span class="badge storage-meta-badge border">{{ $log['size_human'] }}</span>
                                        </div>
                                    @empty
                                        <div class="p-3 text-center text-muted fs-13px">Tidak ada berkas log.</div>
                                    @endforelse
                                </div>
                            </div>
                        </div>
                    </div>

                    <!-- Section: Large Files (> 10MB) -->
                    <div class="col-lg-7">
                        <div class="card card-bordered shadow-sm h-100">
                            <div class="card-inner">
                                <div class="card-title-group mb-3">
                                    <div class="card-title">
                                        <h6 class="title">Berkas Raksasa (> 10 MB)</h6>
                                        <p class="text-soft fs-12px mb-0">Berkas berukuran besar yang membebani kapasitas disk</p>
                                    </div>
                                    <div class="card-tools">
                                        <div class="form-control-wrap">
                                            <input type="text" wire:model.live.debounce.300ms="searchLarge" class="form-control form-control-sm storage-surface-input" placeholder="Cari nama berkas...">
                                        </div>
                                    </div>
                                </div>

                                <div class="table-responsive" style="max-height: 420px; overflow-y: auto;">
                                    <table class="table table-hover table-bordered mb-0 align-middle">
                                        <thead class="user-table-head">
                                            <tr>
                                                <th>Nama Berkas & Path</th>
                                                <th width="100" class="text-center">Tipe</th>
                                                <th width="110" class="text-end">Ukuran</th>
                                                <th width="80" class="text-center">Aksi</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse($largeFiles as $large)
                                                <tr>
                                                    <td>
                                                        <div class="fw-bold text-dark fs-13px text-truncate" style="max-width: 320px;" title="{{ $large['filename'] }}">
                                                            {{ $large['filename'] }}
                                                        </div>
                                                        <div class="text-soft fs-11px text-truncate" style="max-width: 320px;">
                                                            {{ $large['relative_path'] }}
                                                        </div>
                                                    </td>
                                                    <td class="text-center">
                                                        <span class="badge storage-meta-badge border">{{ $large['extension'] }}</span>
                                                    </td>
                                                    <td class="text-end fw-bold text-danger fs-13px">{{ $large['size_human'] }}</td>
                                                    <td class="text-center">
                                                        <button type="button"
                                                            wire:click="openPreview('large', '{{ $large['id'] }}')"
                                                            wire:loading.attr="disabled"
                                                            wire:target="openPreview('large', '{{ $large['id'] }}')"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Lihat rincian path dan pratinjau berkas raksasa"
                                                            title="Pratinjau"
                                                            aria-label="Pratinjau"
                                                            class="btn btn-xs btn-icon btn-outline-primary rounded-circle">
                                                            <span wire:loading.remove wire:target="openPreview('large', '{{ $large['id'] }}')"><em class="icon ni ni-eye"></em></span>
                                                            <span wire:loading wire:target="openPreview('large', '{{ $large['id'] }}')" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                        </button>
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state
                                                    colspan="4"
                                                    icon="ni-check-circle"
                                                    title="Tidak Ada Berkas Raksasa"
                                                    description="Tidak ada berkas yang melebihi ambang batas 10 MB." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
            @endif
        </div>
    </div>

    <!-- PREVIEW MODAL -->
    @if($previewModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.6); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered modal-lg">
                <div class="modal-content shadow-lg border-0">
                    <div class="modal-header storage-surface-sub">
                        <h6 class="modal-title text-dark">
                            <em class="icon ni ni-eye text-primary me-1"></em> Pratinjau Berkas: {{ $previewData['title'] ?? '' }}
                        </h6>
                        <button type="button" wire:click="closePreview" class="btn-close" aria-label="Close"></button>
                    </div>
                    <div class="modal-body text-center p-4">
                        @if(!empty($previewData['is_image']) && !empty($previewData['url']))
                            <img src="{{ $previewData['url'] }}" class="img-fluid rounded border shadow-sm mb-3" style="max-height: 420px;" alt="Pratinjau Gambar">
                        @elseif(!empty($previewData['is_text']) && !empty($previewData['text_content']))
                            <div class="terminal-box text-start">{{ $previewData['text_content'] }}</div>
                        @else
                            <div class="py-4 text-muted">
                                <em class="icon ni ni-file fs-1 mb-2"></em>
                                <p class="mb-0 fs-13px">Pratinjau visual langsung tidak tersedia untuk format berkas ini atau berkas berada dalam brankas terisolasi.</p>
                            </div>
                        @endif

                        <div class="row g-2 mt-3 text-start storage-surface-panel p-3 rounded border">
                            <div class="col-sm-6">
                                <div class="text-muted fs-11px">Path Berkas:</div>
                                <div class="font-monospace fs-12px text-dark text-truncate">{{ $previewData['path'] ?? '-' }}</div>
                            </div>
                            <div class="col-sm-3">
                                <div class="text-muted fs-11px">Ukuran:</div>
                                <div class="fw-bold fs-13px text-dark">{{ $previewData['size'] ?? '-' }}</div>
                            </div>
                            <div class="col-sm-3">
                                <div class="text-muted fs-11px">Waktu Modifikasi:</div>
                                <div class="fs-12px text-dark">{{ $previewData['date'] ?? '-' }}</div>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer storage-surface-sub">
                        <button type="button" wire:click="closePreview" class="btn btn-outline-secondary storage-surface-btn">Tutup Pratinjau</button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <!-- LOG TAIL MODAL -->
    @if($logTailModalOpen)
        <div class="modal fade show d-block" tabindex="-1" style="background-color: rgba(0,0,0,0.7); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered modal-xl">
                <div class="modal-content shadow-lg border-0 bg-dark text-light">
                    <div class="modal-header border-secondary">
                        <h6 class="modal-title text-light d-flex align-items-center gap-2">
                            <em class="icon ni ni-terminal text-info"></em> Live Terminal Tail Viewer (100 Baris Terakhir)
                        </h6>
                        <button type="button" wire:click="closeLogTail" class="btn-close btn-close-white" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-3">
                        <div class="terminal-box">{{ $logTailContent }}</div>
                    </div>
                    <div class="modal-footer border-secondary">
                        <button type="button" wire:click="openLogTail" class="btn btn-sm btn-outline-info">
                            <em class="icon ni ni-reload"></em> Refresh Tail
                        </button>
                        <button type="button" wire:click="closeLogTail" class="btn btn-sm btn-secondary">Tutup Terminal</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>

@push('styles')
<style @nonce>
    .dark-mode .storage-stat-card,
    [data-theme="dark"] .storage-stat-card,
    [data-bs-theme="dark"] .storage-stat-card,
    html.dark-mode .storage-stat-card,
    body.dark-mode .storage-stat-card,
    .dark-mode .storage-surface-panel,
    [data-theme="dark"] .storage-surface-panel,
    [data-bs-theme="dark"] .storage-surface-panel,
    html.dark-mode .storage-surface-panel,
    body.dark-mode .storage-surface-panel,
    .dark-mode .storage-surface-btn,
    [data-theme="dark"] .storage-surface-btn,
    [data-bs-theme="dark"] .storage-surface-btn,
    html.dark-mode .storage-surface-btn,
    body.dark-mode .storage-surface-btn,
    .dark-mode .storage-surface-input,
    [data-theme="dark"] .storage-surface-input,
    [data-bs-theme="dark"] .storage-surface-input,
    html.dark-mode .storage-surface-input,
    body.dark-mode .storage-surface-input {
        background: #141c26 !important;
        border-color: #203247 !important;
        color: #cbd5e1 !important;
    }
</style>
@endpush

@push('scripts')
<script @nonce>
    document.addEventListener('livewire:initialized', function () {
        Livewire.on('refreshSelect2', function () {
            setTimeout(function () {
                window.dispatchEvent(new Event('reinitSelect2'));
                window.dispatchEvent(new Event('select2:sync-values'));
            }, 60);
        });
    });
</script>
@endpush
