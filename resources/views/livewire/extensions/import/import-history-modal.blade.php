<div>
    @if ($isOpen)
        <div class="import-wizard-backdrop" role="dialog" aria-modal="true" aria-label="Riwayat Sesi Impor">
            <div class="import-wizard-shell" style="max-width: 980px;">
                <div class="import-wizard-header">
                    <div class="d-flex align-items-center gap-3">
                        <div class="import-wizard-header-icon">
                            <em class="icon ni ni-history"></em>
                        </div>
                        <div>
                            <h5 class="mb-0 fw-bold">Riwayat & Pemulihan Sesi Impor</h5>
                            <div class="text-muted small">Kelola riwayat, unduh laporan privat, atau proses ulang baris gagal.</div>
                        </div>
                    </div>
                    <button type="button"
                        wire:click="closeModal"
                        wire:loading.attr="disabled"
                        wire:target="closeModal"
                        class="btn btn-icon btn-sm btn-outline-secondary rounded-circle"
                        aria-label="Tutup Riwayat">
                        <em class="icon ni ni-cross" wire:loading.remove wire:target="closeModal"></em>
                        <span class="spinner-border spinner-border-sm" style="display: none;" wire:loading wire:target="closeModal"></span>
                    </button>
                </div>

                <div class="import-wizard-body d-flex flex-column gap-3">
                    <div class="row g-2">
                        <div class="col-6 col-md-3">
                            <div class="import-stat-tile">
                                <div class="text-muted small">Total Sesi</div>
                                <div class="fs-5 fw-bold">{{ (int) ($historyStats['total'] ?? 0) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="import-stat-tile">
                                <div class="text-muted small">Selesai Penuh</div>
                                <div class="fs-5 fw-bold text-success">{{ (int) ($historyStats['completed'] ?? 0) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="import-stat-tile">
                                <div class="text-muted small">Selesai dgn Error</div>
                                <div class="fs-5 fw-bold text-warning">{{ (int) ($historyStats['completed_with_errors'] ?? 0) }}</div>
                            </div>
                        </div>
                        <div class="col-6 col-md-3">
                            <div class="import-stat-tile">
                                <div class="text-muted small">Gagal</div>
                                <div class="fs-5 fw-bold text-danger">{{ (int) ($historyStats['failed'] ?? 0) }}</div>
                            </div>
                        </div>
                    </div>

                    <div class="import-surface-card d-flex flex-wrap align-items-center justify-content-between gap-2">
                        <input type="search"
                            class="form-control form-control-sm"
                            style="max-width: 260px;"
                            placeholder="Cari nama berkas atau UUID..."
                            wire:model.live.debounce.300ms="textSearch" />

                        <div style="min-width: 220px;" wire:ignore wire:key="history-status-filter-{{ $adapter }}"
                            x-data="importWizardSelect2({ mode: 'property', model: 'statusFilter' })">
                            <select x-ref="select" class="form-select form-select-sm" data-search="on">
                                <option value="all">Semua Status</option>
                                <option value="completed">Selesai Penuh</option>
                                <option value="completed_with_errors">Selesai dgn Error</option>
                                <option value="ready">Siap Dieksekusi</option>
                                <option value="failed">Gagal</option>
                            </select>
                        </div>
                    </div>

                    <div class="import-table-wrap">
                        <table class="table table-hover align-middle mb-0">
                            <thead>
                                <tr>
                                    <th>Waktu</th>
                                    <th>Berkas</th>
                                    <th>Status</th>
                                    <th>Ringkasan</th>
                                    <th class="text-end">Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse ($jobs as $item)
                                    @php
                                        $stEnum = $item->statusEnum();
                                        $badgeCls = match ($stEnum) {
                                            \App\Extensions\ImportExport\Enums\ImportJobStatus::Completed => 'import-badge-valid',
                                            \App\Extensions\ImportExport\Enums\ImportJobStatus::CompletedWithErrors,
                                            \App\Extensions\ImportExport\Enums\ImportJobStatus::Reconciling => 'import-badge-warning',
                                            \App\Extensions\ImportExport\Enums\ImportJobStatus::Failed,
                                            \App\Extensions\ImportExport\Enums\ImportJobStatus::Cancelled => 'import-badge-error',
                                            default => 'import-badge-muted',
                                        };
                                        $firstFileName = $item->files->first()?->original_name ?? $item->job_uuid;
                                    @endphp
                                    <tr>
                                        <td class="small text-muted">{{ $item->created_at?->format('d M Y H:i') }}</td>
                                        <td class="small fw-semibold">{{ \Illuminate\Support\Str::limit((string) $firstFileName, 36) }}</td>
                                        <td><span class="badge {{ $badgeCls }}">{{ $stEnum->label() }}</span></td>
                                        <td class="small">
                                            Total: {{ (int) $item->total_rows }} · Valid: {{ (int) $item->valid_rows }} · Error: {{ (int) $item->error_rows }}
                                        </td>
                                        <td class="text-end">
                                            <div class="btn-group btn-group-sm">
                                                @can('update', $item)
                                                    <button type="button"
                                                        wire:click="resumeJob({{ $item->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="resumeJob({{ $item->id }})"
                                                        class="btn btn-outline-primary">
                                                        Lanjutkan
                                                    </button>
                                                @endcan
                                                @if (Route::has('internal.imports.download') && $item->error_report_path)
                                                    <a href="{{ route('internal.imports.download', ['jobUuid' => $item->job_uuid, 'type' => 'error-report']) }}"
                                                        class="btn btn-outline-secondary">
                                                        Laporan
                                                    </a>
                                                @endif
                                                @can('delete', $item)
                                                    <button type="button"
                                                        wire:click="deleteJob({{ $item->id }})"
                                                        wire:loading.attr="disabled"
                                                        wire:target="deleteJob({{ $item->id }})"
                                                        class="btn btn-outline-danger">
                                                        Hapus
                                                    </button>
                                                @endcan
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <x-custom.table.empty-state colspan="5" title="Belum Ada Riwayat Impor" description="Riwayat sesi impor Anda akan muncul di sini." />
                                @endforelse
                            </tbody>
                        </table>
                    </div>

                    <x-custom.table.pagination :paginator="$jobs" page-name="importHistoryPage" :bordered="false" />
                </div>
            </div>
        </div>
    @endif
</div>
