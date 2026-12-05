<div class="container-fluid" @if ($readyToLoad) wire:poll.visible.30s @else wire:init="loadDataInit" @endif>
    <div class="nk-content-inner">
        <div class="nk-content-body">

            <!-- Executive Header Block -->
            <x-custom.table.executive-header
                theme="cyan"
                title="Database Monitor"
                badge="{{ strtoupper($driverName) }}"
                icon="ni-db"
                tooltip="Pantau pemakaian ruang database, jumlah koneksi aktif, efisiensi cache memori, kueri lambat, dan ruang uji EXPLAIN aman."
                description="Pemantauan utilisasi koneksi, efisiensi cache, kueri lambat, serta sandbox EXPLAIN read-only lintas driver database."
            >
                <x-slot:actions>
                    @can('system.database.manage')
                        <x-custom.table.header-action-button
                            variant="primary"
                            icon="ni-camera"
                            label="Catat Snapshot"
                            loading-label="Mencatat..."
                            tooltip="Rekam potret kondisi database saat ini ke riwayat telemetri"
                            wire-click="captureSnapshotNow"
                        />
                    @endcan
                </x-slot:actions>
            </x-custom.table.executive-header>

            <!-- Metric Cards Deck -->
            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        title="Kapasitas Database"
                        :value="$dbSize['size_human'] ?? '0 B'"
                        :subtitle="'DB: ' . ($dbSize['name'] ?? '-')"
                        theme="primary"
                        icon="ni-hard-drive"
                    />
                    <x-custom.cards.metric-card
                        title="Koneksi Aktif"
                        :value="($connections['total'] ?? 0) . ' / ' . ($connections['max'] ?? 100)"
                        :subtitle="($connections['active'] ?? 0) . ' aktif · ' . ($connections['idle'] ?? 0) . ' idle'"
                        theme="success"
                        icon="ni-activity-round"
                    />
                    <x-custom.cards.metric-card
                        title="Cache Hit Ratio"
                        :value="($cacheHit ?? 0) . '%'"
                        :subtitle="($cacheHit ?? 0) >= 95 ? 'Optimal' : 'Perlu Evaluasi'"
                        :theme="($cacheHit ?? 0) >= 95 ? 'info' : 'warning'"
                        icon="ni-cpu"
                    />
                    <x-custom.cards.metric-card
                        title="Entitas Tabel"
                        :value="$dbInfo['total_tables'] ?? 0"
                        :subtitle="'Engine: ' . \Illuminate\Support\Str::limit($dbInfo['version'] ?? strtoupper($driverName), 22)"
                        theme="purple"
                        icon="ni-layers-fill"
                    />
                </div>
            @endif

            <!-- Scrollable Navigation Tabs -->
            <x-custom.tabs.scrollable-nav class="mb-3">
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'overview'"
                    icon="ni-dashboard"
                    title="Overview &amp; Snapshots"
                    theme="cyan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Ringkasan potret berkala kesehatan koneksi, cache, dan ukuran database"
                    wire:click="changeTab('overview')"
                    wireTarget="changeTab('overview')"
                />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'tables'"
                    icon="ni-table-view"
                    title="Statistik Tabel"
                    theme="cyan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Rincian ukuran tabel, jumlah baris, dan pembersihan tumpukan data usang (Bloat/Vacuum)"
                    wire:click="changeTab('tables')"
                    wireTarget="changeTab('tables')"
                />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'connections'"
                    icon="ni-network"
                    title="Koneksi Aktif"
                    theme="cyan"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Daftar sesi proses yang sedang tersambung ke database saat ini"
                    wire:click="changeTab('connections')"
                    wireTarget="changeTab('connections')"
                />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'slow_queries'"
                    icon="ni-clock"
                    title="Slow Queries"
                    theme="amber"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Daftar perintah pencarian database yang berjalan paling lambat dan perlu dioptimalkan"
                    wire:click="changeTab('slow_queries')"
                    wireTarget="changeTab('slow_queries')"
                />
                <x-custom.tabs.tab-pill
                    :active="$activeTab === 'explain'"
                    icon="ni-code"
                    title="EXPLAIN Sandbox"
                    theme="indigo"
                    data-bs-toggle="tooltip"
                    data-bs-placement="bottom"
                    data-bs-title="Ruang uji aman untuk memeriksa efisiensi index dan rencana eksekusi perintah SELECT"
                    wire:click="changeTab('explain')"
                    wireTarget="changeTab('explain')"
                />
                @if ($isPostgres)
                    <x-custom.tabs.tab-pill
                        :active="$activeTab === 'locks'"
                        icon="ni-lock"
                        title="PG Locks &amp; Vacuum"
                        chip="PG"
                        chipTheme="indigo"
                        theme="purple"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        data-bs-title="Pantau antrean transaksi PostgreSQL yang saling mengunci atau menunggu giliran"
                        wire:click="changeTab('locks')"
                        wireTarget="changeTab('locks')"
                    />
                @endif
            </x-custom.tabs.scrollable-nav>

            <!-- Tab Content Container -->
            <div class="position-relative">
                <div wire:loading.delay.shortest wire:target="changeTab" style="display: none;" class="table-micro-progress mb-2"></div>

                @if ($activeTab === 'overview')
                    <x-custom.table.card :ready="$readyToLoad" :shimmerRows="4" :shimmerCols="5">
                        <div class="card-inner border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h6 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                    <span>Riwayat Snapshot Telemetri Database</span>
                                    <x-custom.tooltip-hint text="Catatan berkala metrik kesehatan database agar lonjakan beban atau penurunan performa dapat dilacak dari waktu ke waktu." />
                                </h6>
                                <span class="text-muted small d-block">Mencatat metrik koneksi, deadlocks, dan rasio cache serta mengirim peringatan otomatis jika pool &gt; 85%.</span>
                            </div>
                            <div class="d-inline-flex align-items-center gap-1.5">
                                <x-custom.badge.live-status
                                    :status="$isSudoActive ? 'success' : 'warning'"
                                    theme="light"
                                    :label="$isSudoActive ? 'Sudo Mode Aktif (' . ceil($sudoRemainingSeconds / 60) . 'm)' : 'Sudo Mode Terkunci (10m)'"
                                />
                                <x-custom.tooltip-hint text="Sudo Mode mewajibkan konfirmasi ulang kata sandi sebelum memutus paksa koneksi atau menjalankan VACUUM (berlaku 10 menit)." />
                            </div>
                        </div>
                        <div class="card-inner p-0 table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head">
                                    <tr>
                                        <th>Waktu Capture</th>
                                        <th>Koneksi</th>
                                        <th class="text-center">Aktif / Maks</th>
                                        <th class="text-center">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Cache Hit</span>
                                                <x-custom.tooltip-hint text="Persentase data yang berhasil dibaca langsung dari memori RAM cepat tanpa harus membaca ulang piringan disk (ideal >= 95%)." />
                                            </span>
                                        </th>
                                        <th class="text-center">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Deadlocks</span>
                                                <x-custom.tooltip-hint text="Jumlah kejadian saat dua transaksi saling mengunci data yang sama hingga salah satunya dibatalkan otomatis." />
                                            </span>
                                        </th>
                                        <th class="text-end">Ukuran DB</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($recentSnapshots as $snap)
                                        <tr class="user-row-item" wire:key="snap-{{ $snap->id }}">
                                            <td class="fs-12px text-dark">{{ $snap->captured_at?->format('d M Y H:i:s') ?? '-' }}</td>
                                            <td><span class="badge bg-primary-dim text-primary">{{ $snap->connection_name }}</span></td>
                                            <td class="text-center font-monospace fs-12px">{{ $snap->active_connections }} / {{ $snap->max_connections }}</td>
                                            <td class="text-center font-monospace fs-12px">{{ $snap->cache_hit_ratio ?? 0 }}%</td>
                                            <td class="text-center">
                                                @if ($snap->deadlocks_count > 0)
                                                    <x-custom.badge.live-status status="danger" theme="light" :label="(string) $snap->deadlocks_count" />
                                                @else
                                                    <span class="text-muted font-monospace fs-12px">0</span>
                                                @endif
                                            </td>
                                            <td class="text-end font-monospace fs-12px">{{ number_format((int) $snap->database_size_bytes) }} B</td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="6"
                                            icon="ni-activity-round"
                                            title="Belum Ada Snapshot"
                                            description="Klik tombol Catat Snapshot di header untuk merekam snapshot telemetri pertama."
                                        />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-custom.table.card>
                @elseif ($activeTab === 'tables')
                    <livewire:system.database.table-database-statistics />
                @elseif ($activeTab === 'connections')
                    <x-custom.table.card :ready="$readyToLoad" :shimmerRows="5" :shimmerCols="6">
                        <div class="card-inner border-bottom py-3 d-flex align-items-center justify-content-between flex-wrap gap-2">
                            <div>
                                <h6 class="title text-dark fw-bold mb-0">Koneksi &amp; Proses Aktif ({{ strtoupper($driverName) }})</h6>
                                <span class="text-muted small">Semua cuplikan kueri telah disamarkan dari kredensial dan PII. Memutus koneksi memerlukan Sudo Mode 10 menit.</span>
                            </div>
                        </div>
                        <div class="card-inner p-0 table-responsive">
                            <table class="table table-hover align-middle mb-0" style="min-width: 780px;">
                                <thead class="user-table-head">
                                    <tr>
                                        <th width="90">PID</th>
                                        <th width="130">User / Host</th>
                                        <th width="130">Status</th>
                                        <th width="90" class="text-center">Durasi</th>
                                        <th>Query (Sanitized)</th>
                                        <th width="120" class="text-center">Aksi</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($activeProcessList as $proc)
                                        <tr class="user-row-item" wire:key="conn-{{ $proc['pid'] }}">
                                            <td class="font-monospace fw-bold text-dark">#{{ $proc['pid'] }}</td>
                                            <td>
                                                <div class="fw-semibold text-dark fs-12px">{{ $proc['username'] }}</div>
                                                <div class="text-soft fs-11px font-monospace">{{ $proc['client_addr'] }}</div>
                                            </td>
                                            <td>
                                                <x-custom.badge.live-status
                                                    :status="$proc['state'] === 'active' ? 'success' : 'warning'"
                                                    theme="light"
                                                    :label="$proc['state']"
                                                />
                                            </td>
                                            <td class="text-center font-monospace fs-12px">{{ $proc['duration_seconds'] }}s</td>
                                            <td><code class="fs-11px text-break">{{ \Illuminate\Support\Str::limit($proc['query'], 160) }}</code></td>
                                            <td class="text-center">
                                                @if ($driverName !== 'sqlite')
                                                    @can('system.database.manage')
                                                        <button type="button"
                                                            wire:click="requestKillConnection({{ (int) $proc['pid'] }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="requestKillConnection({{ (int) $proc['pid'] }})"
                                                            data-bs-toggle="tooltip"
                                                            data-bs-title="Putus paksa sambungan proses database yang macet ini (memerlukan Sudo Mode)"
                                                            title="Putus Koneksi"
                                                            aria-label="Putus Koneksi"
                                                            class="btn btn-xs btn-icon btn-outline-danger rounded-circle">
                                                            <span wire:loading.remove wire:target="requestKillConnection({{ (int) $proc['pid'] }})">
                                                                <em class="icon ni ni-cross-circle"></em>
                                                            </span>
                                                            <span wire:loading wire:target="requestKillConnection({{ (int) $proc['pid'] }})" style="display: none;">
                                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                                            </span>
                                                        </button>
                                                    @endcan
                                                @else
                                                    <span class="text-muted fs-11px">-</span>
                                                @endif
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="6" icon="ni-network" title="Tidak Ada Koneksi Aktif" />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-custom.table.card>
                @elseif ($activeTab === 'slow_queries')
                    <x-custom.table.card :ready="$readyToLoad" :shimmerRows="5" :shimmerCols="5">
                        <div class="card-inner border-bottom py-3">
                            <h6 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                <span>Log Kueri Lambat (PII Sanitized)</span>
                                <x-custom.tooltip-hint text="Daftar pola kueri SQL yang membutuhkan waktu eksekusi lama sehingga berpotensi memerlukan penambahan Index Database." />
                            </h6>
                            <span class="text-muted small d-block">Fingerprint SQL telah dinormalisasi dan literal sensitif disamarkan.</span>
                        </div>
                        <div class="card-inner p-0 table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head">
                                    <tr>
                                        <th>Fingerprint SQL</th>
                                        <th width="110" class="text-center">Calls</th>
                                        <th width="130" class="text-end">Mean (ms)</th>
                                        <th width="130" class="text-end">Max/Total (ms)</th>
                                        <th width="160">Terakhir Terlihat</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($slowQueries as $sq)
                                        <tr class="user-row-item" wire:key="sq-{{ $sq['query_hash'] }}">
                                            <td><code class="fs-11px text-break">{{ \Illuminate\Support\Str::limit($sq['sql_fingerprint'], 220) }}</code></td>
                                            <td class="text-center font-monospace fs-12px">{{ number_format((int) $sq['calls_count']) }}</td>
                                            <td class="text-end font-monospace fw-bold fs-12px">{{ number_format((float) $sq['mean_time_ms'], 2) }}</td>
                                            <td class="text-end font-monospace fs-12px">{{ number_format((float) $sq['duration_ms'], 2) }}</td>
                                            <td class="fs-12px text-soft">{{ $sq['last_seen_at'] ?? '-' }}</td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="5" icon="ni-clock" title="Belum Ada Kueri Lambat Tercatat" />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-custom.table.card>
                @elseif ($activeTab === 'explain')
                    <x-custom.table.card :ready="$readyToLoad">
                        <div class="card-inner border-bottom py-3">
                            <h6 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                <span>Sandbox EXPLAIN Read-Only</span>
                                <x-custom.tooltip-hint text="Alat analisis aman untuk memeriksa apakah suatu perintah SELECT sudah menggunakan Index Database atau masih membaca seluruh isi tabel (Seq Scan)." />
                            </h6>
                            <span class="text-muted small d-block">Validator AST hanya mengizinkan satu statement <code>SELECT</code> atau <code>WITH ... SELECT</code> di dalam transaksi <code>ROLLBACK</code> dan menyamarkan output PII.</span>
                        </div>
                        <div class="card-inner p-4">
                            <form wire:submit.prevent="runExplain">
                                <div class="mb-3">
                                    <label class="form-label fw-semibold small">Query SQL (Read-Only SELECT / WITH)</label>
                                    <textarea wire:model="explainSql" rows="4" class="form-control font-monospace fs-13px"
                                        placeholder="SELECT id, name FROM users LIMIT 10"></textarea>
                                </div>
                                <button type="submit"
                                    wire:loading.attr="disabled"
                                    wire:target="runExplain"
                                    class="btn btn-primary rounded-pill px-4 fw-semibold d-inline-flex align-items-center gap-1.5">
                                    <span wire:loading.remove wire:target="runExplain">
                                        <em class="icon ni ni-play-fill me-1"></em>Jalankan EXPLAIN Aman
                                    </span>
                                    <span wire:loading wire:target="runExplain" style="display: none;">
                                        <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Menganalisis...
                                    </span>
                                </button>
                            </form>

                            @if (is_array($explainResult))
                                <div class="mt-4">
                                    @if (! ($explainResult['ok'] ?? false))
                                        <div class="alert alert-danger rounded-3 mb-0">
                                            <strong>Ditolak / Gagal:</strong> {{ $explainResult['error'] ?? 'Query tidak valid.' }}
                                        </div>
                                    @else
                                        <div class="alert alert-success rounded-3 mb-2">
                                            <strong>EXPLAIN Berhasil (Transaksi di-ROLLBACK otomatis)</strong>
                                        </div>
                                        <pre class="p-3 rounded-3 border font-monospace fs-12px mb-0" style="max-height: 360px; overflow: auto;">{{ json_encode($explainResult['plan'], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                    @endif
                                </div>
                            @endif
                        </div>
                    </x-custom.table.card>
                @elseif ($activeTab === 'locks' && $isPostgres)
                    <x-custom.table.card :ready="$readyToLoad" :shimmerRows="4" :shimmerCols="5">
                        <div class="card-inner border-bottom py-3">
                            <h6 class="title text-dark fw-bold mb-0 d-inline-flex align-items-center gap-1">
                                <span>PostgreSQL Lock Contention &amp; Blocking Queries</span>
                                <x-custom.tooltip-hint text="Menunjukkan proses yang sedang tertahan karena baris datanya masih dikunci oleh transaksi lain yang belum selesai." />
                            </h6>
                            <span class="text-muted small d-block">Menampilkan relasi PID yang terblokir beserta PID pemegang lock (khusus PostgreSQL).</span>
                        </div>
                        <div class="card-inner p-0 table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head">
                                    <tr>
                                        <th>Blocked PID</th>
                                        <th>Blocked Query</th>
                                        <th>Blocking PID</th>
                                        <th>Blocking Query</th>
                                        <th class="text-center">Wait (s)</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($lockContentions as $lock)
                                        <tr class="user-row-item">
                                            <td class="font-monospace fw-bold text-danger">#{{ $lock['blocked_pid'] }}</td>
                                            <td><code class="fs-11px">{{ $lock['blocked_query'] }}</code></td>
                                            <td class="font-monospace fw-bold text-warning">#{{ $lock['blocking_pid'] }}</td>
                                            <td><code class="fs-11px">{{ $lock['blocking_query'] }}</code></td>
                                            <td class="text-center font-monospace">{{ $lock['wait_seconds'] }}s</td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="5" icon="ni-check-circle" title="Tidak Ada Lock Contention" description="Seluruh transaksi PostgreSQL berjalan lancar tanpa blocking lock." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </x-custom.table.card>
                @endif
            </div>

        </div>
    </div>

    <!-- Sudo Mode Modal for High-Risk DB Actions (Kill Connection / Vacuum) -->
    @if ($showSudoModal)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.55); z-index: 1060;">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header bg-warning text-dark py-3">
                        <h5 class="modal-title fs-15px fw-bold d-flex align-items-center gap-2">
                            <em class="icon ni ni-lock-alt"></em> Konfirmasi Sudo Mode (10 Menit)
                        </h5>
                        <button type="button" class="btn-close" wire:click="$set('showSudoModal', false)"></button>
                    </div>
                    <form wire:submit.prevent="confirmSudoAction">
                        <div class="modal-body p-4">
                            <p class="text-muted fs-13px mb-3">
                                Tindakan berisiko tinggi (<strong>{{ $sudoPendingAction === 'kill_connection' ? 'Putus Koneksi PID #' . $pendingKillPid : 'VACUUM Tabel ' . $pendingVacuumTable }}</strong>) memerlukan konfirmasi kata sandi aktif.
                            </p>
                            <div class="form-group">
                                <label class="form-label fw-semibold small">Kata Sandi Akun Anda</label>
                                <input type="password" wire:model="sudoPassword"
                                    class="form-control @error('sudoPassword') is-invalid @enderror"
                                    placeholder="Masukkan kata sandi..." autocomplete="current-password" required>
                                @error('sudoPassword')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                        </div>
                        <div class="modal-footer py-2">
                            <button type="button" class="btn btn-sm btn-outline-secondary rounded-pill px-3" wire:click="$set('showSudoModal', false)">Batal</button>
                            <button type="submit" wire:loading.attr="disabled" wire:target="confirmSudoAction"
                                class="btn btn-sm btn-warning rounded-pill px-3 fw-semibold d-inline-flex align-items-center gap-1">
                                <span wire:loading.remove wire:target="confirmSudoAction">Konfirmasi &amp; Eksekusi</span>
                                <span wire:loading wire:target="confirmSudoAction" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memproses...
                                </span>
                            </button>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    @endif
</div>

@if (method_exists($this, 'alertEvent'))
    <x-custom.job-progress-overlay />
@endif
