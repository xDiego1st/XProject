<div class="d-flex flex-column gap-3">
    <div class="import-surface-card">
        <h6 class="fw-bold mb-1">4. Rekonsiliasi Referensi / Lookup</h6>
        <p class="text-muted small mb-0">
            Resolusi nilai referensi yang belum cocok secara otomatis sebelum pratinjau akhir.
        </p>
    </div>

    @if ($lookupIssues === [])
        <div class="import-surface-card text-center py-4">
            <em class="icon ni ni-check-circle text-success fs-1 d-block mb-2"></em>
            <h6 class="fw-bold mb-1">Semua Referensi Teresolusi</h6>
            <p class="text-muted small mb-0">Tidak ada nilai lookup yang memerlukan rekonsiliasi manual.</p>
        </div>
    @else
        <div class="import-table-wrap">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th>Kunci Pasangan</th>
                        <th style="width: 100px;">Jumlah Baris</th>
                        <th>Pilih Resolusi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($lookupIssues as $issue)
                        @php $pairKey = (string) $issue['pair_key']; @endphp
                        <tr>
                            <td class="small fw-semibold">{{ $pairKey }}</td>
                            <td class="small">{{ (int) $issue['count'] }} baris</td>
                            <td>
                                @php
                                    $safePairKey = str_replace(['\\', "'", "\r", "\n"], ['\\\\', "\\'", '', ' '], $pairKey);
                                @endphp
                                <div wire:ignore wire:key="lookup-opt-{{ $importJobId }}-{{ md5($pairKey) }}"
                                    x-data="importWizardSelect2({ mode: 'lookup', pairKey: '{{ $safePairKey }}' })">
                                    <select x-ref="select" class="form-select form-select-sm" data-search="on">
                                        <option value="">-- Pilih Nilai Referensi --</option>
                                        @foreach ($lookupOptions as $optVal => $optLabel)
                                            <option value="{{ $optVal }}" @selected(($lookupInputSelections[$pairKey] ?? '') === (string) $optVal)>
                                                {{ $optLabel }}
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    @endif

    <div class="import-surface-card">
        <x-custom.import.step-footer
            :back-step="3"
            next-action="proceedFromLookupToPreview"
            next-label="Lanjut ke Pratinjau & Validasi" />
    </div>
</div>
