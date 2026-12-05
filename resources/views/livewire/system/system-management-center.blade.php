<div class="container-fluid smc-shell" @if ($readyToLoad) wire:poll.visible.30s="loadHealthStatus" @endif wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- 1. Executive Header -->
            <x-custom.table.executive-header
                theme="cyan"
                title="System Management Center"
                badge="SUPER-ADMIN"
                icon="ni-setting"
                tooltip="Pusat komando pemantauan kesehatan server, antrean latar belakang, pembersihan memori cache, dan pengaturan mode pemeliharaan sistem."
                description="Command cockpit real-time untuk telemetri server, kesehatan layanan infrastruktur, manajemen cache, dan kontrol maintenance mode.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        wire-click="loadHealthStatus"
                        loading-label="Memuat..."
                        variant="ghost"
                        icon="ni-reload"
                        label="Refresh"
                        tooltip="Perbarui data kondisi CPU, RAM, disk, dan layanan server sekarang" />
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.logs.index') }}"
                        wire:navigate
                        variant="primary"
                        icon="ni-file-text"
                        label="Log Viewer"
                        tooltip="Buka pembaca catatan aktivitas dan error teknis aplikasi" />
                </x-slot:actions>
                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        href="{{ route('admin.system.scheduler.index') }}"
                        wire:navigate
                        icon="ni-clock"
                        label="Scheduler Monitor" />
                    <x-custom.table.header-more-item
                        href="{{ route('admin.system.queue.index') }}"
                        wire:navigate
                        icon="ni-layers"
                        label="Queue Monitor" />
                    @if ($canManage)
                        <x-custom.table.header-more-item
                            wire-click="triggerClearCache('all')"
                            wire-target="triggerClearCache('all'), executeClearCache"
                            loading-label="Membersihkan..."
                            :danger="true"
                            icon="ni-trash"
                            label="Bersihkan Semua Cache" />
                    @endif
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            <!-- 2. System Status & Maintenance Command Hero -->
            <div class="nk-block mt-3">
                @if (app()->isDownForMaintenance())
                    <div class="smc-hero-card smc-hero-card--maintenance p-4">
                        <div class="d-flex align-items-center justify-content-between flex-column flex-lg-row gap-4">
                            <div class="d-flex align-items-start gap-3">
                                <div class="smc-hero-emblem smc-hero-emblem--down">
                                    <em class="icon ni ni-alert-fill"></em>
                                </div>
                                <div>
                                    <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                        <h4 class="text-white fw-bold mb-0">Maintenance Mode Aktif</h4>
                                        <x-custom.badge.live-status status="warning" theme="dark" label="HTTP 503" size="xs" />
                                        <x-custom.tooltip-hint light text="Halaman publik sedang ditutup sementara (kode 503). Pengunjung melihat pesan pemeliharaan, sedangkan admin tetap dapat masuk melalui Bypass URL." />
                                    </div>
                                    <p class="mb-0 text-white-50 fs-14px">
                                        Akses publik sedang ditangguhkan. Gunakan Bypass URL kriptografis di bawah ini agar sesi administrator tetap terhubung.
                                    </p>
                                    @if ($generatedBypassUrl !== '')
                                        <div class="mt-3 d-flex align-items-center gap-2 flex-wrap">
                                            <code class="px-3 py-1 rounded-pill bg-dark text-warning fs-12px border border-warning border-opacity-25">{{ $generatedBypassUrl }}</code>
                                            <a href="{{ $generatedBypassUrl }}" target="_blank"
                                                data-bs-toggle="tooltip"
                                                data-bs-title="Buka tautan khusus admin agar peramban Anda diberi izin melewati layar pemeliharaan"
                                                class="btn btn-xs btn-warning rounded-pill px-3 fw-semibold">
                                                <em class="icon ni ni-external me-1"></em>Buka Bypass URL
                                            </a>
                                        </div>
                                    @endif
                                </div>
                            </div>
                            @if ($canManage)
                                <div class="flex-shrink-0">
                                    <button type="button"
                                        wire:click="disableMaintenance"
                                        wire:loading.attr="disabled"
                                        wire:target="disableMaintenance"
                                        class="btn btn-success btn-lg rounded-pill fw-bold px-4 shadow-sm">
                                        <span wire:loading.remove wire:target="disableMaintenance">
                                            <em class="icon ni ni-check-circle-fill me-1"></em>Turn Live Now
                                        </span>
                                        <span wire:loading wire:target="disableMaintenance" style="display: none;">
                                            <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Mengaktifkan...
                                        </span>
                                    </button>
                                </div>
                            @endif
                        </div>
                    </div>
                @else
                    <div class="smc-hero-card p-4">
                        <div class="row g-4 align-items-center">
                            <div class="{{ $canManage ? 'col-lg-5' : 'col-12' }}">
                                <div class="d-flex align-items-start gap-3">
                                    <div class="smc-hero-emblem smc-hero-emblem--live">
                                        <em class="icon ni ni-check-circle-fill"></em>
                                    </div>
                                    <div class="flex-grow-1">
                                        <div class="d-flex align-items-center gap-2 flex-wrap mb-1">
                                            <h4 class="mb-0 fw-bold text-dark">System is Live</h4>
                                            <x-custom.badge.live-status status="success" theme="light" label="Online" size="xs" />
                                        </div>
                                        <p class="text-soft mb-2 fs-13px lh-base">
                                            Seluruh layanan inti beroperasi normal. Aktivasi Maintenance Mode dilindungi autentikasi Sudo Mode 10 menit.
                                        </p>
                                        <div class="d-flex align-items-center gap-2 flex-wrap">
                                            <span class="smc-meta-chip">
                                                <em class="icon ni ni-shield-check text-success"></em>
                                                Sudo Protected
                                                <x-custom.tooltip-hint text="Sudo Mode meminta konfirmasi ulang kata sandi akun Anda sebelum menjalankan tindakan berisiko tinggi (berlaku selama 10 menit)." />
                                            </span>
                                            <span class="smc-meta-chip">
                                                <em class="icon ni ni-code text-primary"></em>
                                                PHP {{ PHP_VERSION }}
                                            </span>
                                            <span class="smc-meta-chip">
                                                <em class="icon ni ni-layers text-info"></em>
                                                Laravel {{ app()->version() }}
                                            </span>
                                        </div>
                                    </div>
                                </div>
                            </div>

                            @if ($canManage)
                                <div class="col-lg-7">
                                    <div class="smc-maintenance-panel">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
                                            <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1.5 fs-14px">
                                                <em class="icon ni ni-shield-alert text-warning"></em>
                                                Kontrol Maintenance Mode
                                                <x-custom.tooltip-hint text="Menutup sementara akses pengunjung umum saat perbaikan berlangsung. Admin tetap dapat masuk menggunakan Bypass URL rahasia." />
                                            </h6>
                                            <span class="fs-11px text-soft d-inline-flex align-items-center gap-1">
                                                <em class="icon ni ni-lock"></em>Bypass URL dibuat otomatis
                                            </span>
                                        </div>
                                        <form wire:submit.prevent="triggerEnableMaintenance" class="row g-2 align-items-end">
                                            <div class="col-sm-6 col-xl-5">
                                                <label class="form-label text-soft fs-12px fw-semibold mb-1" for="maintenanceMessage">Pesan Kustom</label>
                                                <input type="text" class="form-control smc-input" id="maintenanceMessage"
                                                    wire:model="maintenanceMessage"
                                                    placeholder="Under maintenance...">
                                            </div>
                                            <div class="col-sm-6 col-xl-4">
                                                <label class="form-label text-soft fs-12px fw-semibold mb-1 d-inline-flex align-items-center gap-1" for="maintenanceSecret">
                                                    <span>Bypass Token</span>
                                                    <x-custom.tooltip-hint text="Kode rahasia URL agar admin tetap bisa membuka aplikasi saat mode perawatan aktif. Kosongkan agar dibuatkan otomatis secara acak." />
                                                </label>
                                                <input type="text" class="form-control smc-input" id="maintenanceSecret"
                                                    wire:model="maintenanceSecret"
                                                    placeholder="Auto-generate aman">
                                            </div>
                                            <div class="col-12 col-xl-3">
                                                <button type="submit"
                                                    wire:loading.attr="disabled"
                                                    wire:target="triggerEnableMaintenance, enableMaintenance"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Aktifkan mode pemeliharaan dan tangguhkan sementara akses pengunjung umum"
                                                    class="btn btn-warning w-100 rounded-3 fw-bold">
                                                    <span wire:loading.remove wire:target="triggerEnableMaintenance, enableMaintenance">
                                                        <em class="icon ni ni-power me-1"></em>Put Down
                                                    </span>
                                                    <span wire:loading wire:target="triggerEnableMaintenance, enableMaintenance" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                                    </span>
                                                </button>
                                            </div>
                                        </form>
                                    </div>
                                </div>
                            @endif
                        </div>
                    </div>
                @endif
            </div>

            @if (! $readyToLoad)
                <div class="mt-4">
                    <x-custom.shimmer.metric-cards :count="4" />
                </div>
            @else
                <!-- Active System Alerts -->
                @if (count($alerts) > 0)
                    <div class="nk-block mt-4">
                        @foreach ($alerts as $alert)
                            <div class="alert alert-{{ $alert['type'] }} alert-icon rounded-4 shadow-xs border-0 mb-2">
                                <em class="icon ni ni-alert-circle"></em>
                                <strong>Peringatan Sistem!</strong> {{ $alert['message'] }}
                            </div>
                        @endforeach
                    </div>
                @endif

                <!-- 3. Real-Time Server Telemetry Deck -->
                @php
                    $cpu = (int) ($serverMetrics['cpu'] ?? 0);
                    $cpuTone = $cpu > 85 ? 'danger' : ($cpu > 60 ? 'warning' : 'success');
                    $cpuState = $cpu > 85 ? 'Critical' : ($cpu > 60 ? 'Elevated' : 'Optimal');

                    $ram = $serverMetrics['ram'] ?? null;
                    $ramPercent = $ram !== null ? (int) $ram : 0;
                    $ramLabel = $serverMetrics['ram_label'] ?? 'N/A';
                    $ramTone = $ram === null ? 'info' : ($ram > 85 ? 'danger' : ($ram > 60 ? 'warning' : 'info'));
                    $ramState = $ram === null ? 'N/A' : ($ram > 85 ? 'Critical' : ($ram > 60 ? 'Moderate' : 'Healthy'));

                    $disk = (int) ($serverMetrics['disk'] ?? 0);
                    $diskTone = $disk > 90 ? 'danger' : ($disk > 75 ? 'warning' : 'primary');
                    $diskState = $disk > 90 ? 'Almost Full' : ($disk > 75 ? 'Warning' : 'Available');
                @endphp

                <div class="nk-block mt-4">
                    <div class="smc-section-header">
                        <h5 class="smc-section-title">
                            <span class="smc-section-icon"><em class="icon ni ni-activity-round"></em></span>
                            Telemetri Server Riil
                        </h5>
                        <div class="smc-uptime-pill">
                            <em class="icon ni ni-clock text-primary"></em>
                            <span>Server Uptime:</span>
                            <strong>{{ $serverMetrics['uptime'] ?? 'N/A' }}</strong>
                        </div>
                    </div>

                    <div class="row g-3">
                        <!-- CPU Telemetry -->
                        <div class="col-md-4">
                            <div class="smc-telemetry-card">
                                <div class="d-flex align-items-start justify-content-between gap-3">
                                    <div>
                                        <span class="fs-11px fw-bold text-uppercase text-soft tracking-wider d-block mb-1">CPU Load</span>
                                        <div class="smc-telemetry-value">{{ $cpu }}%</div>
                                    </div>
                                    <div class="smc-telemetry-icon smc-telemetry-icon--{{ $cpuTone }}">
                                        <em class="icon ni ni-cpu"></em>
                                    </div>
                                </div>
                                <div class="smc-meter-track">
                                    <div class="smc-meter-fill smc-meter-fill--{{ $cpuTone }}" style="width: {{ min(100, max(2, $cpu)) }}%;"></div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="fs-12px text-soft">1m Load Avg: <strong class="text-dark">{{ number_format((float) ($serverMetrics['load_1m'] ?? 0), 2) }}</strong></span>
                                    <x-custom.badge.live-status :status="$cpuTone" theme="light" :label="$cpuState" :pulse="$cpu > 85" size="xs" />
                                </div>
                            </div>
                        </div>

                        <!-- RAM Telemetry -->
                        <div class="col-md-4">
                            <div class="smc-telemetry-card">
                                <div class="d-flex align-items-start justify-content-between gap-3">
                                    <div>
                                        <span class="fs-11px fw-bold text-uppercase text-soft tracking-wider d-block mb-1">RAM Usage</span>
                                        <div class="smc-telemetry-value">{{ $ram !== null ? $ram . '%' : 'N/A' }}</div>
                                    </div>
                                    <div class="smc-telemetry-icon smc-telemetry-icon--{{ $ramTone }}">
                                        <em class="icon ni ni-monitor"></em>
                                    </div>
                                </div>
                                <div class="smc-meter-track">
                                    <div class="smc-meter-fill smc-meter-fill--{{ $ramTone }}" style="width: {{ $ram !== null ? min(100, max(2, $ramPercent)) : 0 }}%;"></div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="fs-12px text-soft text-truncate">{{ $ramLabel }}</span>
                                    <x-custom.badge.live-status :status="$ramTone" theme="light" :label="$ramState" :pulse="$ram !== null && $ram > 85" size="xs" />
                                </div>
                            </div>
                        </div>

                        <!-- Disk Telemetry -->
                        <div class="col-md-4">
                            <div class="smc-telemetry-card">
                                <div class="d-flex align-items-start justify-content-between gap-3">
                                    <div>
                                        <span class="fs-11px fw-bold text-uppercase text-soft tracking-wider d-block mb-1">Disk Usage</span>
                                        <div class="smc-telemetry-value">{{ $disk }}%</div>
                                    </div>
                                    <div class="smc-telemetry-icon smc-telemetry-icon--{{ $diskTone }}">
                                        <em class="icon ni ni-hard-drive"></em>
                                    </div>
                                </div>
                                <div class="smc-meter-track">
                                    <div class="smc-meter-fill smc-meter-fill--{{ $diskTone }}" style="width: {{ min(100, max(2, $disk)) }}%;"></div>
                                </div>
                                <div class="d-flex align-items-center justify-content-between gap-2">
                                    <span class="fs-12px text-soft"><strong class="text-dark">{{ $serverMetrics['disk_used_gb'] ?? 0 }}</strong> / {{ $serverMetrics['disk_total_gb'] ?? 0 }} GB</span>
                                    <x-custom.badge.live-status :status="$diskTone" theme="light" :label="$diskState" :pulse="$disk > 90" size="xs" />
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 4. Infrastructure Services Matrix -->
                @php
                    $serviceCards = [
                        [
                            'title' => 'Database (' . strtoupper((string) ($services['database']['driver'] ?? 'DB')) . ')',
                            'icon' => 'ni-db',
                            'color' => $services['database']['color'] ?? 'secondary',
                            'status' => $services['database']['status'] ?? 'UNKNOWN',
                            'meta' => 'Conn: ' . ($services['database']['connections'] ?? 0) . (($services['database']['latency_ms'] ?? null) !== null ? ' · ' . $services['database']['latency_ms'] . 'ms' : ''),
                            'hint' => 'Penyimpanan data utama sistem beserta jumlah sambungan aktif dan kecepatan respons database.',
                        ],
                        [
                            'title' => 'Redis Cache',
                            'icon' => 'ni-server',
                            'color' => $services['redis']['color'] ?? 'secondary',
                            'status' => $services['redis']['status'] ?? 'UNKNOWN',
                            'meta' => 'Mem: ' . ($services['redis']['memory'] ?? 'N/A'),
                            'hint' => 'Penyimpanan memori cepat untuk mempercepat pemuatan halaman, sesi login, dan antrean kerja.',
                        ],
                        [
                            'title' => 'Queue Worker',
                            'icon' => 'ni-layers',
                            'color' => $services['queue']['color'] ?? 'secondary',
                            'status' => $services['queue']['status'] ?? 'UNKNOWN',
                            'meta' => 'Pending: ' . ($services['queue']['pending'] ?? 0) . ' · Failed: ' . ($services['queue']['failed'] ?? 0),
                            'hint' => 'Mesin pekerja latar belakang yang memproses tugas berat (email, WhatsApp, impor/ekspor) tanpa membuat pengguna menunggu.',
                        ],
                        [
                            'title' => 'Scheduler',
                            'icon' => 'ni-clock',
                            'color' => $services['cron']['color'] ?? 'secondary',
                            'status' => $services['cron']['status'] ?? 'UNKNOWN',
                            'meta' => (string) ($services['cron']['last_run'] ?? 'N/A'),
                            'hint' => 'Pengatur jadwal otomatis (Cron) yang menjalankan tugas berkala seperti pembersihan berkas usang dan cadangan harian.',
                        ],
                        [
                            'title' => 'Backup',
                            'icon' => 'ni-hard-drive',
                            'color' => $services['backup']['color'] ?? 'secondary',
                            'status' => $services['backup']['status'] ?? 'UNKNOWN',
                            'meta' => (string) ($services['backup']['latest'] ?? 'N/A'),
                            'hint' => 'Kondisi arsip cadangan data terakhir untuk perlindungan jika terjadi gangguan darurat.',
                        ],
                        [
                            'title' => 'Transport',
                            'icon' => 'ni-shield-check',
                            'color' => $services['ssl']['color'] ?? 'secondary',
                            'status' => $services['ssl']['scheme'] ?? 'HTTP',
                            'meta' => (string) ($services['nginx']['sapi'] ?? PHP_SAPI),
                            'hint' => 'Jalur protokol jaringan dan enkripsi SSL/HTTPS yang mengamankan lalu lintas data pengguna.',
                        ],
                    ];
                @endphp

                <div class="nk-block mt-4">
                    <div class="smc-section-header">
                        <h5 class="smc-section-title">
                            <span class="smc-section-icon"><em class="icon ni ni-grid-alt"></em></span>
                            Status Layanan Infrastruktur
                        </h5>
                        <span class="fs-12px text-soft">Auto-refresh setiap 30 detik</span>
                    </div>

                    <div class="row g-3">
                        @foreach ($serviceCards as $svc)
                            <div class="col-6 col-md-4 col-xl-2">
                                <div class="smc-service-card smc-service-card--{{ $svc['color'] }}">
                                    <div class="smc-service-icon bg-{{ $svc['color'] }}-dim text-{{ $svc['color'] }}">
                                        <em class="icon ni {{ $svc['icon'] }}"></em>
                                    </div>
                                    <h6 class="fs-13px fw-bold text-dark mb-2 d-inline-flex align-items-center justify-content-center gap-1">
                                        <span>{{ $svc['title'] }}</span>
                                        <x-custom.tooltip-hint :text="$svc['hint']" />
                                    </h6>
                                    <x-custom.badge.live-status
                                        :color="$svc['color']"
                                        theme="light"
                                        :label="$svc['status']"
                                        :pulse="in_array($svc['color'], ['success', 'danger'], true)"
                                        size="xs" />
                                    <div class="smc-service-meta text-truncate" title="{{ $svc['meta'] }}">
                                        {{ $svc['meta'] }}
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                </div>

                <!-- 5. Operations & Environment Bento Row -->
                <div class="nk-block mt-4">
                    <div class="row g-4">
                        @if ($canManage)
                            <!-- Optimization & Cache Deck -->
                            <div class="col-xl-7">
                                <div class="smc-card h-100">
                                    <div class="card-inner border-bottom smc-hero-divider py-3 px-4">
                                        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2">
                                            <div>
                                                <h5 class="smc-section-title">
                                                    <span class="smc-section-icon"><em class="icon ni ni-spark"></em></span>
                                                    Optimization &amp; Caches
                                                </h5>
                                                <p class="text-soft fs-12px mb-0 mt-1">Bersihkan cache untuk memastikan perubahan konfigurasi termuat sempurna.</p>
                                            </div>
                                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                                <button type="button"
                                                    wire:click="restartQueue"
                                                    wire:loading.attr="disabled"
                                                    wire:target="restartQueue, executeRestartQueue"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Kirim sinyal muat ulang aman ke pekerja antrean (Queue Worker) agar membaca kode atau pengaturan terbaru"
                                                    class="btn btn-xs btn-outline-info rounded-pill px-3 fw-semibold">
                                                    <span wire:loading.remove wire:target="restartQueue, executeRestartQueue">
                                                        <em class="icon ni ni-reload me-1"></em>Restart Queue
                                                    </span>
                                                    <span wire:loading wire:target="restartQueue, executeRestartQueue" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                                    </span>
                                                </button>
                                                <button type="button"
                                                    wire:click="triggerClearCache('all')"
                                                    wire:loading.attr="disabled"
                                                    wire:target="triggerClearCache('all'), executeClearCache"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Hapus seluruh cache aplikasi, konfigurasi, rute, dan tampilan sekaligus"
                                                    class="btn btn-xs btn-outline-danger rounded-pill px-3 fw-semibold">
                                                    <span wire:loading.remove wire:target="triggerClearCache('all'), executeClearCache">
                                                        <em class="icon ni ni-trash me-1"></em>Clear All
                                                    </span>
                                                    <span wire:loading wire:target="triggerClearCache('all'), executeClearCache" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                                    </span>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                    <div class="card-inner p-4">
                                        <div class="row g-3">
                                            @foreach ([
                                                ['type' => 'app', 'title' => 'App Cache', 'desc' => 'Cache aplikasi (Redis / Database / File).', 'btn' => 'btn-primary', 'icon' => 'ni-box', 'grad' => 'bg-grad-primary', 'btnText' => 'Clear App Cache'],
                                                ['type' => 'config', 'title' => 'Config Cache', 'desc' => 'Cache file konfigurasi & environment.', 'btn' => 'btn-info', 'icon' => 'ni-setting', 'grad' => 'bg-grad-info', 'btnText' => 'Clear Config'],
                                                ['type' => 'route', 'title' => 'Route Cache', 'desc' => 'Cache definisi rute web & API.', 'btn' => 'btn-warning', 'icon' => 'ni-link', 'grad' => 'bg-grad-warning', 'btnText' => 'Clear Routes'],
                                                ['type' => 'view', 'title' => 'View Cache', 'desc' => 'File template Blade terkompilasi.', 'btn' => 'btn-indigo', 'icon' => 'ni-monitor', 'grad' => 'bg-grad-indigo', 'btnText' => 'Clear Views'],
                                            ] as $cacheCard)
                                                <div class="col-sm-6">
                                                    <div class="smc-cache-tile">
                                                        <div class="d-flex align-items-center gap-3">
                                                            <div class="smc-cache-icon {{ $cacheCard['grad'] }}">
                                                                <em class="icon ni {{ $cacheCard['icon'] }}"></em>
                                                            </div>
                                                            <div>
                                                                <h6 class="fs-14px fw-bold text-dark mb-0">{{ $cacheCard['title'] }}</h6>
                                                                <p class="text-soft fs-12px mb-0">{{ $cacheCard['desc'] }}</p>
                                                            </div>
                                                        </div>
                                                        <button type="button"
                                                            wire:click="triggerClearCache('{{ $cacheCard['type'] }}')"
                                                            wire:loading.attr="disabled"
                                                            wire:target="triggerClearCache('{{ $cacheCard['type'] }}'), executeClearCache"
                                                            class="btn btn-sm {{ $cacheCard['btn'] }} w-100 mt-auto rounded-pill fw-semibold">
                                                            <span wire:loading.remove wire:target="triggerClearCache('{{ $cacheCard['type'] }}'), executeClearCache">
                                                                <em class="icon ni ni-trash me-1"></em>{{ $cacheCard['btnText'] }}
                                                            </span>
                                                            <span wire:loading wire:target="triggerClearCache('{{ $cacheCard['type'] }}'), executeClearCache" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                                            </span>
                                                        </button>
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    </div>
                                </div>
                            </div>
                        @endif

                        <!-- Environment Information -->
                        <div class="{{ $canManage ? 'col-xl-5' : 'col-12' }}">
                            <div class="smc-card h-100">
                                <div class="card-inner border-bottom smc-hero-divider py-3 px-4">
                                    <h5 class="smc-section-title">
                                        <span class="smc-section-icon"><em class="icon ni ni-cpu"></em></span>
                                        Runtime &amp; Environment
                                    </h5>
                                    <p class="text-soft fs-12px mb-0 mt-1">Spesifikasi runtime aktif aplikasi dan driver infrastruktur.</p>
                                </div>
                                <div class="card-inner p-4">
                                    <div class="row g-2.5">
                                        @foreach ($envInfo as $key => $value)
                                            <div class="col-6">
                                                <div class="smc-env-item">
                                                    <span class="smc-env-label">{{ $key }}</span>
                                                    <div class="smc-env-value">{{ $value }}</div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- 6. Quick Masked Log Tail Terminal -->
                <div class="nk-block mt-4">
                    <div class="smc-terminal-card">
                        <div class="smc-terminal-header">
                            <div class="d-flex align-items-center gap-3 flex-wrap">
                                <div class="d-flex gap-1.5">
                                    <span class="rounded-circle bg-danger d-inline-block" style="width: 10px; height: 10px;"></span>
                                    <span class="rounded-circle bg-warning d-inline-block" style="width: 10px; height: 10px;"></span>
                                    <span class="rounded-circle bg-success d-inline-block" style="width: 10px; height: 10px;"></span>
                                </div>
                                <div class="d-flex align-items-center gap-2 flex-wrap">
                                    <code class="text-white-50 fs-13px bg-transparent p-0">
                                        <em class="icon ni ni-terminal me-1 text-success"></em>storage/logs/laravel.log
                                    </code>
                                    <x-custom.badge.live-status status="info" theme="dark" label="Tail Ter-masking" :pulse="false" size="xs" />
                                    <x-custom.tooltip-hint light text="Cuplikan baris log terbaru dengan penyensoran otomatis terhadap kata sandi, kunci API, dan token rahasia." />
                                </div>
                            </div>
                            <div class="d-flex align-items-center gap-2 flex-wrap">
                                <div style="min-width: 165px;">
                                    <x-custom.forms.select2
                                        model="logLines"
                                        label="Jumlah Baris"
                                        :data="[
                                            ['value' => '50', 'label' => 'Last 50 lines'],
                                            ['value' => '100', 'label' => 'Last 100 lines'],
                                            ['value' => '250', 'label' => 'Last 250 lines'],
                                            ['value' => '500', 'label' => 'Last 500 lines'],
                                        ]"
                                        placeholder="Pilih Baris..."
                                        :allow-clear="false"
                                        :is-live="true" />
                                </div>
                                <button type="button"
                                    wire:click="refreshLog"
                                    wire:loading.attr="disabled"
                                    wire:target="refreshLog, logLines"
                                    class="btn btn-sm btn-icon btn-outline-light rounded-3"
                                    title="Refresh Log">
                                    <span wire:loading.remove wire:target="refreshLog, logLines"><em class="icon ni ni-reload"></em></span>
                                    <span wire:loading wire:target="refreshLog, logLines" style="display: none;">
                                        <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                    </span>
                                </button>
                                <a href="{{ route('admin.system.logs.index') }}" wire:navigate class="btn btn-sm btn-outline-info rounded-pill px-3 fw-semibold">
                                    <em class="icon ni ni-expand me-1"></em>Log Viewer
                                </a>
                            </div>
                        </div>

                        <div class="smc-terminal-body">
                            <pre class="smc-terminal-pre" wire:loading.class="opacity-50" wire:target="refreshLog, logLines">{{ $logContent ?: '> Log is empty. Awaiting new entries...' }}</pre>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <x-custom.job-progress-overlay />
</div>
