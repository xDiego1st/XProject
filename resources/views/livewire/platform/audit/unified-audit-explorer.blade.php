<div class="container-fluid" wire:init="loadDataInit" x-data="{ showFilters: @entangle('showFilters') }">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            {{-- Executive Header --}}
            <x-custom.table.executive-header
                theme="rose"
                status-label="HMAC-SHA256 Chained"
                title="Unified Audit & Activity Ledger"
                badge="Append-Only • HMAC Chained"
                icon="ni-shield-check"
                tooltip="Buku besar audit keamanan terpusat yang mencatat seluruh perubahan data, aktivitas login, dan pengaturan hak akses, serta dikunci dengan segel berantai HMAC-SHA256 anti-manipulasi."
                description="Jejak audit terpusat lintas stream (AUTH, IAM, SECURITY, DATA_DIFF, SENSITIVE_ACCESS, USER_ACTIVITY, SYSTEM, WORKFLOW) dengan integritas HMAC-SHA256.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        icon="ni-check-shield"
                        label="Verifikasi Integritas"
                        tooltip="Periksa keutuhan segel berantai kriptografi (HMAC Chain Integrity) untuk memastikan tidak ada catatan log yang dimanipulasi"
                        data-bs-title="Periksa keutuhan segel berantai kriptografi (HMAC Chain Integrity) untuk memastikan tidak ada catatan log yang dimanipulasi"
                        loadingLabel="Memverifikasi..."
                        variant="primary"
                        wireClick="verifyIntegrity"
                        wireTarget="verifyIntegrity" />
                </x-slot:actions>
                <x-slot:moreActions>
                    <x-custom.table.header-more-item
                        icon="ni-file-xls"
                        label="Export CSV (Asinkron & Aman Formula)"
                        loadingLabel="Menyiapkan Job..."
                        wireClick="exportAsync('csv')"
                        wireTarget="exportAsync('csv')" />
                    <x-custom.table.header-more-item
                        icon="ni-code"
                        label="Export JSONL (Asinkron)"
                        loadingLabel="Menyiapkan Job..."
                        wireClick="exportAsync('json')"
                        wireTarget="exportAsync('json')" />
                    <x-custom.table.header-more-item
                        icon="ni-reload"
                        label="Muat Ulang Ledger"
                        loadingLabel="Memuat..."
                        wireClick="$refresh"
                        wireTarget="$refresh" />
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            {{-- Integrity Banner if Verified --}}
            @if ($integritySummary !== null)
                <div class="alert {{ $integritySummary['valid'] ? 'alert-success' : 'alert-danger' }} alert-icon mb-3 rounded-3 shadow-sm border-0">
                    <em class="icon ni {{ $integritySummary['valid'] ? 'ni-check-circle' : 'ni-alert-circle' }}"></em>
                    @if ($integritySummary['valid'])
                        <strong>Rantai Integritas Valid:</strong> {{ number_format($integritySummary['count']) }} entri pada {{ $integritySummary['partitions_checked'] }} partisi terverifikasi utuh.
                    @else
                        <strong>Tampering Terdeteksi!</strong>
                        Partisi <code>{{ $integritySummary['corrupted_partition'] }}</code>,
                        Urutan <code>#{{ $integritySummary['corrupted_chain_seq'] }}</code>
                        ({{ $integritySummary['reason'] }}).
                    @endif
                </div>
            @endif

            {{-- Metric Cards Deck --}}
            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        title="Total Audit Ledger"
                        :value="$metrics['total']"
                        subtitle="Append-Only Records"
                        theme="primary"
                        icon="ni-layers" />
                    <x-custom.cards.metric-card
                        title="Aktivitas Hari Ini"
                        :value="$metrics['today']"
                        subtitle="Rentang SARGable Hari Ini"
                        theme="success"
                        icon="ni-activity" />
                    <x-custom.cards.metric-card
                        title="Alert & Anomali"
                        :value="$metrics['critical_or_warning']"
                        subtitle="Warning / Error / Critical"
                        theme="warning"
                        icon="ni-alert-circle" />
                    <x-custom.cards.metric-card
                        title="Terproteksi HMAC"
                        :value="$metrics['chained']"
                        subtitle="SHA-256 Partition Chain"
                        theme="indigo"
                        icon="ni-shield-star" />
                </div>
            @endif

            {{-- Scrollable Stream Tabs --}}
            @php
                $streamMeta = [
                    'ALL' => ['label' => 'Semua Stream', 'icon' => 'ni-grid-alt', 'theme' => 'primary', 'tip' => 'Tampilkan gabungan seluruh catatan audit dari semua jalur pencatatan'],
                    'AUTH' => ['label' => 'AUTH', 'icon' => 'ni-signin', 'theme' => 'indigo', 'tip' => 'Catatan masuk (login), keluar (logout), verifikasi 2FA, dan percobaan autentikasi'],
                    'IAM' => ['label' => 'IAM', 'icon' => 'ni-shield-check', 'theme' => 'purple', 'tip' => 'Catatan perubahan peran (role), izin hak akses, dan penugasan akun'],
                    'SECURITY' => ['label' => 'SECURITY', 'icon' => 'ni-lock', 'theme' => 'rose', 'tip' => 'Catatan kejadian keamanan, pemblokiran IP, dan peringatan ancaman'],
                    'DATA_DIFF' => ['label' => 'DATA_DIFF', 'icon' => 'ni-db', 'theme' => 'emerald', 'tip' => 'Catatan rincian perubahan isi data sebelum dan sesudah diedit'],
                    'SENSITIVE_ACCESS' => ['label' => 'SENSITIVE', 'icon' => 'ni-eye-off', 'theme' => 'amber', 'tip' => 'Catatan pembukaan atau pengunduhan dokumen dan data bersifat rahasia'],
                    'USER_ACTIVITY' => ['label' => 'ACTIVITY', 'icon' => 'ni-user-check', 'theme' => 'primary', 'tip' => 'Catatan aktivitas operasional pengguna sehari-hari di aplikasi'],
                    'SYSTEM' => ['label' => 'SYSTEM', 'icon' => 'ni-setting', 'theme' => 'cyan', 'tip' => 'Catatan pemeliharaan infrastruktur, backup, cache, dan tugas latar belakang'],
                    'WORKFLOW' => ['label' => 'WORKFLOW', 'icon' => 'ni-git-branch', 'theme' => 'purple', 'tip' => 'Catatan perpindahan tahapan persetujuan atau alur kerja layanan'],
                ];
            @endphp

            <x-custom.tabs.scrollable-nav>
                @foreach ($streams as $streamKey)
                    @php
                        $meta = $streamMeta[$streamKey] ?? ['label' => $streamKey, 'icon' => 'ni-dot', 'theme' => 'primary', 'tip' => 'Filter catatan audit berdasarkan jalur ' . $streamKey];
                    @endphp
                    <x-custom.tabs.tab-pill
                        :active="$activeStream === $streamKey"
                        :icon="$meta['icon']"
                        :title="$meta['label']"
                        :count="$metrics['stream_counts'][$streamKey] ?? 0"
                        :theme="$meta['theme']"
                        data-bs-toggle="tooltip"
                        data-bs-placement="bottom"
                        :data-bs-title="$meta['tip']"
                        wire:click="switchStream('{{ $streamKey }}')"
                        wireTarget="switchStream('{{ $streamKey }}')" />
                @endforeach
            </x-custom.tabs.scrollable-nav>

            {{-- Main Ledger Table Card --}}
            <x-custom.table.card :ready="$readyToLoad" :shimmerCols="7">
                <x-custom.table.toolbar
                    searchModel="textSearch"
                    searchPlaceholder="Cari aktor, modul, aksi, target, IP, atau Correlation ID..."
                    :filterActiveCount="$this->getActiveFilterCount()"
                    :perPage="$perPage"
                    :showOptions="$show"
                    :order="$order">
                    <x-slot:left>
                        <div class="d-flex align-items-center gap-2">
                            <span class="badge badge-soft-indigo rounded-pill px-2.5 py-1 fw-semibold">
                                Stream: {{ $activeStream }}
                            </span>
                            <span class="text-muted small d-none d-sm-inline">
                                {{ number_format($data->total()) }} entri ditemukan
                            </span>
                        </div>
                    </x-slot:left>
                </x-custom.table.toolbar>

                <div x-show="showFilters" style="display: none;" x-transition>
                    <x-custom.table.filter-panel
                        :filterFields="$this->filterFields()"
                        title="Filter Unified Audit Ledger"
                        icon="ni-filter-fill" />
                </div>

                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead class="audit-table-head user-table-head text-muted small text-uppercase fw-bold border-bottom">
                            <tr>
                                <th style="width: 170px;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Waktu (UTC)</span>
                                        <x-custom.tooltip-hint text="Stempel waktu kejadian dan nomor urut rantai integritas HMAC pada partisi bulanan." />
                                    </span>
                                </th>
                                <th style="width: 155px;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Stream &amp; Modul</span>
                                        <x-custom.tooltip-hint text="Kelompok jalur audit dan bagian modul tempat aktivitas ini tercatat." />
                                    </span>
                                </th>
                                <th style="width: 185px;">Aktor</th>
                                <th>Aksi &amp; Target</th>
                                <th style="width: 130px;">Severity</th>
                                <th style="width: 185px;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>IP &amp; Correlation</span>
                                        <x-custom.tooltip-hint text="Alamat IP pengakses beserta kode pelacak unik (Correlation ID) yang mengaitkan seluruh aktivitas dalam satu permintaan." />
                                    </span>
                                </th>
                                <th class="text-end pe-3" style="width: 85px;">
                                    <span class="d-inline-flex align-items-center gap-1">
                                        <span>Diff</span>
                                        <x-custom.tooltip-hint text="Lihat perbandingan nilai sebelum diubah (Before), sesudah diubah (After), dan segel HMAC Chain." />
                                    </span>
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($data as $log)
                                @php
                                    $sevColor = match (strtolower((string) $log->severity)) {
                                        'critical', 'error' => 'danger',
                                        'warning' => 'warning',
                                        'notice' => 'info',
                                        default => 'success',
                                    };
                                @endphp
                                <tr class="user-row-item" wire:key="audit-row-{{ $log->id }}">
                                    <td>
                                        <div class="fw-semibold text-dark fs-13px">
                                            {{ $log->occurred_at ? $log->occurred_at->format('d M Y') : '-' }}
                                        </div>
                                        <div class="text-muted small">
                                            <em class="icon ni ni-clock me-1"></em>{{ $log->occurred_at ? $log->occurred_at->format('H:i:s') : '-' }}
                                        </div>
                                        @if ($log->chain_seq)
                                            <span class="badge audit-pill-badge font-monospace fs-10px mt-1">
                                                {{ $log->partition_key }} #{{ $log->chain_seq }}
                                            </span>
                                        @endif
                                    </td>
                                    <td>
                                        <div class="mb-1">
                                            <x-custom.badge.live-status
                                                theme="light"
                                                size="xs"
                                                :dot="false"
                                                status="indigo"
                                                :label="$log->stream" />
                                        </div>
                                        <div class="text-muted fs-11px font-monospace">{{ $log->module }}</div>
                                    </td>
                                    <td>
                                        <div class="d-flex align-items-center gap-2">
                                            <div class="user-avatar xs bg-primary-dim text-primary fw-bold flex-shrink-0">
                                                <span>{{ strtoupper(substr($log->actor_name ?? 'S', 0, 2)) }}</span>
                                            </div>
                                            <div class="min-w-0">
                                                <div class="fw-bold text-dark fs-13px text-truncate">{{ $log->actor_name ?? 'System' }}</div>
                                                <span class="text-muted fs-11px">{{ $log->actor_role ?? 'system' }}</span>
                                            </div>
                                        </div>
                                    </td>
                                    <td>
                                        <div class="fw-semibold text-dark font-monospace fs-12px">{{ $log->action }}</div>
                                        @if ($log->subject_label || $log->subject_type)
                                            <div class="text-muted fs-11px text-truncate" style="max-width: 280px;">
                                                {{ $log->subject_label ?? class_basename((string) $log->subject_type) }}
                                                @if ($log->subject_id)
                                                    <span class="font-monospace">#{{ $log->subject_id }}</span>
                                                @endif
                                            </div>
                                        @endif
                                    </td>
                                    <td>
                                        <x-custom.badge.live-status
                                            theme="light"
                                            size="xs"
                                            :pulse="strtolower((string) $log->severity) === 'critical'"
                                            :status="$sevColor"
                                            :label="strtoupper((string) $log->severity)" />
                                    </td>
                                    <td>
                                        <div class="badge audit-pill-badge font-monospace border fs-11px mb-1">
                                            {{ $log->ip_address ?: '-' }}
                                        </div>
                                        @if ($log->correlation_id)
                                            <div class="text-muted font-monospace fs-10px text-truncate" style="max-width: 165px;" title="{{ $log->correlation_id }}">
                                                cid: {{ $log->correlation_id }}
                                            </div>
                                        @endif
                                    </td>
                                    <td class="text-end pe-3">
                                        <button type="button"
                                            wire:click.prevent="viewDiff({{ $log->id }})"
                                            wire:loading.attr="disabled"
                                            wire:target="viewDiff({{ $log->id }})"
                                            class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                            data-bs-toggle="tooltip"
                                            data-bs-title="Buka rincian perbandingan Before/After, metadata konteks, dan segel HMAC Chain"
                                            title="Lihat Snapshot Before/After & Metadata">
                                            <span wire:loading.remove wire:target="viewDiff({{ $log->id }})">
                                                <em class="icon ni ni-eye"></em>
                                            </span>
                                            <span wire:loading wire:target="viewDiff({{ $log->id }})" style="display: none;">
                                                <span class="spinner-border spinner-border-sm" role="status" aria-hidden="true"></span>
                                            </span>
                                        </button>
                                    </td>
                                </tr>
                            @empty
                                <x-custom.table.empty-state
                                    colspan="7"
                                    icon="ni-shield-star"
                                    title="Belum Ada Catatan Audit"
                                    description="Tidak ada entri audit yang sesuai dengan stream atau filter pencarian aktif." />
                            @endforelse
                        </tbody>
                    </table>
                </div>

                <x-custom.table.pagination :paginator="$data" />
            </x-custom.table.card>
        </div>
    </div>

    {{-- Before / After Diff Modal --}}
    @if ($showDiffModal && $selectedLog)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.68); z-index: 1055; backdrop-filter: blur(4px);">
            <div class="modal-dialog modal-xl modal-dialog-centered modal-dialog-scrollable" role="document">
                <div class="modal-content shadow-lg border-0 rounded-4">
                    <div class="modal-header audit-modal-header border-bottom px-4 py-3">
                        <div class="d-flex align-items-center gap-3">
                            <div class="stat-icon-wrap bg-grad-primary text-white rounded-circle d-inline-flex align-items-center justify-content-center" style="width: 44px; height: 44px;">
                                <em class="icon ni ni-shield-check fs-20px"></em>
                            </div>
                            <div>
                                <h5 class="modal-title fw-bold mb-0">
                                    Audit Entry <span class="text-primary font-monospace">#{{ $selectedLog->id }}</span>
                                </h5>
                                <div class="text-muted fs-12px">
                                    Stream: <strong>{{ $selectedLog->stream }}</strong> • Action: <code>{{ $selectedLog->action }}</code>
                                </div>
                            </div>
                        </div>
                        <button type="button" class="btn-close" wire:click.prevent="closeDiffModal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4 audit-modal-body">
                        <div class="card card-bordered audit-modal-card rounded-3 mb-4">
                            <div class="card-inner p-3">
                                <div class="row g-3 fs-13px">
                                    <div class="col-md-4">
                                        <div class="text-muted fs-11px">Aktor</div>
                                        <div class="fw-bold text-dark">{{ $selectedLog->actor_name ?? 'System' }} ({{ $selectedLog->actor_role ?? 'system' }})</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-muted fs-11px">Correlation ID</div>
                                        <div class="font-monospace text-dark text-break">{{ $selectedLog->correlation_id ?? '-' }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-muted fs-11px">Waktu Kejadian</div>
                                        <div class="fw-semibold text-dark">{{ $selectedLog->occurred_at?->format('d M Y H:i:s') ?? '-' }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-muted fs-11px">Target</div>
                                        <div class="text-dark">{{ $selectedLog->subject_type ? class_basename($selectedLog->subject_type).' #'.$selectedLog->subject_id : '-' }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-muted fs-11px">Endpoint &amp; IP</div>
                                        <div class="font-monospace text-dark text-break">{{ $selectedLog->http_method ?? '' }} {{ $selectedLog->ip_address ?? '-' }}</div>
                                    </div>
                                    <div class="col-md-4">
                                        <div class="text-muted fs-11px d-inline-flex align-items-center gap-1">
                                            <span>HMAC Chain</span>
                                            <x-custom.tooltip-hint text="Segel kriptografi berantai (HMAC Chain Integrity): setiap catatan mengunci catatan sebelumnya sehingga pengubahan gelap di database langsung terdeteksi." />
                                        </div>
                                        <div class="font-monospace fs-11px text-dark text-truncate" title="{{ $selectedLog->row_hmac }}">
                                            {{ $selectedLog->partition_key }} #{{ $selectedLog->chain_seq }} • {{ $selectedLog->row_hmac ? substr($selectedLog->row_hmac, 0, 16).'...' : 'unchained' }}
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>

                        <div class="row g-3">
                            <div class="col-md-6">
                                <h6 class="fw-bold fs-13px mb-2">Before (Old Values)</h6>
                                <pre class="bg-dark text-white p-3 rounded-3 fs-12px mb-0" style="max-height: 280px; overflow-y: auto;"><code>{{ $diffOld !== [] ? json_encode($diffOld, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null' }}</code></pre>
                            </div>
                            <div class="col-md-6">
                                <h6 class="fw-bold fs-13px mb-2">After (New Values)</h6>
                                <pre class="bg-dark text-white p-3 rounded-3 fs-12px mb-0" style="max-height: 280px; overflow-y: auto;"><code>{{ $diffNew !== [] ? json_encode($diffNew, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : 'null' }}</code></pre>
                            </div>
                        </div>

                        @if (! empty($selectedLog->metadata))
                            <div class="mt-3">
                                <h6 class="fw-bold fs-13px mb-2">Metadata &amp; Context</h6>
                                <pre class="bg-dark text-white p-3 rounded-3 fs-12px mb-0" style="max-height: 220px; overflow-y: auto;"><code>{{ json_encode($selectedLog->metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</code></pre>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer audit-modal-footer border-top px-4 py-2.5">
                        <button type="button" class="btn btn-outline-secondary btn-sm rounded-pill px-4" wire:click.prevent="closeDiffModal">
                            Tutup
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <x-custom.job-progress-overlay />
</div>
