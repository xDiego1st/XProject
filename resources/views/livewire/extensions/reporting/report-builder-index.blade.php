<div wire:init="loadDataInit">
    <div class="nk-content">
        <div class="container-fluid">
            <div class="nk-content-inner">
                <div class="nk-content-body">
                    <x-custom.table.executive-header
                        theme="indigo"
                        title="Declarative Report Builder"
                        badge="CONTRACT-DRIVEN ANALYTICS EXPORT"
                        icon="ni-bar-chart-fill"
                        tooltip="Susun laporan deklaratif lintas sumber data terotorisasi (Users, Audit, Forms) dengan ekspor XLSX/CSV anti-formula-injection ke vault privat."
                        description="Pilih sumber data, kolom, dan rentang tanggal secara aman tanpa menulis SQL mentah; seluruh file ekspor dilindungi otorisasi IAM.">
                        <x-slot:actions>
                            @if ($canManage)
                                <x-custom.table.header-action-button
                                    wire-click="openCreateModal"
                                    wire-target="openCreateModal"
                                    variant="primary"
                                    icon="ni-plus"
                                    label="Buat Laporan"
                                    tooltip="Buat definisi laporan tersimpan baru" />
                            @endif
                        </x-slot:actions>
                    </x-custom.table.executive-header>

                    @if (! $readyToLoad)
                        <x-custom.shimmer.metric-cards :count="4" />
                        <x-custom.shimmer.table :rows="5" :cols="6" />
                    @else
                        <div class="row g-3 mb-4">
                            <x-custom.cards.metric-card title="Laporan Tersimpan" :value="number_format($stats['saved'])" subtitle="Definisi reusable" theme="indigo" icon="ni-bar-chart-fill" />
                            <x-custom.cards.metric-card title="Sumber Data Aktif" :value="number_format($stats['sources'])" subtitle="Terdaftar via kontrak" theme="cyan" icon="ni-db" />
                            <x-custom.cards.metric-card title="Sudah Diekspor" :value="number_format($stats['exported'])" subtitle="Siap diunduh aman" theme="success" icon="ni-download" />
                            <x-custom.cards.metric-card title="Total Baris Ekspor" :value="number_format($stats['rows'])" subtitle="Akumulasi eksekusi terakhir" theme="warning" icon="ni-list" />
                        </div>

                        <x-custom.table.card>
                            <x-custom.table.toolbar
                                :show-search="true"
                                search-model="search"
                                search-placeholder="Cari nama laporan..."
                                :show-filter="false"
                                :show-display="true"
                                :per-page="$perPage"
                                :show-options="$show"
                                :show-order="false" />

                            <div class="p-0 card-inner table-responsive">
                                <table class="table table-hover align-middle mb-0" style="min-width: 820px;">
                                    <thead class="user-table-head table-light text-muted small text-uppercase">
                                        <tr>
                                            <th class="ps-4">Nama Laporan</th>
                                            <th>Sumber Data</th>
                                            <th class="text-center">Format &amp; Kolom</th>
                                            <th>Eksekusi Terakhir</th>
                                            <th class="text-end pe-4">Aksi</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse ($records as $rep)
                                            <tr wire:key="saved-rep-{{ $rep->id }}">
                                                <td class="ps-4">
                                                    <div class="fw-bold text-dark">{{ $rep->name }}</div>
                                                    <div class="small text-muted">Oleh {{ $rep->creator?->name ?? 'Sistem' }}</div>
                                                </td>
                                                <td>
                                                    <code class="px-2 py-0.5 rounded bg-light border small">{{ $rep->source_key }}</code>
                                                </td>
                                                <td class="text-center">
                                                    <span class="badge badge-soft-indigo rounded-pill px-2.5">{{ strtoupper($rep->format) }}</span>
                                                    <span class="small text-muted ms-1">{{ count((array) $rep->selected_columns) }} kolom</span>
                                                </td>
                                                <td class="small text-muted">
                                                    @if ($rep->last_run_at)
                                                        {{ $rep->last_run_at->diffForHumans() }} ({{ number_format((int) $rep->last_row_count) }} baris)
                                                    @else
                                                        Belum pernah dijalankan
                                                    @endif
                                                </td>
                                                <td class="text-end pe-4">
                                                    <div class="d-inline-flex gap-1">
                                                        <button type="button" class="btn btn-xs btn-primary rounded-pill px-2.5"
                                                            wire:click="runReport({{ $rep->id }})"
                                                            wire:loading.attr="disabled"
                                                            wire:target="runReport({{ $rep->id }})">
                                                            <span wire:loading.remove wire:target="runReport({{ $rep->id }})"><em class="icon ni ni-play me-1"></em>Jalankan</span>
                                                            <span wire:loading wire:target="runReport({{ $rep->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                        </button>
                                                        @if ($rep->last_output_path)
                                                            <a href="{{ route('internal.reports.download', ['savedReport' => $rep->id]) }}"
                                                                class="btn btn-xs btn-outline-success rounded-pill px-2.5">
                                                                <em class="icon ni ni-download me-1"></em>Unduh
                                                            </a>
                                                        @endif
                                                        @if ($canManage)
                                                            <button type="button" class="btn btn-xs btn-icon btn-outline-danger rounded-circle"
                                                                @click.prevent="$confirmAction($wire, 'deleteReport', {{ $rep->id }}, 'Hapus laporan &quot;{{ addslashes($rep->name) }}&quot;?', true)"
                                                                wire:loading.attr="disabled"
                                                                wire:target="deleteReport({{ $rep->id }})">
                                                                <span wire:loading.remove wire:target="deleteReport({{ $rep->id }})"><em class="icon ni ni-trash"></em></span>
                                                                <span wire:loading wire:target="deleteReport({{ $rep->id }})" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                                            </button>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @empty
                                            <x-custom.table.empty-state colspan="5" icon="ni-bar-chart-fill" title="Belum ada laporan tersimpan" description="Klik Buat Laporan untuk menyusun laporan deklaratif dari sumber data terotorisasi." />
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                            <x-custom.table.pagination :paginator="$records" />
                        </x-custom.table.card>
                    @endif

                    @if ($showCreateModal)
                        <div class="modal fade show d-block" tabindex="-1" role="dialog" style="background: rgba(15, 23, 42, 0.65); z-index: 1055;">
                            <div class="modal-dialog modal-lg modal-dialog-centered">
                                <div class="modal-content border-0 shadow-lg rounded-4">
                                    <div class="modal-header border-bottom">
                                        <h5 class="modal-title fw-bold">Buat Definisi Laporan Baru</h5>
                                        <button type="button" class="btn-close" wire:click="closeCreateModal"></button>
                                    </div>
                                    <form wire:submit.prevent="saveReport">
                                        <div class="modal-body">
                                            <div class="row g-3">
                                                <div class="col-md-7">
                                                    <label class="form-label fw-semibold">Nama Laporan <span class="text-danger">*</span></label>
                                                    <input type="text" class="form-control @error('reportName') is-invalid @enderror" wire:model.defer="reportName" required>
                                                    @error('reportName') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-5">
                                                    <label class="form-label fw-semibold">Format Output</label>
                                                    <x-custom.forms.select2
                                                        model="format"
                                                        label="Format Output"
                                                        placeholder="Pilih Format Output..."
                                                        :required="true"
                                                        :allow-clear="false"
                                                        :data="[
                                                            ['value' => 'xlsx', 'label' => 'Excel Streaming (.xlsx)'],
                                                            ['value' => 'csv', 'label' => 'CSV UTF-8 BOM (.csv)'],
                                                        ]" />
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Sumber Data Terotorisasi <span class="text-danger">*</span></label>
                                                    @php
                                                        $reportSourceOptions = collect($authorizedSources)->map(fn ($src, $srcKey) => [
                                                            'value' => (string) $srcKey,
                                                            'label' => $src->label() . ' — ' . $src->description(),
                                                        ])->values()->all();
                                                    @endphp
                                                    <x-custom.forms.select2
                                                        model="sourceKey"
                                                        label="Sumber Data Terotorisasi"
                                                        placeholder="Pilih Sumber Data..."
                                                        :required="true"
                                                        :allow-clear="false"
                                                        :is-live="true"
                                                        :data="$reportSourceOptions" />
                                                </div>
                                                <div class="col-12">
                                                    <label class="form-label fw-semibold">Kolom yang Diekspor <span class="text-danger">*</span></label>
                                                    <div class="row g-2">
                                                        @foreach ($activeSourceColumns as $colKey => $colLabel)
                                                            <div class="col-6 col-md-4" wire:key="rep-col-{{ $sourceKey }}-{{ $colKey }}">
                                                                <label class="form-check-label d-flex align-items-center gap-1.5 small">
                                                                    <input type="checkbox" class="form-check-input" wire:model="selectedColumns" value="{{ $colKey }}">
                                                                    <span>{{ $colLabel }}</span>
                                                                </label>
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                    @error('selectedColumns') <div class="text-danger small mt-1">{{ $message }}</div> @enderror
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Filter Dari Tanggal (Opsional)</label>
                                                    <input type="date" class="form-control" wire:model.defer="dateFrom">
                                                </div>
                                                <div class="col-md-6">
                                                    <label class="form-label fw-semibold">Filter Sampai Tanggal (Opsional)</label>
                                                    <input type="date" class="form-control @error('dateTo') is-invalid @enderror" wire:model.defer="dateTo">
                                                    @error('dateTo') <div class="invalid-feedback">{{ $message }}</div> @enderror
                                                </div>
                                            </div>
                                        </div>
                                        <div class="modal-footer border-top">
                                            <button type="button" class="btn btn-light" wire:click="closeCreateModal">Batal</button>
                                            <button type="submit" class="btn btn-primary" wire:loading.attr="disabled" wire:target="saveReport">
                                                <span wire:loading.remove wire:target="saveReport">Simpan Laporan</span>
                                                <span wire:loading wire:target="saveReport" style="display: none;"><span class="spinner-border spinner-border-sm"></span></span>
                                            </button>
                                        </div>
                                    </form>
                                </div>
                            </div>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
