<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">
            @include('livewire.system.iam.partials.iam-styles')

            <x-custom.table.executive-header
                theme="emerald"
                title="Audit Log IAM"
                badge="IAM CENTER • APPEND-ONLY"
                icon="ni-history"
                tooltip="Buku catatan keamanan permanen (append-only) yang merekam siapa mengubah peran, izin, atau kebijakan keamanan beserta waktu dan alamat IP-nya."
                description="Riwayat perubahan hak akses, role, permission override, dan kebijakan keamanan pada modul IAM Center.">
                <x-slot:actions>
                    <x-custom.table.header-action-button
                        href="{{ route('admin.system.audit.index', ['stream' => 'IAM']) }}"
                        wire:navigate
                        variant="ghost"
                        icon="ni-shield-check"
                        label="Pusat Audit Trail"
                        tooltip="Buka halaman Pusat Audit Trail utama yang disaring khusus aliran IAM" />
                </x-slot:actions>
            </x-custom.table.executive-header>

            @include('livewire.system.iam.partials.iam-navigation', ['active' => 'audit-logs'])

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="3" class="mb-4" />
                <x-custom.shimmer.table :rows="6" :cols="5" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card
                        col="col-12 col-md-4"
                        title="Total Log IAM"
                        :value="$metrics['total']"
                        subtitle="Seluruh aktivitas IAM tercatat"
                        theme="primary"
                        icon="ni-history" />
                    <x-custom.cards.metric-card
                        col="col-12 col-md-4"
                        title="Aktivitas Hari Ini"
                        :value="$metrics['today']"
                        subtitle="Perubahan hari ini"
                        theme="success"
                        icon="ni-activity" />
                    <x-custom.cards.metric-card
                        col="col-12 col-md-4"
                        title="Peringatan & Kritis"
                        :value="$metrics['warning_or_critical']"
                        subtitle="Warning / Error / Critical"
                        theme="danger"
                        icon="ni-alert-circle" />
                </div>

                <div class="card card-bordered user-mgmt-card border-0 shadow-sm rounded-4">
                    <div class="card-inner border-bottom py-3">
                        <div class="d-flex flex-wrap align-items-center justify-content-between gap-2">
                            <div class="d-flex flex-wrap align-items-center gap-2">
                                <input type="search"
                                    class="form-control form-control-sm rounded-pill px-3"
                                    style="min-width: 240px;"
                                    placeholder="Cari aksi, aktor, target, atau IP..."
                                    wire:model.live.debounce.300ms="textSearch" />
                                <div style="min-width: 170px;">
                                    <x-custom.forms.select2
                                        model="severityFilter"
                                        label="Severity"
                                        :data="[
                                            ['value' => '', 'label' => 'Semua Severity'],
                                            ['value' => 'info', 'label' => 'Info'],
                                            ['value' => 'warning', 'label' => 'Warning'],
                                            ['value' => 'error', 'label' => 'Error'],
                                            ['value' => 'critical', 'label' => 'Critical'],
                                        ]"
                                        placeholder="Semua Severity"
                                        :allow-clear="true"
                                        :is-live="true" />
                                </div>
                            </div>
                            <span class="text-soft fs-12px">
                                Menampilkan {{ number_format($data?->total() ?? 0) }} catatan IAM
                            </span>
                        </div>
                    </div>

                    <div class="position-relative">
                        <div wire:loading.delay.shortest wire:target="textSearch, severityFilter, perPage, gotoPage, previousPage, nextPage" style="display: none;" class="table-micro-progress"></div>

                        <div class="table-responsive">
                            <table class="table table-hover align-middle mb-0">
                                <thead class="user-table-head text-muted small text-uppercase">
                                    <tr>
                                        <th class="ps-4" style="width: 165px;">Waktu</th>
                                        <th style="width: 190px;">Aktor</th>
                                        <th>
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Aksi &amp; Target</span>
                                                <x-custom.tooltip-hint text="Jenis tindakan perubahan yang dilakukan beserta objek peran, izin, atau akun yang terkena perubahan." />
                                            </span>
                                        </th>
                                        <th style="width: 120px;">
                                            <span class="d-inline-flex align-items-center gap-1">
                                                <span>Severity</span>
                                                <x-custom.tooltip-hint text="Tingkat dampak perubahan: Info (rutin), Warning (perubahan hak sensitif), Error/Critical (kejadian keamanan penting)." />
                                            </span>
                                        </th>
                                        <th class="text-end pe-4" style="width: 90px;">Detail</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @forelse ($data ?? [] as $log)
                                        @php
                                            $sev = strtolower((string) ($log->severity ?? 'info'));
                                            $sevColor = match ($sev) {
                                                'critical', 'error' => 'danger',
                                                'warning' => 'warning',
                                                default => 'info',
                                            };
                                        @endphp
                                        <tr wire:key="iam-audit-{{ $log->id }}">
                                            <td class="ps-4 text-nowrap fs-12px text-soft">
                                                {{ $log->occurred_at?->format('d M Y H:i:s') ?? '-' }}
                                            </td>
                                            <td>
                                                <div class="fw-semibold fs-13px">{{ $log->actor_name ?: 'System' }}</div>
                                                <div class="fs-11px text-soft font-monospace">{{ $log->ip_address ?: '-' }}</div>
                                            </td>
                                            <td>
                                                <div class="fw-semibold fs-13px">{{ $log->action }}</div>
                                                <div class="fs-12px text-soft">
                                                    {{ $log->module ?: 'IAM' }}
                                                    @if ($log->target_label)
                                                        · <span class="font-monospace">{{ $log->target_label }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <x-custom.badge.live-status
                                                    :status="$sevColor"
                                                    theme="light"
                                                    :label="strtoupper($sev)"
                                                    :pulse="in_array($sev, ['critical', 'error'], true)"
                                                    size="xs" />
                                            </td>
                                            <td class="text-end pe-4">
                                                <button type="button"
                                                    wire:click="inspectLog({{ $log->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="inspectLog({{ $log->id }})"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Lihat rincian nilai sebelum dan sesudah perubahan (JSON Diff)"
                                                    aria-label="Lihat Detail Diff"
                                                    class="btn btn-xs btn-icon btn-outline-primary rounded-circle">
                                                    <span wire:loading.remove wire:target="inspectLog({{ $log->id }})"><em class="icon ni ni-eye"></em></span>
                                                    <span wire:loading wire:target="inspectLog({{ $log->id }})" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm"></span>
                                                    </span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state
                                            colspan="5"
                                            icon="ni-history"
                                            title="Belum Ada Audit Log IAM"
                                            description="Seluruh perubahan role, izin, dan pengaturan keamanan IAM akan tercatat di sini." />
                                    @endforelse
                                </tbody>
                            </table>
                        </div>
                    </div>

                    @if ($data)
                        <x-custom.table.pagination :paginator="$data" />
                    @endif
                </div>
            @endif
        </div>
    </div>

    @if ($inspectedLog)
        <div class="modal fade show d-block" tabindex="-1" style="background: rgba(15, 23, 42, 0.58); z-index: 1070; backdrop-filter: blur(3px);">
            <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
                <div class="modal-content iam-audit-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                    <div class="modal-header iam-audit-modal-header border-bottom px-4 py-3">
                        <h6 class="modal-title fw-bold mb-0">
                            <em class="icon ni ni-history text-primary me-1"></em>Detail Audit Log IAM #{{ $inspectedLog->id }}
                        </h6>
                        <button type="button" class="btn-close" wire:click="closeInspectModal" aria-label="Tutup"></button>
                    </div>
                    <div class="modal-body p-4">
                        <div class="row g-3 mb-3 small">
                            <div class="col-md-6"><strong>Aksi:</strong> {{ $inspectedLog->action }}</div>
                            <div class="col-md-6"><strong>Aktor:</strong> {{ $inspectedLog->actor_name ?: 'System' }}</div>
                            <div class="col-md-6"><strong>Target:</strong> {{ $inspectedLog->target_label ?: '-' }}</div>
                            <div class="col-md-6"><strong>IP Address:</strong> <span class="font-monospace">{{ $inspectedLog->ip_address ?: '-' }}</span></div>
                        </div>
                        <div class="row g-3">
                            <div class="col-md-6">
                                <div class="fw-bold small mb-1 text-muted d-inline-flex align-items-center gap-1">
                                    <span>Old Values (Sebelum)</span>
                                    <x-custom.tooltip-hint text="Susunan data atau pengaturan sebelum perubahan dilakukan." />
                                </div>
                                <pre class="p-3 rounded-3 bg-dark text-light small mb-0" style="max-height: 260px; overflow: auto;">{{ json_encode($inspectedLog->old_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                            <div class="col-md-6">
                                <div class="fw-bold small mb-1 text-muted d-inline-flex align-items-center gap-1">
                                    <span>New Values (Sesudah)</span>
                                    <x-custom.tooltip-hint text="Susunan data atau pengaturan baru setelah perubahan disimpan." />
                                </div>
                                <pre class="p-3 rounded-3 bg-dark text-light small mb-0" style="max-height: 260px; overflow: auto;">{{ json_encode($inspectedLog->new_values ?? [], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE) }}</pre>
                            </div>
                        </div>
                    </div>
                    <div class="modal-footer iam-audit-modal-header border-top px-4 py-2">
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary rounded-pill px-3"
                            wire:click="closeInspectModal"
                            wire:loading.attr="disabled"
                            wire:target="closeInspectModal">
                            <span wire:loading.remove wire:target="closeInspectModal">Tutup</span>
                            <span wire:loading wire:target="closeInspectModal" style="display: none;">Menutup...</span>
                        </button>
                    </div>
                </div>
            </div>
        </div>
    @endif

    <style>
        .iam-audit-modal-content {
            background: #ffffff;
        }
        .iam-audit-modal-header {
            background: #f8fafc;
        }
        .dark-mode .iam-audit-modal-content,
        [data-theme="dark"] .iam-audit-modal-content,
        [data-bs-theme="dark"] .iam-audit-modal-content,
        html.dark-mode .iam-audit-modal-content,
        body.dark-mode .iam-audit-modal-content {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .iam-audit-modal-header,
        [data-theme="dark"] .iam-audit-modal-header,
        [data-bs-theme="dark"] .iam-audit-modal-header,
        html.dark-mode .iam-audit-modal-header,
        body.dark-mode .iam-audit-modal-header {
            background: #192534 !important;
            border-color: #2b3d52 !important;
        }
        .dark-mode .iam-audit-modal-content .text-dark,
        [data-theme="dark"] .iam-audit-modal-content .text-dark,
        [data-bs-theme="dark"] .iam-audit-modal-content .text-dark,
        html.dark-mode .iam-audit-modal-content .text-dark,
        body.dark-mode .iam-audit-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
    </style>
</div>
