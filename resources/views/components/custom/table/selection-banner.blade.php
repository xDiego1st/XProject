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
                        <strong class="text-primary">{{ format_number($effectiveAllCount) }} {{ __('table.pagination.of') }} {{ format_number($resolvedTotal) }} {{ $label }} {{ app()->getLocale() === 'en' ? 'selected' : 'terpilih' }}</strong>
                        <span class="ms-1 opacity-75">({{ format_number($excludedCount) }} {{ app()->getLocale() === 'en' ? 'excluded across pages' : 'dikecualikan lintas halaman' }}).</span>
                        @if (isset($this) && method_exists($this, 'selectAllMatchingRecords'))
                            <button type="button"
                                wire:click="selectAllMatchingRecords"
                                wire:loading.attr="disabled"
                                wire:target="selectAllMatchingRecords"
                                class="btn btn-xs btn-link text-primary fw-bold text-decoration-underline p-0 ms-2">
                                <span wire:loading.remove wire:target="selectAllMatchingRecords">
                                    {{ __('table.selection.select_all_matching', ['total' => format_number($resolvedTotal)]) }}
                                </span>
                                <span wire:loading wire:target="selectAllMatchingRecords" style="display: none;">
                                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>{{ __('common.actions.processing') }}
                                </span>
                            </button>
                        @endif
                    @else
                        <strong class="text-primary">{{ __('table.selection.selected_label') }}:</strong>
                        <span class="ms-1">
                            {{ __('table.selection.all_matching_selected', ['total' => format_number($resolvedTotal)]) }}
                        </span>
                    @endif
                @else
                    <strong class="text-primary">{{ format_number($resolvedSelectedCount) }} {{ __('table.selection.selected_label') }}:</strong>
                    <span class="ms-1 opacity-75">{{ app()->getLocale() === 'en' ? 'Selected on this page.' : "Menandai {$label} pada halaman ini." }}</span>
                    @if ($resolvedTotal > $resolvedSelectedCount && isset($this) && method_exists($this, 'selectAllMatchingRecords'))
                        <button type="button"
                            wire:click="selectAllMatchingRecords"
                            wire:loading.attr="disabled"
                            wire:target="selectAllMatchingRecords"
                            class="btn btn-xs btn-primary rounded-pill px-2.5 py-0.5 ms-2 fw-semibold">
                            <span wire:loading.remove wire:target="selectAllMatchingRecords">
                                {{ __('table.selection.select_all_matching', ['total' => format_number($resolvedTotal)]) }}
                            </span>
                            <span wire:loading wire:target="selectAllMatchingRecords" style="display: none;">
                                <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>{{ __('common.actions.processing') }}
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
                title="{{ __('table.selection.clear_selection') }}">
                <span wire:loading.remove wire:target="{{ $resetAction }}">
                    <em class="icon ni ni-cross me-1"></em>{{ __('table.selection.clear_selection') }}
                </span>
                <span wire:loading wire:target="{{ $resetAction }}" style="display: none;">
                    <span class="spinner-border spinner-border-sm me-1" role="status" aria-hidden="true"></span>{{ __('common.actions.processing') }}
                </span>
            </button>
        </div>
    </div>
@endif
