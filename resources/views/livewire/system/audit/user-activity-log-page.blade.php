<div class="nk-content-body" wire:init="loadDataInit">
    <x-custom.table.executive-header
        theme="rose"
        status-label="Append-Only Ledger"
        title="Log Aktivitas Pengguna"
        badge="Security Center"
        icon="ni-activity-round"
        tooltip="Buku catatan kronologis setiap tindakan pengguna di seluruh fitur aplikasi. Catatan bersifat permanen (tidak dapat diubah atau dihapus) untuk keperluan audit keamanan."
        description="Rekaman kronologis aktivitas terverifikasi per akun pengguna di seluruh modul (append-only ledger).">
        <x-slot:actions>
            <x-custom.table.header-action-button
                href="{{ route('admin.system.audit.index') }}"
                wire:navigate
                variant="ghost"
                icon="ni-shield-star"
                label="Pusat Audit Trail"
                tooltip="Buka halaman Unified Audit & Activity Ledger lintas seluruh modul"
                data-bs-title="Buka halaman Unified Audit & Activity Ledger lintas seluruh modul" />
        </x-slot:actions>
    </x-custom.table.executive-header>

    @if (! $readyToLoad)
        <x-custom.shimmer.metric-cards :count="4" />
        <x-custom.shimmer.table :rows="6" :columns="6" />
    @else
        {{-- Metric Cards --}}
        <div class="row g-3 mb-3">
            <x-custom.cards.metric-card
                col="col-6 col-xl-3"
                title="Total Aktivitas"
                :value="number_format($metrics['total'])"
                subtitle="Seluruh jejak akun"
                theme="primary"
                icon="ni-activity-round" />
            <x-custom.cards.metric-card
                col="col-6 col-xl-3"
                title="Aktivitas Hari Ini"
                :value="number_format($metrics['today'])"
                subtitle="Sejak 00:00 WIB"
                theme="info"
                icon="ni-clock" />
            <x-custom.cards.metric-card
                col="col-6 col-xl-3"
                title="Pengguna Aktif"
                :value="number_format($metrics['unique_actors'])"
                subtitle="Aktor unik tercatat"
                theme="success"
                icon="ni-users" />
            <x-custom.cards.metric-card
                col="col-6 col-xl-3"
                title="Warning / Critical"
                :value="number_format($metrics['warning_or_critical'])"
                subtitle="Perlu perhatian keamanan"
                theme="danger"
                icon="ni-alert-circle" />
        </div>

        {{-- Main Table Card --}}
        <div class="card card-bordered shadow-sm">
            <div class="card-inner border-bottom py-3">
                <div class="row g-2 align-items-end">
                    <div class="col-md-4">
                        <label class="form-label fs-11px text-muted text-uppercase fw-bold mb-1">Pencarian Cepat</label>
                        <div class="form-control-wrap">
                            <div class="form-icon form-icon-left"><em class="icon ni ni-search"></em></div>
                            <input type="text"
                                class="form-control"
                                wire:model.live.debounce.350ms="textSearch"
                                placeholder="Cari aksi, ringkasan, nama, email, IP...">
                        </div>
                    </div>
                    <div class="col-md-3">
                        <label class="form-label fs-11px text-muted text-uppercase fw-bold mb-1">Pengguna</label>
                        <x-custom.forms.select2
                            model="actorFilter"
                            label=""
                            placeholder="Semua Pengguna"
                            :allow-clear="true"
                            :data="$actorOptions" />
                    </div>
                    <div class="col-sm-6 col-md-2">
                        <label class="form-label fs-11px text-muted text-uppercase fw-bold mb-1">Stream</label>
                        <x-custom.forms.select2
                            model="streamFilter"
                            label=""
                            placeholder="Semua Stream"
                            :allow-clear="true"
                            :data="$streamOptions" />
                    </div>
                    <div class="col-sm-6 col-md-2">
                        <label class="form-label fs-11px text-muted text-uppercase fw-bold mb-1">Severity</label>
                        <x-custom.forms.select2
                            model="severityFilter"
                            label=""
                            placeholder="Semua Severity"
                            :allow-clear="true"
                            :data="$severityOptions" />
                    </div>
                    <div class="col-md-1 d-grid">
                        <button type="button"
                            class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center"
                            wire:click="resetFilters"
                            wire:loading.attr="disabled"
                            wire:target="resetFilters"
                            data-bs-toggle="tooltip"
                            data-bs-title="Bersihkan seluruh filter dan kata kunci pencarian"
                            title="Reset Filter">
                            <span wire:loading.remove wire:target="resetFilters"><em class="icon ni ni-reload"></em></span>
                            <span wire:loading wire:target="resetFilters" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                        </button>
                    </div>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light text-muted fs-11px text-uppercase">
                        <tr>
                            <th class="ps-3 py-2" width="150">Waktu</th>
                            <th class="py-2" width="210">Pengguna</th>
                            <th class="py-2" width="125">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Stream</span>
                                    <x-custom.tooltip-hint text="Kategori kelompok pencatatan aktivitas (contoh: AUTH untuk login, IAM untuk peran akses, atau USER_ACTIVITY untuk aktivitas harian)." />
                                </span>
                            </th>
                            <th class="py-2">Aktivitas &amp; Ringkasan</th>
                            <th class="py-2 text-center" width="120">
                                <span class="d-inline-flex align-items-center gap-1">
                                    <span>Severity</span>
                                    <x-custom.tooltip-hint text="Tingkat risiko kejadian: INFO (normal), WARNING (perlu perhatian), atau CRITICAL (sensitif/berisiko tinggi)." />
                                </span>
                            </th>
                            <th class="py-2 text-end pe-3" width="76">Detail</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($logs as $log)
                            @php
                                $sevStatus = match (strtoupper((string) $log->severity)) {
                                    'CRITICAL' => 'danger',
                                    'WARNING' => 'warning',
                                    default => 'info',
                                };
                            @endphp
                            <tr wire:key="user-act-log-{{ $log->id }}">
                                <td class="ps-3 py-2 text-nowrap">
                                    <div class="fs-12px fw-semibold">{{ $log->occurred_at?->format('d M Y') ?? '-' }}</div>
                                    <div class="fs-11px text-muted font-monospace">{{ $log->occurred_at?->format('H:i:s') ?? '-' }}</div>
                                </td>
                                <td class="py-2">
                                    <div class="fs-13px fw-semibold text-truncate" style="max-width: 200px;" title="{{ $log->actor_name }}">
                                        {{ $log->actor_name ?: 'User #' . $log->actor_id }}
                                    </div>
                                    <div class="fs-11px text-muted text-truncate font-monospace" style="max-width: 200px;">
                                        {{ $log->ip_address ?: '-' }}
                                    </div>
                                </td>
                                <td class="py-2">
                                    <span class="badge bg-primary-dim text-primary rounded-pill fs-10px px-2">{{ $log->stream }}</span>
                                </td>
                                <td class="py-2">
                                    <div class="fs-12px fw-bold font-monospace text-primary">{{ $log->action }}</div>
                                    <div class="fs-12px text-muted text-truncate" style="max-width: 420px;" title="{{ $log->summary }}">
                                        {{ $log->summary ?: '-' }}
                                    </div>
                                </td>
                                <td class="py-2 text-center">
                                    <x-custom.badge.live-status :status="$sevStatus" theme="light" :label="$log->severity" :pulse="$sevStatus === 'danger'" size="xs" />
                                </td>
                                <td class="py-2 text-end pe-3">
                                    <button type="button"
                                        class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                        wire:click="inspectLog({{ $log->id }})"
                                        wire:loading.attr="disabled"
                                        wire:target="inspectLog({{ $log->id }})"
                                        data-bs-toggle="tooltip"
                                        data-bs-title="Buka rincian lengkap aktivitas dan perubahan data"
                                        title="Inspeksi Detail Log">
                                        <span wire:loading.remove wire:target="inspectLog({{ $log->id }})"><em class="icon ni ni-eye"></em></span>
                                        <span wire:loading wire:target="inspectLog({{ $log->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                    </button>
                                </td>
                            </tr>
                        @empty
                            <x-custom.table.empty-state
                                colspan="6"
                                icon="ni-activity-round"
                                title="Belum Ada Log Aktivitas Pengguna"
                                description="Tidak ditemukan catatan aktivitas pengguna yang cocok dengan filter aktif." />
                        @endforelse
                    </tbody>
                </table>
            </div>

            <x-custom.table.pagination :paginator="$logs" />
        </div>
    @endif

    {{-- Detail Modal --}}
    @if ($showInspectModal && $selectedLog)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.58); z-index: 1070; backdrop-filter: blur(3px);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content web-settings-modal-content border-0 shadow-lg rounded-4">
                    <div class="modal-header web-settings-modal-header border-bottom py-3 px-4">
                        <div>
                            <h6 class="modal-title fw-bold mb-0">Detail Aktivitas Pengguna #{{ $selectedLog->id }}</h6>
                            <small class="text-muted font-monospace">{{ $selectedLog->action }} • {{ $selectedLog->occurred_at?->format('d M Y H:i:s') }}</small>
                        </div>
                        <button type="button" class="btn-close" wire:click="closeInspectModal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-2.5 mb-3 fs-12px">
                            <div class="col-sm-6">
                                <div class="text-muted">Pengguna</div>
                                <div class="fw-semibold">{{ $selectedLog->actor_name }} ({{ $selectedLog->actor_email ?: '-' }})</div>
                            </div>
                            <div class="col-sm-6">
                                <div class="text-muted">IP &amp; User Agent</div>
                                <div class="font-monospace">{{ $selectedLog->ip_address ?: '-' }}</div>
                            </div>
                            <div class="col-12">
                                <div class="text-muted">Ringkasan</div>
                                <div>{{ $selectedLog->summary ?: '-' }}</div>
                            </div>
                        </div>

                        @if (! empty($selectedLog->old_values) || ! empty($selectedLog->new_values))
                            <div class="row g-3">
                                <div class="col-md-6">
                                    <label class="form-label fs-11px fw-bold text-uppercase text-muted">Nilai Sebelumnya</label>
                                    <pre class="p-2.5 rounded-3 border web-settings-soft-panel fs-11px mb-0" style="max-height: 220px; overflow: auto;">{{ json_encode($selectedLog->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                                <div class="col-md-6">
                                    <label class="form-label fs-11px fw-bold text-uppercase text-muted">Nilai Baru</label>
                                    <pre class="p-2.5 rounded-3 border web-settings-soft-panel fs-11px mb-0" style="max-height: 220px; overflow: auto;">{{ json_encode($selectedLog->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                                </div>
                            </div>
                        @endif
                    </div>
                    <div class="modal-footer web-settings-modal-header border-top py-2.5 px-4">
                        <button type="button" class="btn btn-sm btn-primary" wire:click="closeInspectModal">Tutup</button>
                    </div>
                </div>
            </div>
        </div>
    @endif
</div>
