<div class="d-flex flex-column gap-3">
    <div class="row g-2">
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Total Baris</div>
                <div class="fs-5 fw-bold">{{ number_format((int) ($summaryStats['total_rows'] ?? 0)) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Siap Diproses</div>
                <div class="fs-5 fw-bold text-success">{{ number_format((int) (($summaryStats['valid'] ?? 0) + ($summaryStats['warning'] ?? 0))) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Error / Konflik</div>
                <div class="fs-5 fw-bold text-danger">{{ number_format((int) (($summaryStats['error'] ?? 0) + ($summaryStats['conflict'] ?? 0))) }}</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="import-stat-tile">
                <div class="text-muted small">Dilewati / Duplikat</div>
                <div class="fs-5 fw-bold text-warning">{{ number_format((int) ($summaryStats['skipped_count'] ?? 0)) }}</div>
            </div>
        </div>
    </div>

    <div class="import-surface-card d-flex flex-wrap align-items-center justify-content-between gap-2">
        <div class="d-flex flex-wrap align-items-center gap-2">
            <div style="min-width: 220px;" wire:ignore wire:key="preview-filter-sel-{{ $importJobId }}"
                x-data="importWizardSelect2({ mode: 'property', model: 'previewFilter' })">
                <select x-ref="select" class="form-select form-select-sm" data-search="on">
                    <option value="all" @selected($previewFilter === 'all')>Semua Status</option>
                    <option value="valid" @selected($previewFilter === 'valid')>Valid</option>
                    <option value="warning" @selected($previewFilter === 'warning')>Peringatan (Warning)</option>
                    <option value="error" @selected($previewFilter === 'error')>Error / Konflik</option>
                    <option value="duplicate" @selected($previewFilter === 'duplicate')>Duplikat</option>
                    <option value="insert" @selected($previewFilter === 'insert')>Aksi: Tambah Baru</option>
                    <option value="update" @selected($previewFilter === 'update')>Aksi: Pembaruan</option>
                    <option value="skipped" @selected($previewFilter === 'skipped')>Dilewati</option>
                </select>
            </div>

            <input type="search"
                class="form-control form-control-sm"
                style="width: 220px;"
                placeholder="Cari baris staging..."
                wire:model.live.debounce.300ms="textSearch" />
        </div>

        <div class="d-flex align-items-center gap-2">
            <button type="button"
                wire:click="recheckValidation"
                wire:loading.attr="disabled"
                wire:target="recheckValidation"
                class="btn btn-sm btn-outline-secondary">
                <span wire:loading.remove wire:target="recheckValidation">
                    <em class="icon ni ni-reload me-1"></em>Validasi Ulang
                </span>
                <span style="display: none;" wire:loading wire:target="recheckValidation">
                    <span class="spinner-border spinner-border-sm me-1"></span>Memvalidasi...
                </span>
            </button>

            <button type="button"
                wire:click="runDryRunSimulation"
                wire:loading.attr="disabled"
                wire:target="runDryRunSimulation"
                class="btn btn-sm btn-outline-info">
                <span wire:loading.remove wire:target="runDryRunSimulation">
                    <em class="icon ni ni-eye me-1"></em>Simulasi Dry-Run
                </span>
                <span style="display: none;" wire:loading wire:target="runDryRunSimulation">
                    <span class="spinner-border spinner-border-sm me-1"></span>Menghitung...
                </span>
            </button>
        </div>
    </div>

    @if ($dryRunSummary !== [])
        @php
            $dryInsert = (int) ($dryRunSummary['will_insert'] ?? $dryRunSummary['stats']['new_count'] ?? 0);
            $dryUpdate = (int) ($dryRunSummary['will_update'] ?? $dryRunSummary['stats']['update_count'] ?? 0);
            $drySkip = (int) (
                array_key_exists('will_skip_identical', $dryRunSummary) || array_key_exists('will_skip_manual', $dryRunSummary)
                    ? ((int) ($dryRunSummary['will_skip_identical'] ?? 0) + (int) ($dryRunSummary['will_skip_manual'] ?? 0))
                    : ($dryRunSummary['stats']['skipped_count'] ?? 0)
            );
            $dryErrors = (int) ($dryRunSummary['blocked_errors'] ?? (($dryRunSummary['stats']['error'] ?? 0) + ($dryRunSummary['stats']['conflict'] ?? 0)));
        @endphp
        <div class="alert alert-info py-2 px-3 small mb-0">
            <strong>Hasil Dry-Run ({{ $dryRunSummary['strategy_label'] ?? $strategy }}):</strong>
            Tambah Baru: <strong>{{ number_format($dryInsert) }}</strong> ·
            Perbarui: <strong>{{ number_format($dryUpdate) }}</strong> ·
            Identik/Skip: <strong>{{ number_format($drySkip) }}</strong> ·
            Error/Konflik: <strong>{{ number_format($dryErrors) }}</strong>
        </div>
    @endif

    <div class="import-table-wrap">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th style="width: 72px;">Baris</th>
                    <th>Status</th>
                    <th>Aksi</th>
                    <th>Ringkasan Data & Catatan Validasi</th>
                    <th class="text-end" style="width: 150px;">Tindakan</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($previewRows as $row)
                    @php
                        $st = (string) $row->validation_status;
                        $badgeCls = match ($st) {
                            'valid' => 'import-badge-valid',
                            'warning' => 'import-badge-warning',
                            'error', 'conflict' => 'import-badge-error',
                            default => 'import-badge-muted',
                        };
                        $fields = $row->getNormalizedFields();
                        $errs = (array) ($row->errors ?? []);
                    @endphp
                    <tr>
                        <td class="fw-semibold small">#{{ $row->source_row_number }}</td>
                        <td>
                            <span class="badge {{ $badgeCls }}">{{ strtoupper($st) }}</span>
                            @if ($row->is_skipped)
                                <span class="badge import-badge-muted">SKIP</span>
                            @endif
                        </td>
                        <td class="small fw-semibold">{{ strtoupper($row->row_action) }}</td>
                        <td class="small">
                            <div class="d-flex flex-wrap gap-2 mb-1">
                                @foreach (array_slice($fields, 0, 5, true) as $fk => $fv)
                                    @continue($fk === 'password' || str_starts_with((string) $fk, '__'))
                                    <span><strong class="text-muted">{{ $fk }}:</strong> {{ is_scalar($fv) ? \Illuminate\Support\Str::limit((string) $fv, 32) : '-' }}</span>
                                @endforeach
                            </div>
                            @if ($errs !== [])
                                <div class="text-danger" style="font-size: 0.76rem;">
                                    @foreach ($errs as $fk => $group)
                                        @foreach ((array) $group as $e)
                                            <div>• [{{ $fk }}] {{ $e['message'] ?? '' }}</div>
                                        @endforeach
                                    @endforeach
                                </div>
                            @endif
                        </td>
                        <td class="text-end">
                            <div class="btn-group btn-group-sm">
                                <button type="button"
                                    wire:click="openEditRowModal({{ $row->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="openEditRowModal({{ $row->id }})"
                                    class="btn btn-outline-primary">
                                    Koreksi
                                </button>
                                <button type="button"
                                    wire:click="toggleSkipRow({{ $row->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="toggleSkipRow({{ $row->id }})"
                                    class="btn {{ $row->is_skipped ? 'btn-outline-success' : 'btn-outline-secondary' }}">
                                    {{ $row->is_skipped ? 'Aktifkan' : 'Skip' }}
                                </button>
                            </div>
                        </td>
                    </tr>
                @empty
                    <x-custom.table.empty-state colspan="5" title="Tidak Ada Baris Staging" description="Coba ubah filter atau kata kunci pencarian Anda." />
                @endforelse
            </tbody>
        </table>
    </div>

    <x-custom.table.pagination :paginator="$previewRows" page-name="importPreviewPage" :bordered="false" />

    <div class="import-surface-card">
        <x-custom.import.step-footer
            :back-step="($adapterMeta['uses_lookup'] ?? false) ? 4 : 3"
            next-action="proceedToStrategyStep"
            next-label="Pilih Strategi Eksekusi" />
    </div>
</div>
