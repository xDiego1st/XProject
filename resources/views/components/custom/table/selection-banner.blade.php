@props([
    'selected' => [],
    'selectedCount' => null,
    'selectAllMatching' => false,
    'excludedIds' => null,
    'total' => null,
    'totalMatching' => null,
    'label' => 'data',
])

@php
    $resolvedTotal = (int) ($total ?? $totalMatching ?? 0);
    $resolvedSelectedCount = $selectedCount !== null ? (int) $selectedCount : count((array) $selected);
    $resolvedExcluded = $excludedIds !== null
        ? (array) $excludedIds
        : (isset($this) && property_exists($this, 'excludedIds') ? (array) $this->excludedIds : []);
    $excludedCount = count($resolvedExcluded);
    $effectiveAllCount = max(0, $resolvedTotal - $excludedCount);
    $resetAction = (isset($this) && method_exists($this, 'resetSelect'))
        ? 'resetSelect'
        : ((isset($this) && method_exists($this, 'resetSelection')) ? 'resetSelection' : "\$set('selected', [])");
@endphp

@if ($selectAllMatching || $resolvedSelectedCount > 0)
    <div class="alert alert-primary alert-icon bg-primary-dim border-primary rounded-0 m-0 px-3 px-sm-4 py-2.5 d-flex justify-content-between align-items-center flex-wrap gap-2 app-selection-banner">
        <div class="d-flex align-items-center flex-wrap gap-1">
            <em class="icon ni {{ $selectAllMatching ? 'ni-layers' : 'ni-check-circle-fill' }} text-primary fs-5 me-1"></em>
            <div class="small">
                @if ($selectAllMatching)
                    @if ($excludedCount > 0)
                        <strong class="text-primary">{{ number_format($effectiveAllCount, 0, ',', '.') }} dari {{ number_format($resolvedTotal, 0, ',', '.') }} {{ $label }} terpilih</strong>
                        <span class="ms-1 opacity-75">({{ number_format($excludedCount, 0, ',', '.') }} dikecualikan lintas halaman).</span>
                        @if (isset($this) && method_exists($this, 'selectAllMatchingRecords'))
                            <button type="button"
                                wire:click="selectAllMatchingRecords"
                                wire:loading.attr="disabled"
                                wire:target="selectAllMatchingRecords"
                                data-bs-toggle="tooltip"
                                data-bs-placement="top"
                                data-bs-title="Pilih kembali seluruh {{ number_format($resolvedTotal, 0, ',', '.') }} {{ $label }} termasuk yang sempat dikecualikan"
                                class="btn btn-xs btn-link text-primary fw-bold text-decoration-underline p-0 ms-2">
                                <span wire:loading.remove wire:target="selectAllMatchingRecords">
                                    Pilih kembali semua {{ number_format($resolvedTotal, 0, ',', '.') }} {{ $label }}
                                </span>
                                <span wire:loading wire:target="selectAllMatchingRecords" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memilih...
                                </span>
                            </button>
                        @endif
                    @else
                        <strong class="text-primary">Semua Data Terpilih:</strong>
                        <span class="ms-1">
                            Seluruh <strong>{{ number_format($resolvedTotal, 0, ',', '.') }}</strong> {{ $label }} pada seluruh halaman telah dipilih sesuai filter aktif saat ini.
                        </span>
                    @endif
                @else
                    <strong class="text-primary">{{ number_format($resolvedSelectedCount, 0, ',', '.') }} Data Terpilih:</strong>
                    <span class="ms-1 opacity-75">Menandai {{ $label }} pada halaman ini.</span>
                    @if ($resolvedTotal > $resolvedSelectedCount && isset($this) && method_exists($this, 'selectAllMatchingRecords'))
                        <button type="button"
                            wire:click="selectAllMatchingRecords"
                            wire:loading.attr="disabled"
                            wire:target="selectAllMatchingRecords"
                            class="btn btn-xs btn-primary rounded-pill px-2.5 py-0.5 ms-2 fw-semibold"
                            data-bs-toggle="tooltip"
                            data-bs-placement="top"
                            data-bs-title="Tandai seluruh {{ number_format($resolvedTotal, 0, ',', '.') }} {{ $label }} di semua halaman yang cocok dengan filter aktif"
                            title="Pilih seluruh {{ $label }} yang cocok dengan filter aktif">
                            <span wire:loading.remove wire:target="selectAllMatchingRecords">
                                Pilih semua {{ number_format($resolvedTotal, 0, ',', '.') }} {{ $label }} (sesuai filter)
                            </span>
                            <span wire:loading wire:target="selectAllMatchingRecords" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Memilih...
                            </span>
                        </button>
                    @endif
                @endif
            </div>
        </div>
        <div class="d-flex align-items-center gap-2">
            <button type="button"
                wire:click="{{ $resetAction }}"
                wire:loading.attr="disabled"
                wire:target="{{ $resetAction }}"
                class="btn btn-xs btn-outline-primary rounded-pill px-3 fw-semibold"
                data-bs-toggle="tooltip"
                data-bs-placement="top"
                data-bs-title="Hapus tanda centang dari seluruh {{ $label }} yang sedang dipilih"
                title="Batalkan pilihan {{ $label }}">
                <span wire:loading.remove wire:target="{{ $resetAction }}">
                    <em class="icon ni ni-cross me-1"></em>Batalkan Pilihan
                </span>
                <span wire:loading wire:target="{{ $resetAction }}" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>Membatalkan...
                </span>
            </button>
        </div>
    </div>
@endif
