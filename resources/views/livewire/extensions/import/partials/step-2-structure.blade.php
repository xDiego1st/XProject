<div class="d-flex flex-column gap-3">
    @if ($files->count() > 1)
        <div class="import-surface-card d-flex flex-wrap align-items-center gap-2">
            <span class="small fw-semibold text-muted me-2">Berkas Aktif:</span>
            @foreach ($files as $f)
                <button type="button"
                    wire:click="selectFileForPreview({{ $f->id }})"
                    wire:loading.attr="disabled"
                    wire:target="selectFileForPreview({{ $f->id }})"
                    class="btn btn-sm {{ $activeFileId === $f->id ? 'btn-primary' : 'btn-outline-secondary' }}">
                    {{ $f->original_name }}
                </button>
            @endforeach
        </div>
    @endif

    <div class="row g-3">
        <div class="col-lg-5">
            <div class="import-surface-card h-100">
                <h6 class="fw-bold mb-2">Pilih Worksheet & Opsi Pembacaan</h6>
                <div class="d-flex flex-column gap-2 mb-3">
                    @foreach ($sheetList as $idx => $sheet)
                        <label class="d-flex align-items-center justify-content-between p-2 rounded border cursor-pointer">
                            <div class="d-flex align-items-center gap-2">
                                <input type="checkbox"
                                    class="form-check-input mt-0"
                                    wire:click="toggleSheetSelection({{ $idx }})"
                                    @checked(! empty($sheet['selected'])) />
                                <span class="fw-semibold small">{{ $sheet['name'] ?? 'Sheet' }}</span>
                                @if (! empty($sheet['is_hidden']))
                                    <span class="badge import-badge-muted">Hidden</span>
                                @endif
                            </div>
                            <span class="text-muted small">{{ number_format((int) ($sheet['total_rows'] ?? 0)) }} baris</span>
                        </label>
                    @endforeach
                </div>

                <div class="mb-3">
                    <label class="form-label small fw-semibold">Baris Header (1-based)</label>
                    <input type="number" min="1" max="50" class="form-control form-control-sm" wire:model.live="headerRowNumber" />
                    <div class="form-text small">Keyakinan deteksi otomatis: <strong>{{ $headerConfidence }}%</strong></div>
                </div>

                @if ($headerCandidates !== [])
                    <div class="mb-3">
                        <div class="small fw-semibold text-muted mb-1">Kandidat Baris Header</div>
                        <div class="d-flex flex-wrap gap-1">
                            @foreach (array_slice($headerCandidates, 0, 4) as $cand)
                                <button type="button"
                                    wire:click="selectCandidateHeaderRow({{ (int) $cand['row'] }})"
                                    class="btn btn-xs {{ (int) $cand['row'] === $headerRowNumber ? 'btn-primary' : 'btn-outline-secondary' }}">
                                    Baris #{{ $cand['row'] }} ({{ $cand['score'] }} pts)
                                </button>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div class="form-check form-switch">
                    <input class="form-check-input" type="checkbox" id="skipHiddenRowsSwitch" wire:model="skipHiddenRows" />
                    <label class="form-check-label small" for="skipHiddenRowsSwitch">Lewati baris tersembunyi (hidden rows)</label>
                </div>
            </div>
        </div>

        <div class="col-lg-7">
            <div class="import-surface-card h-100">
                <h6 class="fw-bold mb-2">Pratinjau Struktur Mentah (12 Baris Pertama)</h6>
                @if ($duplicateHeaders !== [])
                    <div class="alert alert-warning py-2 small mb-2">
                        Header duplikat terdeteksi: {{ implode(', ', $duplicateHeaders) }}
                    </div>
                @endif
                <div class="import-table-wrap">
                    <table class="table table-sm table-bordered mb-0 align-middle">
                        <thead>
                            <tr>
                                <th class="text-center" style="width: 56px;">#</th>
                                @foreach ($rawPreviewColumns as $col)
                                    <th>{{ $col }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody>
                            @forelse ($rawPreviewRows as $r)
                                <tr class="{{ (int) $r['row_number'] === $headerRowNumber ? 'table-primary fw-semibold' : '' }}">
                                    <td class="text-center small text-muted">{{ $r['row_number'] }}</td>
                                    @foreach ($rawPreviewColumns as $col)
                                        <td class="small">{{ \Illuminate\Support\Str::limit((string) ($r['cells'][$col] ?? ''), 40) }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="{{ count($rawPreviewColumns) + 1 }}" class="text-center text-muted py-4 small">
                                        Tidak ada pratinjau baris tersedia.
                                    </td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <div class="import-surface-card">
        <x-custom.import.step-footer
            :back-step="1"
            next-action="confirmStructureAndProceed"
            next-label="Lanjut ke Pemetaan Kolom" />
    </div>
</div>
