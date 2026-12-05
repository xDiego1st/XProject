<div class="d-flex flex-column gap-3">
    <div class="import-surface-card d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div>
            <h6 class="fw-bold mb-1">8. Laporan Akhir & Jejak Audit</h6>
            <p class="text-muted small mb-0">
                Status Sesi: <strong>{{ $job?->statusEnum()->label() ?? 'Selesai' }}</strong>
                @if ($job?->duration_ms)
                    · Durasi {{ number_format($job->duration_ms / 1000, 2) }} detik
                @endif
            </p>
        </div>

        <div class="d-flex align-items-center gap-2">
            @if (Route::has('internal.imports.download') && $job)
                <a href="{{ route('internal.imports.download', ['jobUuid' => $job->job_uuid, 'type' => 'error-report']) }}"
                    class="btn btn-sm btn-outline-primary">
                    <em class="icon ni ni-download me-1"></em>Unduh Laporan XLSX
                </a>
            @else
                <button type="button"
                    wire:click="downloadErrorReportFromWizard"
                    wire:loading.attr="disabled"
                    wire:target="downloadErrorReportFromWizard"
                    class="btn btn-sm btn-outline-primary">
                    <span wire:loading.remove wire:target="downloadErrorReportFromWizard">
                        <em class="icon ni ni-download me-1"></em>Unduh Laporan XLSX
                    </span>
                    <span style="display: none;" wire:loading wire:target="downloadErrorReportFromWizard">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan...
                    </span>
                </button>
            @endif

            @if (((int) ($executionSummary['failed'] ?? 0) + (int) ($executionSummary['error'] ?? 0)) > 0)
                <button type="button"
                    wire:click="reprocessFailedRows"
                    wire:loading.attr="disabled"
                    wire:target="reprocessFailedRows"
                    class="btn btn-sm btn-warning">
                    <span wire:loading.remove wire:target="reprocessFailedRows">
                        <em class="icon ni ni-redo me-1"></em>Proses Ulang Baris Gagal
                    </span>
                    <span style="display: none;" wire:loading wire:target="reprocessFailedRows">
                        <span class="spinner-border spinner-border-sm me-1"></span>Menyiapkan...
                    </span>
                </button>
            @endif
        </div>
    </div>

    <div class="row g-2">
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Berhasil Ditambahkan</div>
                <div class="fs-4 fw-bold text-success">{{ number_format((int) ($executionSummary['inserted'] ?? 0)) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Berhasil Diperbarui</div>
                <div class="fs-4 fw-bold text-primary">{{ number_format((int) ($executionSummary['updated'] ?? 0)) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Dilewati</div>
                <div class="fs-4 fw-bold text-secondary">{{ number_format((int) ($executionSummary['skipped'] ?? 0)) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Gagal</div>
                <div class="fs-4 fw-bold text-danger">{{ number_format((int) ($executionSummary['failed'] ?? 0)) }}</div>
            </div>
        </div>
    </div>

    @if ($job?->error_message)
        <div class="alert alert-danger small mb-0">
            <strong>Catatan Error:</strong> {{ $job->error_message }}
        </div>
    @endif

    <div class="import-surface-card d-flex justify-content-end">
        <button type="button" wire:click="closeWizard" class="btn btn-primary fw-semibold">
            Tutup & Segarkan Tabel
        </button>
    </div>
</div>
