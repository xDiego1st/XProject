<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            @php
                $indexUrl = Route::has('admin.forms.index') ? route('admin.forms.index') : null;
                $builderUrl = Route::has('admin.forms.builder') ? route('admin.forms.builder', $formId) : null;
                $reportUrl = Route::has('admin.forms.report') ? route('admin.forms.report', $formId) : null;
            @endphp

            <x-custom.table.executive-header
                theme="blue"
                :title="'Pengajuan: ' . $formName"
                statusLabel="Data Pengajuan Masuk"
                badge="Form Submissions"
                icon="ni-inbox-in"
                tooltip="Pantau seluruh data isian formulir yang masuk, periksa rincian jawaban per versi, dan unduh rekapitulasi ke Excel atau CSV."
                :description="'Daftar pengajuan untuk formulir ' . $formSlug . ' beserta versi historis skema & ekspor asinkron.'">
                <x-slot:actions>
                    @if ($canExport)
                        <x-custom.table.header-action-button
                            icon="ni-file-xls"
                            label="Ekspor XLSX"
                            tooltip="Unduh seluruh data pengajuan yang tersaring ke dalam berkas Excel (.xlsx)"
                            variant="primary"
                            wireClick="exportSubmissions('xlsx')"
                            wireTarget="exportSubmissions('xlsx')"
                            loadingLabel="Menyiapkan..." />
                        <x-custom.table.header-action-button
                            icon="ni-download"
                            label="Ekspor CSV"
                            tooltip="Unduh data pengajuan dalam format tabel teks ringan (.csv)"
                            variant="outline-primary"
                            wireClick="exportSubmissions('csv')"
                            wireTarget="exportSubmissions('csv')"
                            loadingLabel="Menyiapkan..." />
                    @endif
                </x-slot:actions>
                <x-slot:moreActions>
                    @if ($indexUrl)
                        <x-custom.table.header-more-item icon="ni-arrow-left" label="Daftar Formulir" :href="$indexUrl" wire:navigate />
                    @endif
                    @if ($builderUrl)
                        <x-custom.table.header-more-item icon="ni-layout-alt" label="Buka Schema Builder" :href="$builderUrl" wire:navigate />
                    @endif
                    @if ($reportUrl)
                        <x-custom.table.header-more-item icon="ni-bar-chart" label="Statistik & Laporan" :href="$reportUrl" wire:navigate />
                    @endif
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            <div class="row g-3 mb-4">
                <x-custom.cards.metric-card title="Total Submission" :value="$stats['total']" subtitle="Semua pengajuan tercatat" tooltip="Jumlah seluruh rekaman pengisian formulir, baik yang masih draf maupun yang sudah resmi dikirim." theme="primary" icon="ni-inbox-in" />
                <x-custom.cards.metric-card title="Final (Submitted)" :value="$stats['submitted']" subtitle="Terkirim & tervalidasi" tooltip="Jumlah pengajuan yang sudah lengkap diisi, lolos validasi, dan resmi dikirimkan." theme="success" icon="ni-check-circle-fill" />
                <x-custom.cards.metric-card title="Draft" :value="$stats['drafts']" subtitle="Belum diselesaikan" tooltip="Isian sementara yang disimpan sebagian oleh pengisi dan belum dikirim secara final." theme="warning" icon="ni-edit" />
                <x-custom.cards.metric-card title="Versi Skema" :value="$stats['versions']" subtitle="Snapshot form_versions" tooltip="Jumlah edisi versi struktur pertanyaan yang pernah diterbitkan pada formulir ini." theme="indigo" icon="ni-history" />
            </div>

            <x-custom.table.filter-panel-styles />

            <div x-data="{ showFilters: @entangle('showFilters') }">
                <x-custom.table.card :ready="$readyToLoad" :shimmer-rows="6" :shimmer-cols="7">
                    <x-custom.table.toolbar
                        :show-search="true"
                        search-model="textSearch"
                        search-placeholder="Cari nomor referensi, nama/email pengisi, atau nilai searchable..."
                        :show-filter="true"
                        filter-target="showFilters"
                        :filter-active-count="$this->getActiveFilterCount()"
                        :show-display="true"
                        :per-page="$perPage"
                        :show-options="$show"
                        :order="$order" />

                    <div x-show="showFilters" style="display: none;" x-transition>
                        <x-custom.table.filter-panel :filterFields="$this->filterFields()" title="Filter Pengajuan" icon="ni-filter" />
                    </div>

                    <x-custom.table.selection-banner
                        :selected="$selected"
                        :select-all-matching="$selectAllMatching"
                        :excluded-ids="$excludedIds"
                        :total="$submissions ? $submissions->total() : 0"
                        label="submission" />

                    <div class="p-0 card-inner table-responsive nk-tb-scrollable">
                        <table class="table table-hover align-middle mb-0" style="min-width: 920px;">
                            <thead class="user-table-head table-light text-muted small text-uppercase">
                                <tr>
                                    <th style="width: 42px;">
                                        <div class="custom-control custom-control-sm custom-checkbox notext">
                                            <input type="checkbox" class="custom-control-input" id="subSelectAll" wire:model.live="selectAll">
                                            <label class="custom-control-label" for="subSelectAll"></label>
                                        </div>
                                    </th>
                                    <th>
                                        <span class="d-inline-flex align-items-center gap-1">
                                            <span>No. Referensi</span>
                                            <x-custom.tooltip-hint text="Kode tanda bukti unik yang diberikan sistem untuk setiap pengajuan formulir." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Versi</span>
                                            <x-custom.tooltip-hint text="Edisi versi formulir yang digunakan saat pengisi mengirimkan jawaban ini." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Status</span>
                                            <x-custom.tooltip-hint text="Menunjukkan apakah isian masih disimpan sementara (Draft) atau sudah resmi dikirim (Submitted)." />
                                        </span>
                                    </th>
                                    <th class="text-center">
                                        <span class="d-inline-flex align-items-center justify-content-center gap-1">
                                            <span>Workflow</span>
                                            <x-custom.tooltip-hint text="Tahapan proses tindak lanjut berkas saat ini sesuai alur SOP layanan." />
                                        </span>
                                    </th>
                                    <th>Pengisi</th>
                                    <th>Tanggal</th>
                                    <th class="text-end pe-4">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @if ($submissions)
                                    @forelse ($submissions as $sub)
                                        @php
                                            $wfState = $workflowStatuses[(string) $sub->id] ?? null;
                                            $wfStatus = $wfState?->currentStatus;
                                        @endphp
                                        <tr class="user-row-item {{ in_array((string) $sub->id, array_map('strval', (array) $selected), true) ? 'is-selected' : '' }}"
                                            wire:key="sub-row-{{ $sub->id }}">
                                            <td>
                                                <div class="custom-control custom-control-sm custom-checkbox notext">
                                                    <input type="checkbox" class="custom-control-input" id="subChk{{ $sub->id }}" value="{{ $sub->id }}" wire:model.live="selected">
                                                    <label class="custom-control-label" for="subChk{{ $sub->id }}"></label>
                                                </div>
                                            </td>
                                            <td>
                                                <span class="spk-chip">{{ $sub->reference_number }}</span>
                                            </td>
                                            <td class="text-center">
                                                <span class="badge badge-soft-indigo rounded-pill px-2 py-0.5 fw-bold" style="font-size: 11px;">
                                                    v{{ $sub->version?->version_number ?? '?' }}
                                                </span>
                                            </td>
                                            <td class="text-center">
                                                <x-custom.badge.live-status
                                                    :status="$sub->is_draft ? 'draft' : 'completed'"
                                                    :label="$sub->is_draft ? 'Draft' : 'Submitted'"
                                                    :pulse="false"
                                                    size="xs" />
                                            </td>
                                            <td class="text-center">
                                                @if ($wfStatus)
                                                    <x-custom.badge.live-status
                                                        :status="$wfStatus->category ?: 'in_progress'"
                                                        :label="$wfStatus->label"
                                                        :pulse="false"
                                                        size="xs" />
                                                @else
                                                    <span class="small text-muted">-</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="fw-semibold text-dark">{{ $sub->submitter?->name ?? 'Tamu / Sistem' }}</div>
                                                @if ($sub->submitter?->email)
                                                    <div class="small text-muted">{{ $sub->submitter->email }}</div>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="small fw-semibold text-dark">{{ ($sub->submitted_at ?? $sub->created_at)?->format('d M Y H:i') }}</div>
                                            </td>
                                            <td class="text-end pe-4">
                                                <button type="button"
                                                    class="btn btn-xs btn-icon btn-outline-primary rounded-circle"
                                                    wire:click="inspectSubmission({{ $sub->id }})"
                                                    wire:loading.attr="disabled"
                                                    wire:target="inspectSubmission({{ $sub->id }})"
                                                    data-bs-toggle="tooltip"
                                                    data-bs-title="Buka rincian lengkap seluruh jawaban pada pengajuan ini"
                                                    aria-label="Lihat Detail Pengajuan">
                                                    <span wire:loading.remove wire:target="inspectSubmission({{ $sub->id }})">
                                                        <em class="icon ni ni-eye"></em>
                                                    </span>
                                                    <span wire:loading wire:target="inspectSubmission({{ $sub->id }})" style="display: none;">
                                                        <span class="spinner-border spinner-border-sm"></span>
                                                    </span>
                                                </button>
                                            </td>
                                        </tr>
                                    @empty
                                        <x-custom.table.empty-state colspan="8" icon="ni-inbox-in" title="Belum ada pengajuan" description="Belum ada data pengajuan yang tersimpan untuk formulir ini." />
                                    @endforelse
                                @endif
                            </tbody>
                        </table>
                    </div>

                    @if ($submissions)
                        <x-custom.table.pagination :paginator="$submissions" />
                    @endif
                </x-custom.table.card>
            </div>

        </div>
    </div>

    <!-- Modal Detail Submission (Snapshot Versi Historis) -->
    <div class="modal fade" id="submissionDetailModal" tabindex="-1" aria-hidden="true" wire:ignore.self>
        <div class="modal-dialog modal-lg modal-dialog-centered modal-dialog-scrollable">
            <div class="modal-content df-modal-content border-0 shadow-lg rounded-4 overflow-hidden">
                <div class="modal-header df-modal-header border-bottom px-4 py-3">
                    <div>
                        <h5 class="modal-title fw-bold text-dark mb-0">
                            Detail Pengajuan {{ $inspectingDetail['reference_number'] ?? '' }}
                        </h5>
                        @if ($inspectingDetail)
                            <div class="small text-muted mt-0.5">
                                Snapshot Skema: <strong>v{{ $inspectingDetail['version_number'] }}</strong>
                                · Pengisi: <strong>{{ $inspectingDetail['submitter_name'] }}</strong>
                                · {{ $inspectingDetail['submitted_at'] }}
                                @if (! empty($inspectingDetail['workflow_status']))
                                    · Status Workflow: <strong>{{ $inspectingDetail['workflow_status'] }}</strong>
                                @endif
                            </div>
                        @endif
                    </div>
                    <button type="button" class="btn-close" wire:click="closeDetailModal" data-bs-dismiss="modal" aria-label="Tutup"></button>
                </div>

                <div class="modal-body df-modal-body p-4">
                    @if ($inspectingDetail)
                        <div class="d-flex flex-column gap-3">
                            @foreach ($inspectingDetail['sections'] as $sec)
                                <div class="border rounded-3 p-3 df-subpanel">
                                    <h6 class="fw-bold text-dark mb-2">{{ $sec['title'] }}</h6>
                                    @foreach ($sec['rows'] as $row)
                                        @if (! empty($row['row_label']))
                                            <div class="small fw-bold text-primary mb-1">{{ $row['row_label'] }}</div>
                                        @endif
                                        <div class="row g-2 mb-2">
                                            @foreach ($row['fields'] as $fld)
                                                <div class="col-md-6">
                                                    <div class="p-2 rounded border df-field-card h-100">
                                                        <div class="d-flex align-items-center justify-content-between gap-1">
                                                            <span class="small text-muted fw-semibold">{{ $fld['label'] }}</span>
                                                            @if ($fld['is_sensitive'])
                                                                <span class="badge bg-danger-dim text-danger rounded-pill"
                                                                    style="font-size: 9.5px;"
                                                                    data-bs-toggle="tooltip"
                                                                    data-bs-title="Data pribadi rahasia yang sebagian teksnya disensor demi perlindungan privasi">Sensitif</span>
                                                            @endif
                                                        </div>
                                                        <div class="fw-semibold text-dark mt-1" style="word-break: break-word;">
                                                            @if ($fld['is_sensitive'] && array_key_exists($fld['field_key'], $revealedFields))
                                                                <span class="text-success">{{ $revealedFields[$fld['field_key']] }}</span>
                                                            @else
                                                                {{ $fld['display_value'] }}
                                                            @endif
                                                        </div>
                                                        @if ($fld['is_sensitive'] && $fld['has_value'] && $canRevealSensitive && ! array_key_exists($fld['field_key'], $revealedFields))
                                                            <button type="button"
                                                                class="btn btn-xs btn-outline-danger rounded-pill mt-1.5"
                                                                wire:click="revealSensitiveField('{{ $fld['field_key'] }}')"
                                                                wire:loading.attr="disabled"
                                                                wire:target="revealSensitiveField('{{ $fld['field_key'] }}')"
                                                                data-bs-toggle="tooltip"
                                                                data-bs-title="Tampilkan teks asli data rahasia yang disensor; akses ini otomatis dicatat pada log audit keamanan">
                                                                <span wire:loading.remove wire:target="revealSensitiveField('{{ $fld['field_key'] }}')">
                                                                    <em class="icon ni ni-eye me-1"></em>Buka Data Sensitif
                                                                </span>
                                                                <span wire:loading wire:target="revealSensitiveField('{{ $fld['field_key'] }}')" style="display: none;">
                                                                    <span class="spinner-border spinner-border-sm"></span>
                                                                </span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </div>
                                            @endforeach
                                        </div>
                                    @endforeach
                                </div>
                            @endforeach
                        </div>
                    @endif
                </div>

                <div class="modal-footer df-modal-footer border-top px-4 py-3">
                    <button type="button" class="btn btn-outline-secondary rounded-pill px-4" wire:click="closeDetailModal" data-bs-dismiss="modal">Tutup</button>
                </div>
            </div>
        </div>
    </div>

    <x-custom.job-progress-overlay />

    <style>
        .df-modal-header, .df-modal-footer { background: #f8fafc; }
        .df-modal-content, .df-modal-body { background: #ffffff; }
        .df-subpanel { background: #f8fafc; border-color: #e2e8f0 !important; }
        .df-field-card { background: #ffffff; border-color: #e2e8f0 !important; }

        .dark-mode .df-modal-content,
        [data-theme="dark"] .df-modal-content,
        [data-bs-theme="dark"] .df-modal-content,
        html.dark-mode .df-modal-content,
        body.dark-mode .df-modal-content,
        .dark-mode .df-modal-body,
        [data-theme="dark"] .df-modal-body,
        [data-bs-theme="dark"] .df-modal-body,
        html.dark-mode .df-modal-body,
        body.dark-mode .df-modal-body,
        .dark-mode .df-field-card,
        [data-theme="dark"] .df-field-card,
        [data-bs-theme="dark"] .df-field-card,
        html.dark-mode .df-field-card,
        body.dark-mode .df-field-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .df-modal-header,
        [data-theme="dark"] .df-modal-header,
        [data-bs-theme="dark"] .df-modal-header,
        html.dark-mode .df-modal-header,
        body.dark-mode .df-modal-header,
        .dark-mode .df-modal-footer,
        [data-theme="dark"] .df-modal-footer,
        [data-bs-theme="dark"] .df-modal-footer,
        html.dark-mode .df-modal-footer,
        body.dark-mode .df-modal-footer,
        .dark-mode .df-subpanel,
        [data-theme="dark"] .df-subpanel,
        [data-bs-theme="dark"] .df-subpanel,
        html.dark-mode .df-subpanel,
        body.dark-mode .df-subpanel {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .df-modal-content .text-dark,
        [data-theme="dark"] .df-modal-content .text-dark,
        [data-bs-theme="dark"] .df-modal-content .text-dark,
        html.dark-mode .df-modal-content .text-dark,
        body.dark-mode .df-modal-content .text-dark {
            color: #f1f5f9 !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            Livewire.on('open-submission-detail-modal', () => {
                const el = document.getElementById('submissionDetailModal');
                if (el && typeof bootstrap !== 'undefined') {
                    bootstrap.Modal.getOrCreateInstance(el).show();
                }
            });
            Livewire.on('close-submission-detail-modal', () => {
                const el = document.getElementById('submissionDetailModal');
                if (el && typeof bootstrap !== 'undefined') {
                    const inst = bootstrap.Modal.getInstance(el);
                    if (inst) inst.hide();
                }
            });
        });
    </script>
</div>
