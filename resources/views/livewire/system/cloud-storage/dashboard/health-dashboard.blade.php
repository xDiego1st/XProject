<div class="container-fluid smc-shell" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- 1. Executive Header -->
            <x-custom.table.executive-header
                theme="sky"
                status-label="Cloud Telemetry"
                title="Cloud Health & Analytics"
                :badge="'System is ' . $apiStatus"
                icon="ni-cloud"
                tooltip="Dasbor kesehatan penyimpanan awan (Cloud Storage). Pantau sisa kuota ruang simpan, kecepatan respon koneksi (latensi API), dan persentase keberhasilan unggahan berkas."
                description="Pemantauan real-time kapasitas kuota, latensi API koneksi, tingkat keberhasilan unggahan, dan kesehatan seluruh provider cloud storage.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        wire-click="refreshHealth"
                        loading-label="Mengecek..."
                        variant="ghost"
                        icon="ni-reload"
                        label="Cek Kesehatan"
                        tooltip="Periksa ulang status sambungan dan sisa kuota penyimpanan awan sekarang"
                        data-bs-title="Periksa ulang status sambungan dan sisa kuota penyimpanan awan sekarang" />
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.storage.providers.index') }}"
                        wire:navigate
                        variant="primary"
                        icon="ni-setting"
                        label="Koneksi Cloud"
                        tooltip="Kelola daftar akun dan kredensial penyedia penyimpanan awan"
                        data-bs-title="Kelola daftar akun dan kredensial penyedia penyimpanan awan" />
                </x-slot:actions>
                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        href="{{ route('admin.system.storage.queue.index') }}"
                        wire:navigate
                        icon="ni-layers"
                        label="Upload Queue Monitor" />
                    <x-custom.table.header-more-item
                        href="{{ route('admin.system.storage.index') }}"
                        wire:navigate
                        icon="ni-hard-drive"
                        label="Storage Center Enterprise" />
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
                <x-custom.shimmer.table :rows="4" :cols="4" />
            @else
                <!-- 2. Provider Connection Warning -->
                @if (! $defaultConnectionId)
                    <div class="alert alert-warning alert-icon rounded-4 shadow-xs border-0 mb-4">
                        <em class="icon ni ni-alert-circle"></em>
                        <strong>Peringatan Sistem:</strong> Belum ada koneksi Cloud Storage aktif. Atur koneksi terlebih dahulu di
                        <a href="{{ route('admin.system.storage.providers.index') }}" wire:navigate class="fw-bold text-decoration-underline">Cloud Storage Connections</a>.
                    </div>
                @endif

                <!-- 3. Provider Switcher Tabs (Unified Tab-Pill Standard) -->
                @if (count($providers) > 0)
                    <x-custom.tabs.scrollable-nav id="cloudHealthProviderTabs" card-class="mb-4">
                        @foreach ($providers as $prov)
                            <x-custom.tabs.tab-pill
                                :active="$selectedConnectionId === $prov['id']"
                                icon="ni-cloud"
                                :icon-color="$prov['is_healthy'] ? 'text-primary' : 'text-danger'"
                                :title="$prov['name']"
                                :chip="$prov['driver']"
                                :chip-theme="$prov['is_default'] ? 'emerald' : 'primary'"
                                :theme="$prov['is_healthy'] ? 'primary' : 'rose'"
                                data-bs-toggle="tooltip"
                                data-bs-placement="bottom"
                                data-bs-title="Tampilkan rincian kuota dan kecepatan koneksi untuk {{ $prov['name'] }} ({{ $prov['driver'] }})"
                                wire:click="selectConnection({{ $prov['id'] }})"
                                wireTarget="selectConnection({{ $prov['id'] }})" />
                        @endforeach
                    </x-custom.tabs.scrollable-nav>
                @endif

                <!-- 4. Executive KPI Metric Cards Deck (Zero Nested Columns!) -->
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        col="col-6 col-xl-3"
                        title="Uploaded Today"
                        :value="(string) ($stats['uploaded_today_label'] ?? '0 B')"
                        :subtitle="'Total: ' . ($stats['total_uploaded_label'] ?? '0 B')"
                        theme="primary"
                        icon="ni-upload-cloud" />

                    <x-custom.cards.metric-card
                        col="col-6 col-xl-3"
                        title="Success Rate"
                        :value="number_format((float) ($stats['success_rate'] ?? 100), 1) . '%'"
                        :subtitle="($stats['completed_uploads'] ?? 0) . ' selesai · ' . ($stats['failed_jobs'] ?? 0) . ' gagal'"
                        :theme="($stats['failed_jobs'] ?? 0) > 0 ? 'warning' : 'success'"
                        icon="ni-check-circle-fill" />

                    <x-custom.cards.metric-card
                        col="col-6 col-xl-3"
                        title="API Latency"
                        :value="number_format((float) $apiLatency, 1) . ' ms'"
                        :subtitle="'Cek terakhir: ' . $lastCheckedAt"
                        :theme="$apiLatency > 1000 ? 'danger' : ($apiLatency > 400 ? 'warning' : 'info')"
                        icon="ni-activity" />

                    <x-custom.cards.metric-card
                        col="col-6 col-xl-3"
                        title="Pending Queue"
                        :value="(int) ($stats['pending_queue'] ?? 0)"
                        :subtitle="($stats['active_providers'] ?? 0) . ' provider aktif'"
                        :theme="($stats['pending_queue'] ?? 0) > 25 ? 'warning' : 'purple'"
                        icon="ni-layers" />
                </div>

                <!-- 5. Main Bento Analytics Row -->
                @php
                    $percent = $storageTotal > 0 ? min(100, (int) round(($storageUsed / $storageTotal) * 100)) : 0;
                    $freeBytes = max(0, $storageTotal - $storageUsed);
                    $quotaTone = $percent > 85 ? 'danger' : ($percent > 70 ? 'warning' : 'success');
                @endphp

                <div class="row g-4">
                    <!-- Left Column: Storage Quota Utilization & Health Summary -->
                    <div class="col-xl-5">
                        <div class="smc-card h-100">
                            <div class="card-inner border-bottom smc-hero-divider py-3 px-4">
                                <div class="d-flex align-items-center justify-content-between gap-2 flex-wrap">
                                    <div>
                                        <h5 class="smc-section-title">
                                            <span class="smc-section-icon"><em class="icon ni ni-pie-fill"></em></span>
                                            <span>Storage Utilization</span>
                                            <x-custom.tooltip-hint text="Persentase pemakaian ruang penyimpanan dibandingkan batas total kuota pada akun penyimpanan awan yang sedang dipilih." />
                                        </h5>
                                        <p class="text-soft fs-12px mb-0 mt-1">Kapasitas kuota &amp; status koneksi provider terpilih</p>
                                    </div>
                                    <x-custom.badge.live-status
                                        :status="$healthScore > 50 ? 'success' : 'warning'"
                                        theme="light"
                                        :label="'Score ' . $healthScore . '/100'"
                                        :pulse="$healthScore > 50"
                                        size="xs" />
                                </div>
                            </div>

                            <div class="card-inner p-4">
                                <div class="text-center py-2">
                                    <div class="display-4 fw-bolder text-{{ $quotaTone }}" style="font-variant-numeric: tabular-nums;">
                                        {{ $percent }}%
                                    </div>
                                    <span class="text-soft fs-12px">
                                        {{ $storageTotal > 0 ? 'Kapasitas kuota terpakai' : 'Kuota unlimited / belum dilaporkan provider' }}
                                    </span>
                                </div>

                                <div class="smc-meter-track my-3" style="height: 10px;">
                                    <div class="smc-meter-fill smc-meter-fill--{{ $quotaTone }}" style="width: {{ max(2, $percent) }}%;"></div>
                                </div>

                                <div class="row g-2.5 mt-2">
                                    <div class="col-4">
                                        <div class="smc-env-item text-center">
                                            <span class="smc-env-label">Terpakai</span>
                                            <div class="smc-env-value">{{ number_format($storageUsed / 1073741824, 2) }} GB</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="smc-env-item text-center">
                                            <span class="smc-env-label">Tersedia</span>
                                            <div class="smc-env-value text-success">{{ number_format($freeBytes / 1073741824, 2) }} GB</div>
                                        </div>
                                    </div>
                                    <div class="col-4">
                                        <div class="smc-env-item text-center">
                                            <span class="smc-env-label">Total Kuota</span>
                                            <div class="smc-env-value">{{ number_format($storageTotal / 1073741824, 2) }} GB</div>
                                        </div>
                                    </div>
                                </div>

                                <!-- Connected Providers Quick Matrix -->
                                @if (count($providers) > 0)
                                    <div class="mt-4 pt-3 border-top smc-hero-divider">
                                        <div class="d-flex align-items-center justify-content-between mb-2">
                                            <span class="fs-11px fw-bold text-uppercase text-soft tracking-wider">Koneksi Aktif ({{ count($providers) }})</span>
                                            <a href="{{ route('admin.system.storage.providers.index') }}" wire:navigate class="fs-12px fw-semibold text-primary">Kelola &rarr;</a>
                                        </div>
                                        <div class="d-flex flex-column gap-2">
                                            @foreach ($providers as $prov)
                                                <div class="smc-env-item d-flex align-items-center justify-content-between gap-2">
                                                    <div class="d-flex align-items-center gap-2 min-w-0">
                                                        <span class="badge badge-soft-indigo rounded-pill px-2 py-0.5 fs-10px">{{ $prov['driver'] }}</span>
                                                        <span class="fw-semibold fs-13px text-truncate">{{ $prov['name'] }}</span>
                                                        @if ($prov['is_default'])
                                                            <span class="badge badge-soft-emerald rounded-pill px-2 py-0.5 fs-10px">Default</span>
                                                        @endif
                                                    </div>
                                                    <div class="d-flex align-items-center gap-2 flex-shrink-0">
                                                        @if ($prov['latency'] !== null)
                                                            <span class="fs-11px text-soft font-monospace">{{ number_format((float) $prov['latency'], 0) }}ms</span>
                                                        @endif
                                                        <x-custom.badge.live-status
                                                            :status="$prov['is_healthy'] ? 'success' : 'danger'"
                                                            theme="light"
                                                            :label="$prov['status']"
                                                            :pulse="false"
                                                            size="xs" />
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    <!-- Right Column: Filterable Recent Upload Logs -->
                    <div class="col-xl-7">
                        <div class="smc-card h-100">
                            <div class="card-inner border-bottom smc-hero-divider py-3 px-4">
                                <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                    <div>
                                        <h5 class="smc-section-title">
                                            <span class="smc-section-icon"><em class="icon ni ni-list-thumb-fill"></em></span>
                                            <span>Recent Upload Logs</span>
                                            <x-custom.tooltip-hint text="Daftar pengiriman berkas terbaru ke penyimpanan awan beserta status keberhasilannya." />
                                        </h5>
                                        <p class="text-soft fs-12px mb-0 mt-1">Riwayat unggahan terbaru lintas provider cloud storage</p>
                                    </div>
                                    <a href="{{ route('admin.system.storage.queue.index') }}" wire:navigate
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Buka halaman pemantau antrean unggahan lengkap"
                                        class="btn btn-xs btn-outline-primary rounded-pill px-3 fw-semibold">
                                        <em class="icon ni ni-layers me-1"></em>View All Queue
                                    </a>
                                </div>
                            </div>

                            <div class="card-inner p-3 pb-0">
                                <x-custom.tabs.scrollable-nav id="cloudHealthUploadFilterTabs" :wrap-card="false" card-class="mb-0" wrapper-class="mb-3">
                                    <x-custom.tabs.tab-pill
                                        :active="$uploadStatusFilter === 'all'"
                                        icon="ni-grid-alt"
                                        title="Semua"
                                        :count="(int) ($stats['total_uploads'] ?? 0)"
                                        theme="primary"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Tampilkan seluruh riwayat unggahan berkas"
                                        wire:click="setUploadStatusFilter('all')"
                                        wireTarget="setUploadStatusFilter('all')" />
                                    <x-custom.tabs.tab-pill
                                        :active="$uploadStatusFilter === 'completed'"
                                        icon="ni-check-circle"
                                        icon-color="text-success"
                                        title="Selesai"
                                        :count="(int) ($stats['completed_uploads'] ?? 0)"
                                        theme="emerald"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Tampilkan berkas yang sudah berhasil tersimpan di cloud"
                                        wire:click="setUploadStatusFilter('completed')"
                                        wireTarget="setUploadStatusFilter('completed')" />
                                    <x-custom.tabs.tab-pill
                                        :active="$uploadStatusFilter === 'pending'"
                                        icon="ni-clock"
                                        icon-color="text-warning"
                                        title="Antrean"
                                        :count="(int) ($stats['pending_queue'] ?? 0)"
                                        theme="amber"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Tampilkan berkas yang sedang menunggu giliran diunggah"
                                        wire:click="setUploadStatusFilter('pending')"
                                        wireTarget="setUploadStatusFilter('pending')" />
                                    <x-custom.tabs.tab-pill
                                        :active="$uploadStatusFilter === 'failed'"
                                        icon="ni-alert-circle"
                                        icon-color="text-danger"
                                        title="Gagal"
                                        :count="(int) ($stats['failed_jobs'] ?? 0)"
                                        theme="rose"
                                        data-bs-toggle="tooltip"
                                        data-bs-placement="bottom"
                                        data-bs-title="Tampilkan unggahan yang gagal terkirim dan perlu dicoba ulang"
                                        wire:click="setUploadStatusFilter('failed')"
                                        wireTarget="setUploadStatusFilter('failed')" />
                                </x-custom.tabs.scrollable-nav>
                            </div>

                            <div class="position-relative">
                                <div wire:loading.delay.shortest wire:target="setUploadStatusFilter, selectConnection, refreshHealth" style="display: none;" class="table-micro-progress"></div>

                                <div class="table-responsive">
                                    <table class="table table-hover mb-0 align-middle">
                                        <thead class="user-table-head text-muted small text-uppercase">
                                            <tr>
                                                <th class="ps-4">Waktu</th>
                                                <th>Koneksi</th>
                                                <th>Remote Path</th>
                                                <th class="text-end pe-4">Status</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @forelse ($recentUploads as $upload)
                                                <tr>
                                                    <td class="ps-4 text-nowrap fs-12px text-soft">
                                                        {{ $upload->created_at?->format('H:i · d M') ?? '-' }}
                                                    </td>
                                                    <td>
                                                        <div class="fw-semibold fs-13px">{{ $upload->connection->name ?? 'System' }}</div>
                                                        @if ($upload->size_bytes)
                                                            <div class="fs-11px text-soft">{{ number_format(((int) $upload->size_bytes) / 1024, 1) }} KB</div>
                                                        @endif
                                                    </td>
                                                    <td class="font-monospace fs-12px">
                                                        <span class="d-inline-block text-truncate" style="max-width: 240px;" title="{{ $upload->remote_path ?: '-' }}">
                                                            {{ $upload->remote_path ?: '-' }}
                                                        </span>
                                                    </td>
                                                    <td class="text-end pe-4">
                                                        <x-custom.badge.live-status
                                                            :status="$upload->status === 'completed' ? 'success' : ($upload->status === 'failed' ? 'danger' : 'warning')"
                                                            theme="light"
                                                            :label="ucfirst((string) $upload->status)"
                                                            :pulse="$upload->status === 'pending'"
                                                            size="xs" />
                                                    </td>
                                                </tr>
                                            @empty
                                                <x-custom.table.empty-state
                                                    colspan="4"
                                                    icon="ni-cloud"
                                                    title="Belum Ada Riwayat Unggahan"
                                                    description="Tidak ada aktivitas unggahan cloud storage yang sesuai dengan filter status saat ini." />
                                            @endforelse
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>
