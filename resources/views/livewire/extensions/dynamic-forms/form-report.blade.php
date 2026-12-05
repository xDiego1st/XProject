<div class="container-fluid" wire:init="loadDataInit">
    <div class="nk-content-inner">
        <div class="nk-content-body">

            @php
                $indexUrl = Route::has('admin.forms.index') ? route('admin.forms.index') : null;
                $builderUrl = Route::has('admin.forms.builder') ? route('admin.forms.builder', $formId) : null;
                $submissionsUrl = Route::has('admin.forms.submissions') ? route('admin.forms.submissions', $formId) : null;
            @endphp

            <x-custom.table.executive-header
                theme="blue"
                :title="'Laporan & Statistik: ' . $formName"
                statusLabel="Analitik & Rekapitulasi"
                badge="Cross-DB Analytics"
                icon="ni-bar-chart"
                tooltip="Lihat ringkasan statistik jumlah pengajuan, persentase penyelesaian pengisian, sebaran jawaban per pertanyaan, serta tren pengajuan bulanan."
                :description="'Ringkasan statistik pengajuan & distribusi jawaban berbasis indeks portabel untuk ' . $formSlug . '.'">
                <x-slot:actions>
                    @if ($canExport)
                        <x-custom.table.header-action-button
                            icon="ni-file-xls"
                            label="Ekspor XLSX"
                            tooltip="Unduh laporan statistik dan rekapitulasi pengajuan ke berkas Excel (.xlsx)"
                            variant="primary"
                            wireClick="exportReport('xlsx')"
                            wireTarget="exportReport('xlsx')"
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
                    @if ($submissionsUrl)
                        <x-custom.table.header-more-item icon="ni-inbox-in" label="Daftar Pengajuan" :href="$submissionsUrl" wire:navigate />
                    @endif
                </x-slot:moreActions>
            </x-custom.table.executive-header>

            @if (! $readyToLoad)
                <x-custom.shimmer.metric-cards :count="4" class="mb-4" />
                <x-custom.shimmer.table :rows="4" :cols="4" :with-toolbar="false" />
            @else
                <div class="row g-3 mb-4">
                    <x-custom.cards.metric-card title="Total Pengajuan" :value="$summary['total']" subtitle="Draft + Final" tooltip="Gabungan seluruh data pengajuan yang masuk pada rentang tanggal terpilih." theme="primary" icon="ni-inbox-in" />
                    <x-custom.cards.metric-card title="Terkirim (Final)" :value="$summary['submitted']" subtitle="Tervalidasi penuh" tooltip="Jumlah pengajuan yang telah selesai diisi lengkap dan dikirim secara resmi." theme="success" icon="ni-check-circle-fill" />
                    <x-custom.cards.metric-card title="Draft" :value="$summary['drafts']" subtitle="Belum diajukan" tooltip="Jumlah isian sementara yang belum dikirim secara final oleh pengguna." theme="warning" icon="ni-edit" />
                    <x-custom.cards.metric-card title="Rasio Penyelesaian" :value="$completionRate . '%'" subtitle="Final / Total" tooltip="Persentase pengajuan yang berhasil diselesaikan hingga terkirim dibanding total yang dimulai." theme="indigo" icon="ni-pie" />
                </div>

                {{-- Filter Periode & Field --}}
                <div class="card df-report-card border-0 shadow-sm mb-4">
                    <div class="card-inner py-3">
                        <div class="row g-3 align-items-end">
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Dari Tanggal</label>
                                <input type="date" class="form-control" wire:model.live="dateFrom">
                            </div>
                            <div class="col-md-3">
                                <label class="form-label small fw-bold text-dark">Sampai Tanggal</label>
                                <input type="date" class="form-control" wire:model.live="dateTo">
                            </div>
                            <div class="col-md-4">
                                <label class="form-label small fw-bold text-dark d-inline-flex align-items-center gap-1">
                                    <span>Analisis Field Terindeks</span>
                                    <x-custom.tooltip-hint text="Pilih salah satu kolom pertanyaan bertanda Searchable untuk menampilkan grafik perbandingan jawaban atau nilai rata-ratanya." />
                                </label>
                                <div wire:ignore wire:key="df-report-field-wrap">
                                    <select id="dfReportFieldSelect" class="form-select" data-search="on" data-placeholder="Pilih Field...">
                                        <option value="">-- Pilih Field --</option>
                                        @foreach ($reportableFields as $rf)
                                            <option value="{{ $rf['field_key'] }}" {{ $selectedFieldKey === $rf['field_key'] ? 'selected' : '' }}>
                                                {{ $rf['label'] }} ({{ $rf['type'] }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </div>
                            <div class="col-md-2">
                                <button type="button"
                                    class="btn btn-outline-secondary w-100"
                                    wire:click="resetDateFilters"
                                    wire:loading.attr="disabled"
                                    wire:target="resetDateFilters"
                                    data-bs-toggle="tooltip"
                                    data-bs-title="Kosongkan batas tanggal agar menampilkan rekapitulasi seluruh waktu">
                                    <span wire:loading.remove wire:target="resetDateFilters"><em class="icon ni ni-reload me-1"></em>Reset</span>
                                    <span wire:loading wire:target="resetDateFilters" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row g-3">
                    {{-- Distribusi Jawaban Field / Statistik Numerik --}}
                    <div class="col-lg-7">
                        <div class="card df-report-card border-0 shadow-sm h-100">
                            <div class="card-header df-report-card-header border-bottom py-3 px-4">
                                <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1.5">
                                    <em class="icon ni ni-pie text-primary"></em>
                                    <span>
                                        @if ($selectedMeta)
                                            Analisis: {{ $selectedMeta['label'] }}
                                        @else
                                            Distribusi Jawaban Field
                                        @endif
                                    </span>
                                    <x-custom.tooltip-hint text="Menampilkan sebaran jumlah dan persentase tiap opsi jawaban, atau ringkasan angka total, rata-rata, nilai terkecil, dan terbesar." />
                                </h6>
                            </div>
                            <div class="card-inner p-4">
                                @if ($numericSummary !== null)
                                    <div class="row g-3">
                                        <div class="col-6 col-md-3">
                                            <div class="p-3 rounded-3 border df-stat-box text-center">
                                                <div class="small text-muted">Jumlah Data</div>
                                                <div class="fs-4 fw-bold text-dark">{{ number_format($numericSummary['count']) }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="p-3 rounded-3 border df-stat-box text-center">
                                                <div class="small text-muted">Total (Sum)</div>
                                                <div class="fs-4 fw-bold text-primary">{{ number_format($numericSummary['sum'], 2, ',', '.') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="p-3 rounded-3 border df-stat-box text-center">
                                                <div class="small text-muted">Rata-rata</div>
                                                <div class="fs-4 fw-bold text-success">{{ number_format($numericSummary['avg'], 2, ',', '.') }}</div>
                                            </div>
                                        </div>
                                        <div class="col-6 col-md-3">
                                            <div class="p-3 rounded-3 border df-stat-box text-center">
                                                <div class="small text-muted">Min / Max</div>
                                                <div class="fw-bold text-dark mt-1">
                                                    {{ $numericSummary['min'] ?? '-' }} / {{ $numericSummary['max'] ?? '-' }}
                                                </div>
                                            </div>
                                        </div>
                                    </div>
                                @elseif (! empty($distribution))
                                    @php
                                        $maxDist = max(1, (int) collect($distribution)->sum('count'));
                                    @endphp
                                    <div class="d-flex flex-column gap-3">
                                        @foreach ($distribution as $item)
                                            @php
                                                $pct = round(($item['count'] / $maxDist) * 100, 1);
                                            @endphp
                                            <div>
                                                <div class="d-flex justify-content-between small mb-1">
                                                    <span class="fw-semibold text-dark">{{ $item['value'] }}</span>
                                                    <span class="text-muted">{{ number_format($item['count']) }} ({{ $pct }}%)</span>
                                                </div>
                                                <div class="progress" style="height: 8px;">
                                                    <div class="progress-bar bg-primary" role="progressbar" style="width: {{ $pct }}%"></div>
                                                </div>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center text-muted py-4 small">
                                        @if (empty($reportableFields))
                                            Belum ada field pilihan atau numerik yang ditandai <code>is_searchable = true</code> pada formulir ini.
                                        @else
                                            Belum ada data jawaban terindeks untuk field ini pada rentang tanggal yang dipilih.
                                        @endif
                                    </div>
                                @endif
                            </div>
                        </div>
                    </div>

                    {{-- Breakdown Workflow & Periode Bulanan --}}
                    <div class="col-lg-5">
                        <div class="card df-report-card border-0 shadow-sm mb-3">
                            <div class="card-header df-report-card-header border-bottom py-3 px-4">
                                <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1.5">
                                    <em class="icon ni ni-layers text-indigo"></em>
                                    <span>Status Workflow</span>
                                    <x-custom.tooltip-hint text="Jumlah berkas pengajuan pada masing-masing tahapan alur layanan (SOP) saat ini." />
                                </h6>
                            </div>
                            <div class="card-inner p-3">
                                @if (! empty($summary['by_workflow_status']))
                                    <div class="d-flex flex-column gap-2">
                                        @foreach ($summary['by_workflow_status'] as $wfKey => $wfCount)
                                            <div class="d-flex align-items-center justify-content-between p-2 rounded border df-stat-box">
                                                <span class="small fw-semibold text-dark">{{ $wfKey }}</span>
                                                <span class="badge badge-soft-indigo rounded-pill px-2.5">{{ number_format($wfCount) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center text-muted small py-3">Belum ada status workflow tercatat.</div>
                                @endif
                            </div>
                        </div>

                        <div class="card df-report-card border-0 shadow-sm">
                            <div class="card-header df-report-card-header border-bottom py-3 px-4">
                                <h6 class="mb-0 fw-bold text-dark d-inline-flex align-items-center gap-1.5">
                                    <em class="icon ni ni-calendar text-success"></em>
                                    <span>Tren Pengajuan Bulanan</span>
                                    <x-custom.tooltip-hint text="Jumlah pengajuan resmi yang diterima pada setiap bulan dalam periode yang dipilih." />
                                </h6>
                            </div>
                            <div class="card-inner p-3">
                                @if (! empty($summary['by_period']))
                                    <div class="d-flex flex-column gap-2">
                                        @foreach ($summary['by_period'] as $month => $count)
                                            <div class="d-flex align-items-center justify-content-between p-2 rounded border df-stat-box">
                                                <span class="small fw-semibold font-monospace text-dark">{{ $month }}</span>
                                                <span class="badge badge-soft-emerald rounded-pill px-2.5">{{ number_format($count) }}</span>
                                            </div>
                                        @endforeach
                                    </div>
                                @else
                                    <div class="text-center text-muted small py-3">Belum ada pengajuan final pada periode ini.</div>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>
            @endif

        </div>
    </div>

    <x-custom.job-progress-overlay />

    <style>
        .df-report-card { background: #ffffff; }
        .df-report-card-header { background: #f8fafc; }
        .df-stat-box { background: #f8fafc; border-color: #e2e8f0 !important; }

        .dark-mode .df-report-card,
        [data-theme="dark"] .df-report-card,
        [data-bs-theme="dark"] .df-report-card,
        html.dark-mode .df-report-card,
        body.dark-mode .df-report-card {
            background: #141c26 !important;
            border-color: #203247 !important;
            color: #cbd5e1 !important;
        }
        .dark-mode .df-report-card-header,
        [data-theme="dark"] .df-report-card-header,
        [data-bs-theme="dark"] .df-report-card-header,
        html.dark-mode .df-report-card-header,
        body.dark-mode .df-report-card-header,
        .dark-mode .df-stat-box,
        [data-theme="dark"] .df-stat-box,
        [data-bs-theme="dark"] .df-stat-box,
        html.dark-mode .df-stat-box,
        body.dark-mode .df-stat-box {
            background: #192534 !important;
            border-color: #203247 !important;
        }
        .dark-mode .df-report-card .text-dark,
        [data-theme="dark"] .df-report-card .text-dark,
        [data-bs-theme="dark"] .df-report-card .text-dark,
        html.dark-mode .df-report-card .text-dark,
        body.dark-mode .df-report-card .text-dark {
            color: #f1f5f9 !important;
        }
        .dark-mode .df-report-card .progress,
        [data-theme="dark"] .df-report-card .progress,
        [data-bs-theme="dark"] .df-report-card .progress,
        html.dark-mode .df-report-card .progress,
        body.dark-mode .df-report-card .progress {
            background-color: #203247 !important;
        }
    </style>

    <script @nonce>
        document.addEventListener('livewire:init', () => {
            const initReportSelect2 = (attempts = 0) => {
                if (typeof window.jQuery === 'undefined' || typeof window.jQuery.fn.select2 === 'undefined') {
                    if (attempts < 20) {
                        setTimeout(() => initReportSelect2(attempts + 1), 150);
                    }
                    return;
                }

                const $el = window.jQuery('#dfReportFieldSelect');
                if (!$el.length) return;
                if ($el.data('select2')) {
                    $el.select2('destroy');
                }
                $el.select2({
                    width: '100%',
                    dropdownAutoWidth: false,
                    minimumResultsForSearch: 0,
                }).on('change', function () {
                    @this.set('selectedFieldKey', window.jQuery(this).val() ?? '');
                });
            };

            initReportSelect2();
            Livewire.hook('morphed', () => setTimeout(() => initReportSelect2(), 50));
        });
    </script>
</div>
